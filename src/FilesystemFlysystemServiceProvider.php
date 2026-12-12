<?php declare(strict_types=1);

namespace Concept\Extensions\FilesystemFlysystem;

use Concept\Extensions\Event\Events\ExtensionAwakened;
use Concept\Extensions\Event\Support\EventDispatcherResolver;
use InvalidArgumentException;
use League\Container\ServiceProvider\AbstractServiceProvider;
use League\Flysystem\FilesystemOperator;

final class FilesystemFlysystemServiceProvider extends AbstractServiceProvider
{
    private const string EXTENSION_NAME = 'filesystem-flysystem';

    private const string ERR_EMPTY_FILESYSTEMS = 'FilesystemFlysystemServiceProvider requires at least one FilesystemOperator.';

    private const string ERR_INVALID_OPERATOR = 'Filesystem "%s" must be an instance of %s.';

    private const string ERR_UNKNOWN_DEFAULT = 'Default filesystem "%s" is not present in the filesystems map.';

    /** @var non-empty-array<string, FilesystemOperator> */
    private readonly array $filesystems;

    /**
     * @param array<string, mixed> $filesystems Pre-built operators keyed by name (glue-owned).
     */
    public function __construct(
        array $filesystems,
        private readonly string $default,
    ) {
        if ($filesystems === []) {
            throw new InvalidArgumentException(self::ERR_EMPTY_FILESYSTEMS);
        }

        $validated = [];
        foreach ($filesystems as $name => $operator) {
            if (!$operator instanceof FilesystemOperator) {
                throw new InvalidArgumentException(sprintf(
                    self::ERR_INVALID_OPERATOR,
                    (string) $name,
                    FilesystemOperator::class,
                ));
            }

            $validated[(string) $name] = $operator;
        }

        if (!isset($validated[$this->default])) {
            throw new InvalidArgumentException(sprintf(self::ERR_UNKNOWN_DEFAULT, $this->default));
        }

        $this->filesystems = $validated;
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

            return new FilesystemRegistry($this->filesystems, $this->default);
        })->setShared(true);

        $container->add(FilesystemOperator::class, function () use ($container): FilesystemOperator {
            /** @var FilesystemRegistry $registry */
            $registry = $container->get(FilesystemRegistry::class);

            return $registry->getDefault();
        })->setShared(true);
    }
}
