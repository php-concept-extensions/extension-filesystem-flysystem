<?php declare(strict_types=1);

namespace Tests\Unit;

use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use InvalidArgumentException;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\TestCase;

final class FilesystemRegistryTest extends TestCase
{
    public function testDefaultAndGetReturnOperators(): void
    {
        $local = $this->createMock(FilesystemOperator::class);
        $private = $this->createMock(FilesystemOperator::class);

        $registry = new FilesystemRegistry([
            'local' => $local,
            'private' => $private,
        ], 'local');

        $this->assertSame($local, $registry->getDefault());
        $this->assertSame('local', $registry->getDefaultName());
        $this->assertSame($private, $registry->get('private'));
        $this->assertTrue($registry->has('local'));
        $this->assertFalse($registry->has('missing'));
        $this->assertSame(['local', 'private'], $registry->getNames());
    }

    public function testGetThrowsForUnknownName(): void
    {
        $registry = new FilesystemRegistry([
            'local' => $this->createMock(FilesystemOperator::class),
        ], 'local');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown filesystem "missing"');

        $registry->get('missing');
    }

    public function testConstructorRejectsUnknownDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown filesystem "uploads"');

        new FilesystemRegistry([
            'local' => $this->createMock(FilesystemOperator::class),
        ], 'uploads');
    }
}
