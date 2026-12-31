<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Provider;

use Psr\Container\ContainerExceptionInterface;
use Psr\Container\ContainerInterface;
use Psr\Container\NotFoundExceptionInterface;
use SuperKernel\Attribute\FactoryProvider;
use SuperKernel\Contract\AnnotationCollectorInterface;
use SuperKernel\Contract\BasePathInterface;
use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\EnvironmentInterface;
use SuperKernel\Environment\Contract\PropertySourceInterface;
use SuperKernel\Environment\Environment;
use SuperKernel\Environment\Exception\InvalidPropertySourceException;
use SuperKernel\Environment\Exception\PropertySourceLoadingException;
use SuperKernel\Environment\PropertySource\DotenvPropertySource;
use SuperKernel\Environment\PropertySource\ProcessEnvironmentPropertySource;

use function array_reverse;
use function is_a;
use function sprintf;
use function usort;

/**
 * Creates the default environment: the process environment first, then the optional `.env` file in the project
 * directory and the classes declared with #[PropertySource], the higher priority first.
 *
 * DI discovers it through #[FactoryProvider]; an application `#[Provider(EnvironmentInterface::class)]` replaces it,
 * together with the declared sources and the `.env` file.
 */
#[FactoryProvider(EnvironmentInterface::class)]
final readonly class EnvironmentProvider
{
    public function __construct(private ContainerInterface $container)
    {
    }

    /**
     * Composes the sources; without a base path, as in a test container that holds none, no `.env` file is read.
     *
     * @throws InvalidPropertySourceException When a class declared with #[PropertySource] is not a property source
     * @throws PropertySourceLoadingException When the project's `.env` file cannot be read or parsed
     * @throws NotFoundExceptionInterface     When the container has no entry for a declared source
     * @throws ContainerExceptionInterface    When the container cannot create a declared source
     */
    public function __invoke(
        AnnotationCollectorInterface $collector,
        ?BasePathInterface           $basePath = null,
    ): EnvironmentInterface
    {
        /** @var list<array{source: PropertySourceInterface|class-string, priority: int, order: int}> $declarations */
        $declarations = [];
        $order = 0;

        if (null !== $basePath) {
            $declarations[] = [
                'source'   => new DotenvPropertySource($basePath . '/.env'),
                'priority' => 0,
                'order'    => $order++,
            ];
        }

        foreach ($collector->getClassesWithAttribute(PropertySource::class) as $className => [$attribute]) {
            if (!is_a($className, PropertySourceInterface::class, true)) {
                throw new InvalidPropertySourceException(sprintf(
                    '%s declares #[%s] but does not implement %s.',
                    $className,
                    PropertySource::class,
                    PropertySourceInterface::class,
                ));
            }

            $declarations[] = [
                'source'   => $className,
                'priority' => $attribute->attribute()->priority,
                'order'    => $order++,
            ];
        }

        usort(
            $declarations,
            static fn(array $left, array $right): int => $right['priority'] <=> $left['priority']
                ?: $left['order'] <=> $right['order'],
        );

        $sources = [];

        foreach (array_reverse($declarations) as $declaration) {
            $source = $declaration['source'];
            $sources[] = $source instanceof PropertySourceInterface ? $source : $this->container->get($source);
        }

        $sources[] = new ProcessEnvironmentPropertySource();

        return new Environment($sources);
    }
}
