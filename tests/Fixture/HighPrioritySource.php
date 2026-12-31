<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\PropertySourceInterface;

use function array_key_exists;

#[PropertySource(priority: 10)]
final readonly class HighPrioritySource implements PropertySourceInterface
{
    private const array VALUES = [
        'sk-test.rank-1' => 'high',
        'sk-test.rank-2' => 'high',
    ];

    public function name(): string
    {
        return 'high';
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, self::VALUES);
    }

    public function get(string $name): ?string
    {
        return self::VALUES[$name] ?? null;
    }
}
