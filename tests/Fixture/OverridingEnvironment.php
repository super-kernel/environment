<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Attribute\Provider;
use SuperKernel\Environment\Contract\EnvironmentInterface;

#[Provider(EnvironmentInterface::class)]
final readonly class OverridingEnvironment implements EnvironmentInterface
{
    public function has(string $name): bool
    {
        return false;
    }

    public function get(string $name): null
    {
        return null;
    }

    public function getString(string $name): null
    {
        return null;
    }

    public function getInt(string $name): null
    {
        return null;
    }

    public function getFloat(string $name): null
    {
        return null;
    }

    public function getBool(string $name): null
    {
        return null;
    }
}
