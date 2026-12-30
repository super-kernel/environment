<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Exception;

use InvalidArgumentException;

/**
 * Raised when a property name is not canonical lowercase dotted or kebab notation; the message names it.
 */
final class InvalidPropertyNameException extends InvalidArgumentException implements EnvironmentExceptionInterface
{
}
