<?php declare(strict_types=1);

namespace Concept\Extensions\FilesystemFlysystem;

use InvalidArgumentException;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;

/**
 * Lookup of Flysystem adapters (glue-owned) and operators built from them.
 */
final class FilesystemRegistry
{
    private const string ERR_UNKNOWN_NAME = 'Unknown filesystem "%s".';

    /**
     * @param non-empty-array<string, FilesystemAdapter> $adapters
     * @param non-empty-array<string, FilesystemOperator> $filesystems
     */
    public function __construct(
        private readonly array $adapters,
        private readonly array $filesystems,
        private readonly string $default,
    ) {
        if (!isset($this->adapters[$this->default], $this->filesystems[$this->default])) {
            throw new InvalidArgumentException(sprintf(self::ERR_UNKNOWN_NAME, $this->default));
        }
    }

    public function getDefault(): FilesystemOperator
    {
        return $this->filesystems[$this->default];
    }

    public function getDefaultAdapter(): FilesystemAdapter
    {
        return $this->adapters[$this->default];
    }

    public function getDefaultName(): string
    {
        return $this->default;
    }

    public function has(string $name): bool
    {
        return isset($this->adapters[$name]);
    }

    public function get(string $name): FilesystemOperator
    {
        if (!isset($this->filesystems[$name])) {
            throw new InvalidArgumentException(sprintf(self::ERR_UNKNOWN_NAME, $name));
        }

        return $this->filesystems[$name];
    }

    public function getAdapter(string $name): FilesystemAdapter
    {
        if (!isset($this->adapters[$name])) {
            throw new InvalidArgumentException(sprintf(self::ERR_UNKNOWN_NAME, $name));
        }

        return $this->adapters[$name];
    }

    /**
     * @return non-empty-array<string, FilesystemAdapter>
     */
    public function getAdapters(): array
    {
        return $this->adapters;
    }

    /**
     * @return list<string>
     */
    public function getNames(): array
    {
        return array_keys($this->adapters);
    }
}
