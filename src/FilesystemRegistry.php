<?php declare(strict_types=1);

namespace Concept\Extensions\FilesystemFlysystem;

use InvalidArgumentException;
use League\Flysystem\FilesystemOperator;

/**
 * Lookup of pre-built Flysystem operators passed in by glue.
 */
final class FilesystemRegistry
{
    private const string ERR_UNKNOWN_NAME = 'Unknown filesystem "%s".';

    /**
     * @param non-empty-array<string, FilesystemOperator> $filesystems
     */
    public function __construct(
        private readonly array $filesystems,
        private readonly string $default,
    ) {
        if (!isset($this->filesystems[$this->default])) {
            throw new InvalidArgumentException(sprintf(self::ERR_UNKNOWN_NAME, $this->default));
        }
    }

    public function getDefault(): FilesystemOperator
    {
        return $this->filesystems[$this->default];
    }

    public function getDefaultName(): string
    {
        return $this->default;
    }

    public function has(string $name): bool
    {
        return isset($this->filesystems[$name]);
    }

    public function get(string $name): FilesystemOperator
    {
        if (!isset($this->filesystems[$name])) {
            throw new InvalidArgumentException(sprintf(self::ERR_UNKNOWN_NAME, $name));
        }

        return $this->filesystems[$name];
    }

    /**
     * @return list<string>
     */
    public function getNames(): array
    {
        return array_keys($this->filesystems);
    }
}
