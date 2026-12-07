<?php

declare(strict_types=1);

namespace DiskQuotaTest\Support;

/** Omeka global, user or site settings, kept in memory per target ID. */
class InMemorySettings
{
    /** @var array<string, array<string, mixed>> */
    public $values = [];

    /** @var int|null */
    private $targetId;

    public function setTargetId($id): void
    {
        $this->targetId = $id;
    }

    public function get($key, $default = null)
    {
        return $this->values[(string) $this->targetId][$key] ?? $default;
    }

    public function set($key, $value): void
    {
        $this->values[(string) $this->targetId][$key] = $value;
    }
}
