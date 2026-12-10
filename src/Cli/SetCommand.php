<?php

declare(strict_types=1);

namespace DiskQuota\Cli;

use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;

final class SetCommand extends AbstractQuotaCommand
{
    public function configure(Definition $definition): void
    {
        $definition
            ->name('disk-quota:set')
            ->description('Set the quota of a user or site, or a default quota, in MB (0 = unlimited)')
            ->argument('<megabytes>', 'Quota in whole megabytes; 0 for unlimited')
            ->option('--user <user>', 'The user (ID or email)')
            ->option('--site <site>', 'The site (ID or slug)')
            ->option('--default-user', 'The default quota of users without their own')
            ->option('--default-site', 'The default quota of sites without their own')
            ->usage('disk-quota:set --user editor@example.org 500')
            ->usage('disk-quota:set --default-site 0');
    }

    public function execute(Input $input, Context $context): int
    {
        $user = $input->value('user');
        $site = $input->value('site');
        $targets = ($user !== null) + ($site !== null) + $input->value('defaultUser') + $input->value('defaultSite');
        if ($targets !== 1) {
            throw new \InvalidArgumentException(
                'Give exactly one of --user, --site, --default-user or --default-site.'
            );
        }
        // Settings hold whole, nonnegative megabytes, as the user, site and module settings forms accept.
        $value = $input->value('megabytes');
        $megabytes = ctype_digit($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        if ($megabytes === false) {
            throw new \InvalidArgumentException(
                "The quota must be a whole number of megabytes (0 for unlimited), got: '{$value}'."
            );
        }

        $services = $context->omeka()->getServiceManager();
        if ($user !== null) {
            $user = self::user($context, $user);
            $settings = $services->get('Omeka\Settings\User');
            $settings->setTargetId($user->id());
            $settings->set('diskquota_user_quota', $megabytes);
            $target = sprintf("Quota of user #%d ('%s')", $user->id(), $user->email());
        } elseif ($site !== null) {
            $site = self::site($context, $site);
            $settings = $services->get('Omeka\Settings\Site');
            $settings->setTargetId($site->id());
            $settings->set('diskquota_site_quota', $megabytes);
            $target = sprintf("Quota of site #%d ('%s')", $site->id(), $site->slug());
        } else {
            $scope = $input->value('defaultUser') ? 'user' : 'site';
            $services->get('Omeka\Settings')->set("diskquota_default_{$scope}_quota", $megabytes);
            $target = "Default {$scope} quota";
        }
        $context->reporter()->success(sprintf(
            '%s set to %d MB%s.',
            $target,
            $megabytes,
            $megabytes === 0 ? ' (unlimited)' : ''
        ));
        return 0;
    }
}
