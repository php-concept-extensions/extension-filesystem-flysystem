<?php declare(strict_types=1);

namespace Concept\Extensions\FilesystemFlysystem;

use Concept\Extensions\Event\Events\ExtensionAwakened;
use Concept\Extensions\Event\Support\EventDispatcherResolver;
use InvalidArgumentException;
use League\Container\ServiceProvider\AbstractServiceProvider;
use League\Flysystem\Filesystem;
use League\Flysystem\FilesystemAdapter;
use League\Flysystem\FilesystemOperator;

final class FilesystemFlysystemServiceProvider extends AbstractServiceProvider
{
    private const string EXTENSION_NAME = 'filesystem-flysystem';

    private const string ERR_EMPTY_ADAPTERS = 'FilesystemFlysystemServiceProvider requires at least one FilesystemAdapter.';

    private const string ERR_INVALID_ADAPTER = 'Filesystem "%s" must be an instance of %s.';

    private const string ERR_UNKNOWN_DEFAULT = 'Default filesystem "%s" is not present in the adapters map.';

    /** @var non-empty-array<string, FilesystemAdapter> */
    private readonly array $adapters;

    /** @var non-empty-array<string, FilesystemOperator> */
    private readonly array $filesystems;

    /**
     * @param array<string, mixed> $adapters Glue-owned Flysystem adapters keyed by name.
     */
    public function __construct(
        array $adapters,
        private readonly string $default,
    ) {
        if ($adapters === []) {
            throw new InvalidArgumentException(self::ERR_EMPTY_ADAPTERS);
        }

        $validatedAdapters = [];
        $filesystems = [];

        foreach ($adapters as $name => $adapter) {
            if (!$adapter instanceof FilesystemAdapter) {
                throw new InvalidArgumentException(sprintf(
                    self::ERR_INVALID_ADAPTER,
                    (string) $name,
                    FilesystemAdapter::class,
                ));
            }

            $key = (string) $name;
            $validatedAdapters[$key] = $adapter;
            $filesystems[$key] = new Filesystem($adapter);
        }

        if (!isset($validatedAdapters[$this->default])) {
            throw new InvalidArgumentException(sprintf(self::ERR_UNKNOWN_DEFAULT, $this->default));
        }

        $this->adapters = $validatedAdapters;
        $this->filesystems = $filesystems;
    }

    public function provides(string $id): bool
    {
        return $id === FilesystemOperator::class || $id === FilesystemRegistry::class;
    }

    public function register(): void
    {
        $container = $this->getContainer();

        $container->add(FilesystemRegistry::class, function () use ($container): FilesystemRegistry {
            EventDispatcherResolver::optional($container)?->dispatch(new ExtensionAwakened(
                extensionName: self::EXTENSION_NAME,
                anchorId: FilesystemRegistry::class,
            ));

            return new FilesystemRegistry($this->adapters, $this->filesystems, $this->default);
        })->setShared(true);

        $container->add(FilesystemOperator::class, function () use ($container): FilesystemOperator {
            /** @var FilesystemRegistry $registry */
            $registry = $container->get(FilesystemRegistry::class);

            return $registry->getDefault();
        })->setShared(true);
    }
}
