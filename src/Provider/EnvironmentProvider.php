<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Provider;

use SuperKernel\Attribute\FactoryProvider;
use SuperKernel\Environment\Contract\EnvironmentInterface;
use SuperKernel\Environment\Environment;
use SuperKernel\Environment\PropertySource\ProcessEnvironmentPropertySource;

/**
 * Creates the default environment over the process environment.
 *
 * DI discovers it through #[FactoryProvider]; an application `#[Provider(EnvironmentInterface::class)]` replaces it.
 */
#[FactoryProvider(EnvironmentInterface::class)]
final readonly class EnvironmentProvider
{
    public function __invoke(): EnvironmentInterface
    {
        return new Environment([
            new ProcessEnvironmentPropertySource(),
        ]);
    }
}
