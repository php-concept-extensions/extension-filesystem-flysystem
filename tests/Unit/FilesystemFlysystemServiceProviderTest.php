<?php declare(strict_types=1);

namespace Tests\Unit;

use Concept\Extensions\FilesystemFlysystem\FilesystemFlysystemServiceProvider;
use Concept\Extensions\FilesystemFlysystem\FilesystemRegistry;
use InvalidArgumentException;
use League\Container\Container;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\TestCase;
use stdClass;

final class FilesystemFlysystemServiceProviderTest extends TestCase
{
    public function testRegisterBindsDefaultOperatorRegistryAndAdapters(): void
    {
        $localAdapter = $this->createMock(FilesystemAdapter::class);
        $privateAdapter = $this->createMock(FilesystemAdapter::class);

        $container = new Container();
        $container->addServiceProvider(new FilesystemFlysystemServiceProvider(
            adapters: [
                'local' => $localAdapter,
                'private' => $privateAdapter,
            ],
            default: 'local',
        ));

        /** @var FilesystemOperator $default */
        $default = $container->get(FilesystemOperator::class);
        /** @var FilesystemRegistry $registry */
        $registry = $container->get(FilesystemRegistry::class);

        $this->assertInstanceOf(FilesystemOperator::class, $default);
        $this->assertSame($default, $registry->getDefault());
        $this->assertSame($localAdapter, $registry->getDefaultAdapter());
        $this->assertSame($privateAdapter, $registry->getAdapter('private'));
        $this->assertSame([
            'local' => $localAdapter,
            'private' => $privateAdapter,
        ], $registry->getAdapters());
        $this->assertSame($default, $container->get(FilesystemOperator::class));
    }

    public function testConstructorRejectsEmptyMap(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one FilesystemAdapter');

        new FilesystemFlysystemServiceProvider(adapters: [], default: 'local');
    }

    public function testConstructorRejectsUnknownDefault(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Default filesystem "uploads"');

        new FilesystemFlysystemServiceProvider(
            adapters: [
                'local' => $this->createMock(FilesystemAdapter::class),
            ],
            default: 'uploads',
        );
    }

    public function testConstructorRejectsNonAdapterValues(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an instance of');

        new FilesystemFlysystemServiceProvider(
            adapters: [
                'local' => new stdClass(),
            ],
            default: 'local',
        );
    }
}
