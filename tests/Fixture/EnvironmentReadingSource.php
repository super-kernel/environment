<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\EnvironmentInterface;
use SuperKernel\Environment\Contract\PropertySourceInterface;

#[PropertySource]
final readonly class EnvironmentReadingSource implements PropertySourceInterface
{
    public function __construct(private EnvironmentInterface $environment)
    {
    }

    public function name(): string
    {
        return 'environment-reading';
    }

    public function has(string $name): bool
    {
        return $this->environment->has($name);
    }

    public function get(string $name): string|int|float|bool|null
    {
        return $this->environment->get($name);
    }
}
