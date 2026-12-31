<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Unit;

use Attribute;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use SuperKernel\Environment\Attribute\PropertySource;

final class PropertySourceAttributeTest extends TestCase
{
    public function testDeclaresANonRepeatableClassAttributeWithAPriority(): void
    {
        $reflection = new ReflectionClass(PropertySource::class);
        $native = $reflection->getAttributes(Attribute::class);
        $parameters = $reflection->getConstructor()?->getParameters() ?? [];

        self::assertTrue($reflection->isFinal());
        self::assertTrue($reflection->isReadOnly());
        self::assertCount(1, $native);
        self::assertSame(Attribute::TARGET_CLASS, $native[0]->newInstance()->flags);
        self::assertCount(1, $parameters);
        self::assertSame('priority', $parameters[0]->getName());
        self::assertSame('int', (string) $parameters[0]->getType());
        self::assertSame(0, new PropertySource()->priority);
        self::assertSame(-5, new PropertySource(-5)->priority);
    }
}
