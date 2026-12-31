<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Attribute;

use Attribute;

/**
 * Adds the annotated class, which implements PropertySourceInterface, to the sources of the default environment.
 *
 * The default environment asks the process environment first, then the declared sources and the project's `.env`
 * file, the higher `priority` first. The `.env` file has priority 0 and is asked before declared sources of equal
 * priority; declared sources of equal priority are asked in discovery order.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PropertySource
{
    public function __construct(public int $priority = 0)
    {
    }
}
