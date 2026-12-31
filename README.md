<p align="right">
  <strong>English</strong> | <a href="README.zh-CN.md">中文文档</a>
</p>

# SuperKernel Environment

`super-kernel/environment` reads external properties, such as environment variables and `.env` files, from ordered sources and returns them as strictly checked strings, integers, floats, and booleans.

## Installation

```bash
composer require super-kernel/environment
```

The package needs the `filter` extension, which PHP includes by default, and installs `symfony/dotenv` to parse `.env` files.

## What it provides

- An environment that reads properties from a list of sources, where a later source overrides an earlier one.
- Sources for arrays, `.env` files, and the process environment.
- Typed accessors that return `null` for a missing property and reject an explicit value of the wrong kind.
- One property name, such as `mail.port`, for every source: process and `.env` sources read it as `MAIL_PORT`.
- A container entry for `EnvironmentInterface` that reads the process environment, then the project's `.env` file and the sources that an application or a package declares with `#[PropertySource]`.

It does not:

- define defaults or check values for other components; your configuration sources do;
- change `$_ENV`, `$_SERVER`, or the process environment when it reads a `.env` file;
- offer profiles, remote configuration, or reloading.

## Quick start

Read typed values with defaults below the process environment. Save the script as `bin/environment.php`:

```php
<?php

declare(strict_types=1);

use SuperKernel\Environment\Environment;
use SuperKernel\Environment\PropertySource\ArrayPropertySource;
use SuperKernel\Environment\PropertySource\ProcessEnvironmentPropertySource;

require dirname(__DIR__) . '/vendor/autoload.php';

$environment = new Environment([
    new ArrayPropertySource('defaults', ['app.debug' => 'off', 'app.workers' => '4']),
    new ProcessEnvironmentPropertySource(),
]);

var_dump($environment->getBool('app.debug'));
var_dump($environment->getInt('app.workers'));
var_dump($environment->getString('app.name'));
```

Run the script with a process variable:

```bash
APP_DEBUG=yes php bin/environment.php
```

It prints:

```text
bool(true)
int(4)
NULL
```

In an application, the container's `EnvironmentInterface` already reads the `.env` file in the project directory below the process environment. Declare a class as a source to add another one. In a project created from `super-kernel/skeleton`, save the project's `.env` file:

```dotenv
MAIL_HOST=smtp.example.com
MAIL_PORT=2525
```

Save a local override beside it as `.env.local`:

```dotenv
MAIL_PORT=2526
```

Read `.env.local` before `.env` with a source of a higher priority. Save the class as `src/Environment/LocalDotenv.php`:

```php
<?php

declare(strict_types=1);

namespace Src\Environment;

use SuperKernel\Contract\BasePathInterface;
use SuperKernel\Environment\Attribute\PropertySource;
use SuperKernel\Environment\Contract\PropertySourceInterface;
use SuperKernel\Environment\PropertySource\DotenvPropertySource;

#[PropertySource(priority: 10)]
final readonly class LocalDotenv implements PropertySourceInterface
{
    private DotenvPropertySource $file;

    public function __construct(BasePathInterface $basePath)
    {
        $this->file = new DotenvPropertySource($basePath . '/.env.local');
    }

    public function name(): string
    {
        return $this->file->name();
    }

    public function has(string $name): bool
    {
        return $this->file->has($name);
    }

    public function get(string $name): ?string
    {
        return $this->file->get($name);
    }
}
```

Read the environment from the container. Save the script as `bin/mail-settings.php`:

```php
<?php

declare(strict_types=1);

use SuperKernel\Di\Provider\ContainerProvider;
use SuperKernel\Environment\Contract\EnvironmentInterface;

require dirname(__DIR__) . '/vendor/autoload.php';

$environment = new ContainerProvider()()->get(EnvironmentInterface::class);

var_dump($environment->getString('mail.host'));
var_dump($environment->getInt('mail.port'));
```

Build the project and run the script, then run it again with a process variable:

```bash
skernel build
php bin/mail-settings.php
MAIL_HOST=mx.example.com php bin/mail-settings.php
```

It prints:

```text
string(16) "smtp.example.com"
int(2526)
string(14) "mx.example.com"
int(2526)
```

## Public surface

| Name | Kind | Purpose |
| --- | --- | --- |
| `SuperKernel\Environment\Contract\EnvironmentInterface` | Interface | `has()`, raw `get()`, and typed `getString()`, `getInt()`, `getFloat()`, and `getBool()`. |
| `SuperKernel\Environment\Environment` | Class | The environment over a list of sources, ordered from lowest to highest precedence. |
| `SuperKernel\Environment\Contract\PropertySourceInterface` | Interface | Implemented by a source: its name, whether it has a property, and the raw value. |
| `SuperKernel\Environment\PropertySource\ArrayPropertySource` | Class | Properties from an array, keyed by property name. |
| `SuperKernel\Environment\PropertySource\DotenvPropertySource` | Class | Properties from one `.env` file, optional by default. |
| `SuperKernel\Environment\PropertySource\ProcessEnvironmentPropertySource` | Class | Properties from the process environment. |
| `SuperKernel\Environment\Attribute\PropertySource` | Attribute | Adds the annotated `PropertySourceInterface` class to the container's environment, at its `priority`. |
| `SuperKernel\Environment\Provider\EnvironmentProvider` | Class | The factory provider of `EnvironmentInterface`: the process environment, then the project's `.env` file and the declared sources. |

## Behavior to know

- Property names are lowercase, with dots or hyphens, such as `mail.port` or `app.feature-flag`. Any other name raises `SuperKernel\Environment\Exception\InvalidPropertyNameException` with a message such as `Property name "APP_NAME" must use non-empty lowercase dotted or kebab notation, such as "app.workers".`
- A typed accessor raises `SuperKernel\Environment\Exception\InvalidEnvironmentValueException` for a value of the wrong kind, such as `Environment property app.workers must be an integer; string provided.` The message never contains the value.
- Booleans accept `1`, `0`, `true`, `false`, `yes`, `no`, `on`, and `off`, in any case.
- A required `.env` file that is missing, unreadable, or malformed raises `SuperKernel\Environment\Exception\PropertySourceLoadingException`; a missing optional file contributes nothing.
- The container's environment asks the process environment first, then the sources declared with `#[PropertySource]` and the `.env` file in the project directory, the higher `priority` first. The `.env` file has priority `0` and comes before declared sources of equal priority, which keep their discovery order. A missing `.env` file contributes nothing.
- The project directory comes from `SuperKernel\Contract\BasePathInterface`, which a container restored from `skernel build` holds; a container without it, such as a test container, reads no `.env` file.
- The container creates each declared source, so a source receives its constructor dependencies. A source that needs `EnvironmentInterface` itself is a circular dependency, reported as `Circular dependency: SuperKernel\Environment\Contract\EnvironmentInterface -> <source> -> SuperKernel\Environment\Contract\EnvironmentInterface.`
- A malformed `.env` file, or a class declared with `#[PropertySource]` that does not implement `PropertySourceInterface`, fails the lookup of `EnvironmentInterface` with `Unable to invoke factory "SuperKernel\Environment\Provider\EnvironmentProvider" for container entry "SuperKernel\Environment\Contract\EnvironmentInterface".` Its previous exception is the `PropertySourceLoadingException`, or an `InvalidPropertySourceException` such as `Src\Environment\LocalDotenv declares #[SuperKernel\Environment\Attribute\PropertySource] but does not implement SuperKernel\Environment\Contract\PropertySourceInterface.`
- An application class marked `#[Provider(EnvironmentInterface::class)]` replaces the container's environment, and with it the declared sources and the `.env` file.
- Run `skernel build` again after adding or changing a declared source, or start with `skernel run`, which builds first.

## Documentation

The developer documentation describes the sources, precedence, conversions, `.env` files, and use in an application with complete examples: [SuperKernel Environment](https://github.com/super-kernel/.github/blob/main/docs/en/components/environment.md).

## License

Released under the MIT License. See [LICENSE](LICENSE).
