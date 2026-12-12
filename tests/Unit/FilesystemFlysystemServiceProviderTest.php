<?php declare(strict_types=1);

namespace Tests\Unit;

use Concept\Extensions\FilesystemFlysystem\FilesystemFlysystemServiceProvider;
use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use InvalidArgumentException;
use League\Container\Container;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\TestCase;
use stdClass;

final class FilesystemFlysystemServiceProviderTest extends TestCase
{
    public function testRegisterBindsDefaultOperatorAndRegistry(): void
    {
        $local = $this->createMock(FilesystemOperator::class);
        $private = $this->createMock(FilesystemOperator::class);

        $container = new Container();
        $container->addServiceProvider(new FilesystemFlysystemServiceProvider(
            filesystems: [
                'local' => $local,
                'private' => $private,
            ],
            default: 'local',
        ));

        /** @var FilesystemOperator $default */
        $default = $container->get(FilesystemOperator::class);
        /** @var FilesystemRegistry $registry */
        $registry = $container->get(FilesystemRegistry::class);

        $this->assertSame($local, $default);
        $this->assertSame($local, $registry->getDefault());
        $this->assertSame($private, $registry->get('private'));
        $this->assertSame($default, $container->get(FilesystemOperator::class));
    }

    public function testConstructorRejectsEmptyMap(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one FilesystemOperator');

        new FilesystemFlysystemServiceProvider(filesystems: [], default: 'local');
    }

    public function testConstructorRejectsUnknownDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Default filesystem "uploads"');

        new FilesystemFlysystemServiceProvider(
            filesystems: [
                'local' => $this->createMock(FilesystemOperator::class),
            ],
            default: 'uploads',
        );
    }

    public function testConstructorRejectsNonOperatorValues(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an instance of');

        new FilesystemFlysystemServiceProvider(
            filesystems: [
                'local' => new stdClass(),
            ],
            default: 'local',
        );
    }
}
