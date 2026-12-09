<?php

declare(strict_types=1);

namespace DiskQuotaTest\Cli;

use DiskQuota\Cli\SetCommand;
use DiskQuotaTest\Support\CliHarness;
use DiskQuotaTest\Support\FakeApi;
use DiskQuotaTest\Support\InMemorySettings;
use PHPUnit\Framework\TestCase;

class SetCommandTest extends TestCase
{
    /** @var InMemorySettings[] */
    private $settings;

    /** @var CliHarness */
    private $harness;

    protected function setUp(): void
    {
        $this->settings = [
            'Omeka\Settings' => new InMemorySettings(),
            'Omeka\Settings\User' => new InMemorySettings(),
            'Omeka\Settings\Site' => new InMemorySettings(),
        ];
        $api = (new FakeApi())->addUser(2, 'ana@example.org')->addSite(7, 'school');
        $this->harness = new CliHarness($this->settings, $api);
    }

    /** @return array<string, array<string, mixed>> Stored values by service and target ID. */
    private function stored(): array
    {
        return array_map(fn ($settings) => $settings->values, $this->settings);
    }

    public function testSetsTheQuotaOfAUserBySiteAndByDefault(): void
    {
        $command = new SetCommand();
        $this->assertSame(0, $this->harness->run($command, ['user' => 'ana@example.org', 'megabytes' => '250']));
        $this->assertSame(0, $this->harness->run($command, ['user' => '2', 'megabytes' => '300']));
        $this->assertSame(0, $this->harness->run($command, ['site' => 'school', 'megabytes' => '0']));
        $this->assertSame(0, $this->harness->run($command, ['defaultUser' => true, 'megabytes' => '100']));
        $this->assertSame(0, $this->harness->run($command, ['defaultSite' => true, 'megabytes' => '2000']));

        $this->assertSame([
            'Omeka\Settings' => ['' => ['diskquota_default_user_quota' => 100, 'diskquota_default_site_quota' => 2000]],
            'Omeka\Settings\User' => ['2' => ['diskquota_user_quota' => 300]],
            'Omeka\Settings\Site' => ['7' => ['diskquota_site_quota' => 0]],
        ], $this->stored());
        $this->assertSame(['success', 'Default site quota set to 2000 MB.'], $this->harness->messages[0]);
    }

    public function testSuccessMessageNamesTheTarget(): void
    {
        $this->harness->run(new SetCommand(), ['site' => '7', 'megabytes' => '0']);
        $this->assertSame(
            [['success', "Quota of site #7 ('school') set to 0 MB (unlimited)."]],
            $this->harness->messages
        );
    }

    /** @dataProvider invalidInput */
    public function testRefusesInvalidInputWithoutWriting(array $input, string $message): void
    {
        try {
            $this->harness->run(new SetCommand(), $input);
            $this->fail('Expected the command to refuse the input.');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
        $this->assertSame(array_fill_keys(array_keys($this->settings), []), $this->stored());
    }

    public function invalidInput(): array
    {
        $target = 'Give exactly one of --user, --site, --default-user or --default-site.';
        $size = 'The quota must be a whole number of megabytes';
        return [
            'no target' => [['megabytes' => '10'], $target],
            'two targets' => [['user' => '2', 'site' => '7', 'megabytes' => '10'], $target],
            'target and default' => [['user' => '2', 'defaultUser' => true, 'megabytes' => '10'], $target],
            'negative' => [['user' => '2', 'megabytes' => '-1'], $size],
            'decimal' => [['user' => '2', 'megabytes' => '1.5'], $size],
            'unit' => [['user' => '2', 'megabytes' => '1G'], $size],
            'text' => [['user' => '2', 'megabytes' => 'abc'], $size],
            'empty' => [['user' => '2', 'megabytes' => ''], $size],
            'overflow' => [['user' => '2', 'megabytes' => '99999999999999999999'], $size],
        ];
    }

    public function testUnknownSiteFailsWithoutWriting(): void
    {
        try {
            $this->harness->run(new SetCommand(), ['site' => 'nowhere', 'megabytes' => '10']);
            $this->fail('Expected an unknown site to fail.');
        } catch (\RuntimeException $e) {
            $this->assertSame("Site 'nowhere' was not found.", $e->getMessage());
            $this->assertSame([], $this->settings['Omeka\Settings\Site']->values);
        }
    }

    public function testUnknownUserFailsWithItsOwnMessage(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("User 'nobody@example.org' was not found.");
        $this->harness->run(new SetCommand(), ['user' => 'nobody@example.org', 'megabytes' => '10']);
    }
}
