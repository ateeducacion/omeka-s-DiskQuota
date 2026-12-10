<?php

declare(strict_types=1);

namespace DiskQuotaTest\Cli;

use DiskQuota\Cli\ReportCommand;
use DiskQuota\Service\DiskQuotaManager;
use DiskQuotaTest\Support\CliHarness;
use DiskQuotaTest\Support\FakeApi;
use DiskQuotaTest\Support\InMemorySettings;
use Laminas\ServiceManager\ServiceManager;
use OSC\Extension\OutputFormat;
use PHPUnit\Framework\TestCase;

class ReportCommandTest extends TestCase
{
    private const MB = 1024 * 1024;

    /** @var FakeApi */
    private $api;

    /** @var array<string, array<int, int>> Bytes used, by scope and ID. */
    private $usage = ['user' => [], 'site' => []];

    /** @var InMemorySettings */
    private $settings;

    /** @var InMemorySettings */
    private $userSettings;

    /** @var InMemorySettings */
    private $siteSettings;

    protected function setUp(): void
    {
        $this->api = (new FakeApi())->addUser(1, 'admin@example.org')->addUser(2, 'ana@example.org')
            ->addSite(7, 'school');
        $this->usage = ['user' => [1 => 3 * self::MB, 2 => 600 * self::MB], 'site' => [7 => 0]];
        $this->settings = new InMemorySettings();
        $this->userSettings = new InMemorySettings();
        $this->siteSettings = new InMemorySettings();
        $this->userSettings->values['1']['diskquota_user_quota'] = 0;
    }

    private function harness($connection = null): CliHarness
    {
        $services = new ServiceManager(['services' => [
            'Omeka\Connection' => $connection ?? $this->connection(),
            'Omeka\Settings' => $this->settings,
            'Omeka\Settings\User' => $this->userSettings,
            'Omeka\Settings\Site' => $this->siteSettings,
        ]]);
        return new CliHarness(['DiskQuota\DiskQuotaManager' => new DiskQuotaManager($services)], $this->api);
    }

    /** A connection answering the manager's usage queries from $this->usage. */
    private function connection(): object
    {
        $usage = &$this->usage;
        return new class ($usage) {
            private $usage;

            public function __construct(array &$usage)
            {
                $this->usage = &$usage;
            }

            public function prepare(string $sql): object
            {
                $values = $this->usage[strpos($sql, 'owner_id') !== false ? 'user' : 'site'];
                return new class ($values) {
                    private $values;
                    private $id;

                    public function __construct(array $values)
                    {
                        $this->values = $values;
                    }

                    public function bindValue($position, $id): void
                    {
                        $this->id = $id;
                    }

                    public function execute(): void
                    {
                    }

                    public function fetchColumn()
                    {
                        return $this->values[$this->id] ?? 0;
                    }
                };
            }
        };
    }

    public function testReportsEveryUserAndSiteInBytes(): void
    {
        $harness = $this->harness();
        $this->assertSame(0, $harness->run(new ReportCommand(), [], OutputFormat::Json));
        $this->assertSame([
            ['type' => 'user', 'id' => 1, 'name' => 'admin@example.org', 'used' => 3 * self::MB, 'quota' => 0,
                'exceeded' => false],
            ['type' => 'user', 'id' => 2, 'name' => 'ana@example.org', 'used' => 600 * self::MB,
                'quota' => 500 * self::MB, 'exceeded' => true],
            ['type' => 'site', 'id' => 7, 'name' => 'school', 'used' => 0, 'quota' => 1000 * self::MB,
                'exceeded' => false],
        ], json_decode($harness->stdout, true));
    }

    public function testTableAddsHumanReadableSizes(): void
    {
        $harness = $this->harness();
        $harness->run(new ReportCommand(), ['user' => '2']);
        $this->assertSame([[
            'type' => 'user', 'id' => 2, 'name' => 'ana@example.org', 'used' => 600 * self::MB,
            'quota' => 500 * self::MB, 'exceeded' => true, 'used_mb' => '600.00 MB', 'quota_mb' => '500 MB',
        ]], json_decode($harness->stdout, true));

        $harness->run(new ReportCommand(), ['user' => '1'], OutputFormat::Csv);
        $row = json_decode($harness->stdout, true)[0];
        $this->assertSame(['3.00 MB', 'unlimited'], [$row['used_mb'], $row['quota_mb']]);
    }

    public function testFiltersByUserEmailAndSiteSlug(): void
    {
        $this->siteSettings->values['7']['diskquota_site_quota'] = 2;
        $harness = $this->harness();
        $harness->run(new ReportCommand(), ['user' => 'ana@example.org', 'site' => 'school'], OutputFormat::Json);
        $rows = json_decode($harness->stdout, true);
        $this->assertSame([['user', 2], ['site', 7]], array_map(fn ($row) => [$row['type'], $row['id']], $rows));
        $this->assertSame(2 * self::MB, $rows[1]['quota']);
    }

    public function testPrintsAnEmptyListWhenThereIsNothingToReport(): void
    {
        $this->api = new FakeApi();
        $harness = $this->harness();
        $this->assertSame(0, $harness->run(new ReportCommand(), [], OutputFormat::Json));
        $this->assertSame([], json_decode($harness->stdout, true));
        $this->assertSame([['warning', 'No users or sites found.']], $harness->messages);
    }

    public function testUnknownUserFails(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->harness()->run(new ReportCommand(), ['user' => 'nobody@example.org']);
    }

    public function testUsageQueryFailureIsNotReportedAsZero(): void
    {
        $connection = new class {
            public function prepare(string $sql): object
            {
                throw new \RuntimeException('Usage query unavailable');
            }
        };
        $this->expectExceptionMessage('Usage query unavailable');
        $this->harness($connection)->run(new ReportCommand(), ['user' => '1']);
    }
}
