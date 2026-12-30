<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Contract;

use SuperKernel\Environment\Exception\InvalidEnvironmentValueException;
use SuperKernel\Environment\Exception\InvalidPropertyNameException;

/**
 * Reads typed application properties by canonical name, such as `mail.port` or `app.feature-flag`.
 *
 * A property that a source stores as null is present: has() reports true and the getters return null. The typed
 * getters convert an explicit value and raise when it cannot be converted; an absent property returns null.
 */
interface EnvironmentInterface
{
    /**
     * @throws InvalidPropertyNameException when the name is not canonical lowercase dotted or kebab notation
     */
    public function has(string $name): bool;

    /**
     * @throws InvalidPropertyNameException when the name is not canonical lowercase dotted or kebab notation
     */
    public function get(string $name): string|int|float|bool|null;

    /**
     * @throws InvalidPropertyNameException when the name is not canonical lowercase dotted or kebab notation
     */
    public function getString(string $name): ?string;

    /**
     * @throws InvalidEnvironmentValueException when an explicit value is not an integer
     * @throws InvalidPropertyNameException     when the name is not canonical lowercase dotted or kebab notation
     */
    public function getInt(string $name): ?int;

    /**
     * @throws InvalidEnvironmentValueException when an explicit value is not a finite number
     * @throws InvalidPropertyNameException     when the name is not canonical lowercase dotted or kebab notation
     */
    public function getFloat(string $name): ?float;

    /**
     * @throws InvalidEnvironmentValueException when an explicit value is not a recognized boolean
     * @throws InvalidPropertyNameException     when the name is not canonical lowercase dotted or kebab notation
     */
    public function getBool(string $name): ?bool;
}
