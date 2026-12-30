<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Exception;

use RuntimeException;

/**
 * Raised by a typed getter when an explicit value cannot be converted; the message names the property and the native
 * type, never the value.
 */
final class InvalidEnvironmentValueException extends RuntimeException implements EnvironmentExceptionInterface
{
}
