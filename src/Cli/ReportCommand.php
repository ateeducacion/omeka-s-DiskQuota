<?php

declare(strict_types=1);

namespace DiskQuota\Cli;

use DiskQuota\Service\DiskQuotaManager;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

final class ReportCommand extends AbstractQuotaCommand
{
    public function configure(Definition $definition): void
    {
        $definition
            ->name('disk-quota:report')
            ->description('Report the disk usage and quota of users and sites, in bytes')
            ->option('--user <user>', 'Only this user (ID or email)')
            ->option('--site <site>', 'Only this site (ID or slug)')
            ->usage('disk-quota:report --user editor@example.org --json')
            ->outputFormats(OutputFormat::Table, OutputFormat::Json, OutputFormat::Csv);
    }

    public function execute(Input $input, Context $context): int
    {
        [$users, $sites] = $this->targets($input, $context);

        /** @var DiskQuotaManager $manager */
        $manager = $context->omeka()->getServiceManager()->get('DiskQuota\DiskQuotaManager');
        $rows = [];
        foreach ($users as $user) {
            $rows[] = ['type' => 'user', 'id' => $user->id(), 'name' => $user->email(),
                'used' => $manager->getUsedDiskSpaceByUser($user->id()),
                'quota' => $manager->getUserQuota($user->id()),
                'exceeded' => $manager->isQuotaExceeded($user->id())];
        }
        foreach ($sites as $site) {
            $rows[] = ['type' => 'site', 'id' => $site->id(), 'name' => $site->slug(),
                'used' => $manager->getUsedDiskSpaceBySite($site->id()),
                'quota' => $manager->getSiteQuota($site->id()),
                'exceeded' => $manager->isSiteQuotaExceeded($site->id())];
        }
        if (!$rows) {
            $context->reporter()->warning('No users or sites found.');
        }

        $output = $context->output();
        if ($output->format(OutputFormat::Table) !== OutputFormat::Json) {
            $rows = array_map([self::class, 'withMegabytes'], $rows);
        }
        $output->formatted($rows, OutputFormat::Table);
        return 0;
    }

    /**
     * The users and sites to report: the ones given with --user/--site, or all of them.
     *
     * @return array{0: array, 1: array} Users and sites (API representations).
     */
    private function targets(Input $input, Context $context): array
    {
        $user = $input->value('user');
        $site = $input->value('site');
        if ($user === null && $site === null) {
            $api = $context->omeka()->getApi();
            return [$api->search('users')->getContent(), $api->search('sites')->getContent()];
        }
        return [
            $user === null ? [] : [self::user($context, $user)],
            $site === null ? [] : [self::site($context, $site)],
        ];
    }

    /** Same units as the admin usage block: MB with two decimals, quota in whole MB. */
    private static function withMegabytes(array $row): array
    {
        $row['used_mb'] = number_format($row['used'] / (1024 * 1024), 2, '.', '') . ' MB';
        $row['quota_mb'] = $row['quota'] > 0 ? ($row['quota'] / (1024 * 1024)) . ' MB' : 'unlimited';
        return $row;
    }
}
