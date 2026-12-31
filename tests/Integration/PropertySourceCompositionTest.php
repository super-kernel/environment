<?php

declare(strict_types=1);

namespace SuperKernel\Environment\Tests\Integration;

use PHPUnit\Framework\TestCase;
use ReflectionException;
use SuperKernel\Contract\BasePathInterface;
use SuperKernel\Di\Container;
use SuperKernel\Di\Exception\ResolutionException;
use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\EnvironmentInterface;
use SuperKernel\Environment\Contract\PropertySourceInterface;
use SuperKernel\Environment\Exception\InvalidPropertySourceException;
use SuperKernel\Environment\Exception\PropertySourceLoadingException;
use SuperKernel\Environment\Provider\EnvironmentProvider;
use SuperKernel\Environment\Tests\Fixture\EnvironmentReadingSource;
use SuperKernel\Environment\Tests\Fixture\FixtureBasePath;
use SuperKernel\Environment\Tests\Fixture\HighPrioritySource;
use SuperKernel\Environment\Tests\Fixture\InjectedPropertySource;
use SuperKernel\Environment\Tests\Fixture\LowPrioritySource;
use SuperKernel\Environment\Tests\Fixture\NotAPropertySource;
use SuperKernel\Environment\Tests\Fixture\OverridingEnvironment;
use SuperKernel\Environment\Tests\Fixture\TieFirstSource;
use SuperKernel\Environment\Tests\Fixture\TieSecondSource;
use SuperKernel\Testing\TestContainer;
use Throwable;

use function file_put_contents;
use function getenv;
use function is_file;
use function mkdir;
use function putenv;
use function rmdir;
use function sprintf;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class PropertySourceCompositionTest extends TestCase
{
    /** The declared sources of every priority, among them two of priority 0. */
    private const array DECLARED_SOURCES = [
        HighPrioritySource::class,
        TieFirstSource::class,
        TieSecondSource::class,
        LowPrioritySource::class,
    ];

    private const string DOTENV = "SK_TEST_RANK_1=dotenv\nSK_TEST_RANK_2=dotenv\nSK_TEST_RANK_3=dotenv\n";

    private string|false $previousRankOne;

    private ?string $projectDirectory = null;

    protected function setUp(): void
    {
        $this->previousRankOne = getenv('SK_TEST_RANK_1');
        putenv('SK_TEST_RANK_1');
    }

    protected function tearDown(): void
    {
        false === $this->previousRankOne
            ? putenv('SK_TEST_RANK_1')
            : putenv('SK_TEST_RANK_1=' . $this->previousRankOne);

        if (null !== $this->projectDirectory) {
            if (is_file($this->projectDirectory . '/.env')) {
                unlink($this->projectDirectory . '/.env');
            }

            rmdir($this->projectDirectory);
        }
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testAsksTheProcessFirstThenSourcesByPriorityWithTheDotenvFileFirstAmongEqualPriorities(): void
    {
        putenv('SK_TEST_RANK_1=process');
        $environment = $this->environment(self::DECLARED_SOURCES, self::DOTENV);

        self::assertSame(
            [
                'process',
                'high',
                'dotenv',
                'tie-first',
                'tie-second',
                'low',
            ],
            $this->ranks($environment),
        );

        putenv('SK_TEST_RANK_1');

        self::assertSame('high', $environment->getString('sk-test.rank-1'));
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testReadsNoDotenvFileWithoutABasePath(): void
    {
        $this->projectDirectory = $this->createProjectDirectory(self::DOTENV);
        $environment = TestContainer::create([
            EnvironmentProvider::class,
            ...self::DECLARED_SOURCES,
        ])->get(EnvironmentInterface::class);

        self::assertInstanceOf(EnvironmentInterface::class, $environment);
        self::assertSame(
            [
                'high',
                'high',
                'tie-first',
                'tie-first',
                'tie-second',
                'low',
            ],
            $this->ranks($environment),
        );
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testAMissingDotenvFileAddsNothing(): void
    {
        $environment = $this->environment([
            TieSecondSource::class,
        ], null);

        self::assertSame('tie-second', $environment->getString('sk-test.rank-1'));
        self::assertFalse($environment->has('sk-test.rank-6'));
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testAMalformedDotenvFileFailsTheLookupOfTheEnvironment(): void
    {
        $container = $this->container([], "NOT A DOTENV DECLARATION\n");

        try {
            $container->get(EnvironmentInterface::class);
            self::fail('Expected the malformed .env file to fail the lookup.');
        } catch (ResolutionException $exception) {
            self::assertSame($this->factoryFailure(), $exception->getMessage());
            $previous = $exception->getPrevious();
            self::assertInstanceOf(PropertySourceLoadingException::class, $previous);
            self::assertSame(
                sprintf('Unable to parse dotenv file %s/.env.', $this->projectDirectory),
                $previous->getMessage(),
            );
        }
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testADeclaredClassThatIsNoPropertySourceFailsTheLookupOfTheEnvironment(): void
    {
        $container = $this->container([
            NotAPropertySource::class,
        ], null);

        try {
            $container->get(EnvironmentInterface::class);
            self::fail('Expected the declared class that is no source to fail the lookup.');
        } catch (ResolutionException $exception) {
            self::assertSame($this->factoryFailure(), $exception->getMessage());
            $previous = $exception->getPrevious();
            self::assertInstanceOf(InvalidPropertySourceException::class, $previous);
            self::assertSame(
                sprintf(
                    '%s declares #[%s] but does not implement %s.',
                    NotAPropertySource::class,
                    PropertySource::class,
                    PropertySourceInterface::class,
                ),
                $previous->getMessage(),
            );
        }
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testCreatesADeclaredSourceWithItsConstructorDependencies(): void
    {
        $environment = $this->environment([
            InjectedPropertySource::class,
        ], null);

        self::assertSame($this->projectDirectory, $environment->getString('sk-test.base-path'));
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testASourceThatReadsTheEnvironmentIsACircularDependency(): void
    {
        $container = $this->container([
            EnvironmentReadingSource::class,
        ], null);

        try {
            $container->get(EnvironmentInterface::class);
            self::fail('Expected a circular dependency.');
        } catch (ResolutionException $exception) {
            self::assertSame(
                sprintf(
                    'Circular dependency: %s -> %s -> %s.',
                    EnvironmentInterface::class,
                    EnvironmentReadingSource::class,
                    EnvironmentInterface::class,
                ),
                $exception->getMessage(),
            );
        }
    }

    /** @throws Throwable When fixture setup or the operation under test throws */
    public function testAnApplicationProviderReplacesTheDefaultEnvironmentWithItsSources(): void
    {
        putenv('SK_TEST_RANK_1=process');
        $declared = $this->environment([
            HighPrioritySource::class,
        ], self::DOTENV);

        self::assertSame('high', $declared->getString('sk-test.rank-2'));
        self::assertSame('dotenv', $declared->getString('sk-test.rank-3'));

        $environment = TestContainer::create(
            [
                EnvironmentProvider::class,
                OverridingEnvironment::class,
                HighPrioritySource::class,
            ],
            [
                BasePathInterface::class => new FixtureBasePath((string) $this->projectDirectory),
            ],
        )->get(EnvironmentInterface::class);

        self::assertInstanceOf(OverridingEnvironment::class, $environment);
        self::assertNull($environment->getString('sk-test.rank-1'));
        self::assertNull($environment->getString('sk-test.rank-2'));
        self::assertNull($environment->getString('sk-test.rank-3'));
    }

    /**
     * @param list<class-string> $sources
     *
     * @throws Throwable When fixture setup or the lookup throws
     */
    private function environment(array $sources, ?string $dotenv): EnvironmentInterface
    {
        $environment = $this->container($sources, $dotenv)->get(EnvironmentInterface::class);
        self::assertInstanceOf(EnvironmentInterface::class, $environment);

        return $environment;
    }

    /**
     * Creates a container with a base path whose `.env` file holds the given content, or that has no `.env` file.
     *
     * @param list<class-string> $sources
     *
     * @throws ReflectionException When a class cannot be reflected
     */
    private function container(array $sources, ?string $dotenv): Container
    {
        $this->projectDirectory = $this->createProjectDirectory($dotenv);

        return TestContainer::create(
            [
                EnvironmentProvider::class,
                ...$sources,
            ],
            [
                BasePathInterface::class => new FixtureBasePath($this->projectDirectory),
            ],
        );
    }

    /**
     * @return non-empty-string
     */
    private function createProjectDirectory(?string $dotenv): string
    {
        $directory = tempnam(sys_get_temp_dir(), 'super-kernel-project-');
        self::assertIsString($directory);
        self::assertNotSame('', $directory);
        unlink($directory);
        mkdir($directory);

        if (null !== $dotenv) {
            file_put_contents($directory . '/.env', $dotenv);
        }

        return $directory;
    }

    /**
     * Reads `sk-test.rank-1` to `sk-test.rank-6`, each held by the source of that rank and every source below it.
     *
     * @return list<string|null>
     */
    private function ranks(EnvironmentInterface $environment): array
    {
        $ranks = [];

        foreach ([
            1,
            2,
            3,
            4,
            5,
            6,
        ] as $rank) {
            $ranks[] = $environment->getString('sk-test.rank-' . $rank);
        }

        return $ranks;
    }

    private function factoryFailure(): string
    {
        return sprintf(
            'Unable to invoke factory "%s" for container entry "%s".',
            EnvironmentProvider::class,
            EnvironmentInterface::class,
        );
    }
}
