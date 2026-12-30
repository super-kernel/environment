<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Exception;

use RuntimeException;

/**
 * Raised when a required dotenv file is missing or a dotenv file cannot be read or parsed.
 */
final class PropertySourceLoadingException extends RuntimeException implements EnvironmentExceptionInterface
{
}
