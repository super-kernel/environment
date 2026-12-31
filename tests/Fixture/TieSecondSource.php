<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\PropertySourceInterface;

use function array_key_exists;

#[PropertySource]
final readonly class TieSecondSource implements PropertySourceInterface
{
    private const array VALUES = [
        'sk-test.rank-1' => 'tie-second',
        'sk-test.rank-2' => 'tie-second',
        'sk-test.rank-3' => 'tie-second',
        'sk-test.rank-4' => 'tie-second',
        'sk-test.rank-5' => 'tie-second',
    ];

    public function name(): string
    {
        return 'tie-second';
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
