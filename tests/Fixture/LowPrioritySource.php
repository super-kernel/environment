<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\PropertySourceInterface;

use function array_key_exists;

#[PropertySource(priority: -5)]
final readonly class LowPrioritySource implements PropertySourceInterface
{
    private const array VALUES = [
        'sk-test.rank-1' => 'low',
        'sk-test.rank-2' => 'low',
        'sk-test.rank-3' => 'low',
        'sk-test.rank-4' => 'low',
        'sk-test.rank-5' => 'low',
        'sk-test.rank-6' => 'low',
    ];

    public function name(): string
    {
        return 'low';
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
