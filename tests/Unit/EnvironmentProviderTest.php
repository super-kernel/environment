<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use SuperKernel\Attribute\FactoryProvider;
use SuperKernel\Contract\AnnotationCollectorInterface;
use SuperKernel\Contract\BasePathInterface;
use SuperKernel\Environment\Contract\EnvironmentInterface;
use SuperKernel\Environment\Provider\EnvironmentProvider;

use function array_map;

final class EnvironmentProviderTest extends TestCase
{
    /** @throws ReflectionException When the provider or its methods cannot be reflected */
    public function testDeclaresTheFactoryProviderOfTheEnvironment(): void
    {
        $reflection = new ReflectionClass(EnvironmentProvider::class);
        $attributes = $reflection->getAttributes(FactoryProvider::class);
        $constructor = $reflection->getConstructor();
        $invoke = $reflection->getMethod('__invoke');
        $returnType = $invoke->getReturnType();

        self::assertTrue($reflection->isFinal());
        self::assertTrue($reflection->isReadOnly());
        self::assertCount(1, $attributes);
        self::assertSame(EnvironmentInterface::class, $attributes[0]->newInstance()->className);
        self::assertNotNull($constructor);
        self::assertSame(
            [
                ContainerInterface::class,
            ],
            array_map(static fn($parameter): string => (string) $parameter->getType(), $constructor->getParameters()),
        );
        self::assertSame(
            [
                AnnotationCollectorInterface::class,
                '?' . BasePathInterface::class,
            ],
            array_map(static fn($parameter): string => (string) $parameter->getType(), $invoke->getParameters()),
        );
        self::assertTrue($invoke->getParameters()[1]->isDefaultValueAvailable());
        self::assertNull($invoke->getParameters()[1]->getDefaultValue());
        self::assertInstanceOf(ReflectionNamedType::class, $returnType);
        self::assertSame(EnvironmentInterface::class, $returnType->getName());
    }
}
