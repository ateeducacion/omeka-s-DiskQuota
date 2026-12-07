<?php

declare(strict_types=1);

namespace DiskQuota\Cli;

use OSC\Extension\Command;
use OSC\Extension\Context;

/**
 * Shared helpers of the disk-quota:* commands of omeka-s-cli.
 *
 * The classes in this namespace are loaded only by omeka-s-cli, which provides the OSC\Extension
 * interfaces (omeka-s-contrib/omeka-s-cli-extension); the module never loads them in the web interface.
 */
abstract class AbstractQuotaCommand implements Command
{
    /** Read a user by numeric ID or by email; the API throws when there is none. */
    protected static function user(Context $context, string $user): object
    {
        return self::read($context, 'users', $user, 'email');
    }

    /** Read a site by numeric ID or by slug; the API throws when there is none. */
    protected static function site(Context $context, string $site): object
    {
        return self::read($context, 'sites', $site, 'slug');
    }

    private static function read(Context $context, string $resource, string $value, string $field): object
    {
        $id = ctype_digit($value) ? filter_var($value, FILTER_VALIDATE_INT) : false;
        return $context->omeka()->getApi()->read($resource, $id !== false ? $id : [$field => $value])->getContent();
    }
}
