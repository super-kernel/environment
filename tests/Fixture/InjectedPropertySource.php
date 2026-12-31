<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Contract\BasePathInterface;
use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\PropertySourceInterface;

#[PropertySource]
final readonly class InjectedPropertySource implements PropertySourceInterface
{
    public function __construct(private BasePathInterface $basePath)
    {
    }

    public function name(): string
    {
        return 'injected';
    }

    public function has(string $name): bool
    {
        return 'sk-test.base-path' === $name;
    }

    public function get(string $name): ?string
    {
        return 'sk-test.base-path' === $name ? (string) $this->basePath : null;
    }
}
