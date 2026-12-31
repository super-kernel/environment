<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\PropertySourceInterface;

use function array_key_exists;

#[PropertySource]
final readonly class TieFirstSource implements PropertySourceInterface
{
    private const array VALUES = [
        'sk-test.rank-1' => 'tie-first',
        'sk-test.rank-2' => 'tie-first',
        'sk-test.rank-3' => 'tie-first',
        'sk-test.rank-4' => 'tie-first',
    ];

    public function name(): string
    {
        return 'tie-first';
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
