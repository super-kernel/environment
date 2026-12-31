<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Fixture;

use SuperKernel\Contract\BasePathInterface;

final readonly class FixtureBasePath implements BasePathInterface
{
    /**
     * @param non-empty-string $directory
     */
    public function __construct(private string $directory)
    {
    }

    public function __toString(): string
    {
        return $this->directory;
    }
}
