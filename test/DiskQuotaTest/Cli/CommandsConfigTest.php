<?php

declare(strict_types=1);

namespace DiskQuotaTest\Cli;

use DiskQuotaTest\Support\CliHarness;
use OSC\Extension\Command;
use PHPUnit\Framework\TestCase;

class CommandsConfigTest extends TestCase
{
    public function testCliCommandsAreDeclared(): void
    {
        $cli = (include dirname(__DIR__, 3) . '/config/module.config.php')['omeka_s_cli'];
        $this->assertSame('^0.2', $cli['api']);

        $names = [];
        foreach ($cli['commands'] as $class) {
            $this->assertTrue(is_subclass_of($class, Command::class), $class);
            $harness = new CliHarness();
            (new $class())->configure($harness);
            $names[] = $harness->definition['name'];
        }
        $this->assertSame(['disk-quota:report', 'disk-quota:set'], $names);
    }
}
