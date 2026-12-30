<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Naming;

use SuperKernel\Environment\Exception\InvalidPropertyNameException;

use function addcslashes;
use function preg_match;
use function sprintf;
use function str_replace;
use function strtoupper;

/**
 * Canonical property-name validation and external variable-name mapping.
 *
 * @internal
 */
final class PropertyName
{
    private const string PATTERN = '/\A[a-z][a-z0-9]*(?:[.-][a-z0-9]+)*\z/';

    private const string INVALID_MESSAGE = 'Property name "%s" must use non-empty lowercase dotted or kebab notation, '
        . 'such as "app.workers".';

    /**
     * @return non-empty-string
     */
    public static function environmentVariable(string $name): string
    {
        self::assertValid($name);

        return strtoupper(str_replace([
            '.',
            '-',
        ], '_', $name));
    }

    public static function assertValid(string $name): void
    {
        if (1 === preg_match(self::PATTERN, $name)) {
            return;
        }

        // The name is escaped so that control bytes cannot reach the output; names are not secret, values are.
        throw new InvalidPropertyNameException(sprintf(self::INVALID_MESSAGE, addcslashes($name, "\0..\37\177\\\"")));
    }
}
