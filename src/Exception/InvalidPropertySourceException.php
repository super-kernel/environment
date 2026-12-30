<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Exception;

use InvalidArgumentException;

/**
 * Raised when Environment receives sources that are not a list of property sources, or a source has an invalid name or
 * value.
 */
final class InvalidPropertySourceException extends InvalidArgumentException implements EnvironmentExceptionInterface
{
}
