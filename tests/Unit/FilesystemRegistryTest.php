<?php declare(strict_types=1);

namespace Tests\Unit;

use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use InvalidArgumentException;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\TestCase;

final class FilesystemRegistryTest extends TestCase
{
    public function testDefaultAndGetReturnOperatorsAndAdapters(): void
    {
        $localAdapter = $this->createMock(FilesystemAdapter::class);
        $privateAdapter = $this->createMock(FilesystemAdapter::class);
        $local = $this->createMock(FilesystemOperator::class);
        $private = $this->createMock(FilesystemOperator::class);

        $registry = new FilesystemRegistry(
            adapters: [
                'local' => $localAdapter,
                'private' => $privateAdapter,
            ],
            filesystems: [
                'local' => $local,
                'private' => $private,
            ],
            default: 'local',
        );

        $this->assertSame($local, $registry->getDefault());
        $this->assertSame($localAdapter, $registry->getDefaultAdapter());
        $this->assertSame('local', $registry->getDefaultName());
        $this->assertSame($private, $registry->get('private'));
        $this->assertSame($privateAdapter, $registry->getAdapter('private'));
        $this->assertSame([
            'local' => $localAdapter,
            'private' => $privateAdapter,
        ], $registry->getAdapters());
        $this->assertTrue($registry->has('local'));
        $this->assertFalse($registry->has('missing'));
        $this->assertSame(['local', 'private'], $registry->getNames());
    }

    public function testGetThrowsForUnknownName(): void
    {
        $adapter = $this->createMock(FilesystemAdapter::class);
        $operator = $this->createMock(FilesystemOperator::class);

        $registry = new FilesystemRegistry(
            adapters: ['local' => $adapter],
            filesystems: ['local' => $operator],
            default: 'local',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown filesystem "missing"');

        $registry->get('missing');
    }

    public function testGetAdapterThrowsForUnknownName(): void
    {
        $adapter = $this->createMock(FilesystemAdapter::class);
        $operator = $this->createMock(FilesystemOperator::class);

        $registry = new FilesystemRegistry(
            adapters: ['local' => $adapter],
            filesystems: ['local' => $operator],
            default: 'local',
        );

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown filesystem "missing"');

        $registry->getAdapter('missing');
    }

    public function testConstructorRejectsUnknownDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown filesystem "uploads"');

        new FilesystemRegistry(
            adapters: ['local' => $this->createMock(FilesystemAdapter::class)],
            filesystems: ['local' => $this->createMock(FilesystemOperator::class)],
            default: 'uploads',
        );
    }
}
