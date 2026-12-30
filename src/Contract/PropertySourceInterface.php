<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Contract;

/**
 * Supplies raw property values to Environment; a source of your own implements it.
 *
 * Environment asks its sources from the last to the first, so a later source wins over an earlier one. A source receives
 * only canonical names and returns a scalar or null.
 */
interface PropertySourceInterface
{
    /**
     * Returns the stable diagnostic name of this source.
     *
     * @return non-empty-string
     */
    public function name(): string;

    /**
     * Reports whether this source contains the canonical property name, including a stored null value.
     */
    public function has(string $name): bool;

    /**
     * Returns the raw scalar value, or null when the property is absent or explicitly null.
     */
    public function get(string $name): string|int|float|bool|null;
}
