Packages Toolkit Utilities and Helpers for Laravel
==============

Sidekick is a set of helper functions and small classes for building Laravel packages. It covers the things most packages end up writing themselves: comparing Laravel, PHP and package versions, resolving package paths, reading environment variables, and inspecting Eloquent models.

[![tests](https://github.com/orchestral/sidekick/actions/workflows/tests.yaml/badge.svg?branch=1.2.x)](https://github.com/orchestral/sidekick/actions/workflows/tests.yaml)
[![Latest Stable Version](https://poser.pugx.org/orchestra/sidekick/version)](https://packagist.org/packages/orchestra/sidekick)
[![Total Downloads](https://poser.pugx.org/orchestra/sidekick/downloads)](https://packagist.org/packages/orchestra/sidekick)
[![Latest Unstable Version](https://poser.pugx.org/orchestra/sidekick/v/unstable)](//packagist.org/packages/orchestra/sidekick)
[![License](https://poser.pugx.org/orchestra/sidekick/license)](https://packagist.org/packages/orchestra/sidekick)
[![Coverage Status](https://coveralls.io/repos/github/orchestral/sidekick/badge.svg?branch=1.2.x)](https://coveralls.io/github/orchestral/sidekick?branch=1.2.x)

## Installation

```bash
composer require orchestra/sidekick
```

Sidekick doesn't require Laravel, so packages supporting any Laravel version can depend on it. Many helpers do use Laravel components, such as `illuminate/support`, or `illuminate/database` for the Eloquent helpers, so your package needs to require the components it uses. `php_binary()` also needs `symfony/process`.

Every function is declared inside a `function_exists()` check, so loading two copies of Sidekick doesn't cause a fatal error.

### Version Compatibility

| Sidekick | PHP | Laravel |
| --- | --- | --- |
| 1.2.x | 8.1+ | 10.x, 11.x, 12.x, 13.x |
| 1.1.x | 8.0+ | 9.x, 10.x, 11.x, 12.x, 13.x |
| 1.0.x | 8.0+ | 9.x, 10.x, 11.x, 12.x, 13.x |

## Usage

### Version comparison

Compare the installed version of Laravel, PHP, PHPUnit or any Composer package. Each function takes the same arguments as PHP's `version_compare()`: with an operator it returns a `bool`, without one it returns `-1`, `0` or `1`.

| Function | Compares |
| --- | --- |
| `laravel_version_compare($version, $operator = null)` | `laravel/framework` |
| `php_version_compare($version, $operator = null)` | The running PHP version |
| `phpunit_version_compare($version, $operator = null)` | `phpunit/phpunit` |
| `package_version_compare($package, $version, $operator = null)` | Any installed Composer package |

```php
use function Orchestra\Sidekick\laravel_version_compare;
use function Orchestra\Sidekick\package_version_compare;

if (laravel_version_compare('12.0.0', '>=')) {
    // Laravel 12 or later...
}

if (package_version_compare('livewire/livewire', '3.0.0', '<')) {
    // Livewire 2...
}
```

Versions are normalized with Composer's version parser before they're compared, so development versions such as Laravel's `14.x-dev` can be compared too. The normalized versions are also available from `laravel_normalize_version()`, `php_normalize_version()` and `phpunit_normalize_version()`.

`package_version_compare()` throws a `RuntimeException` when the package isn't installed. When a package is installed through another package's `replace` or `provide`, it checks the version against the replaced or provided version ranges instead.

### Paths

| Function | Description |
| --- | --- |
| `Filesystem\join_paths($basePath, ...$paths)` | Join path segments with `DIRECTORY_SEPARATOR`, skipping empty segments. |
| `package_path(...$path)` | Resolve a path from the root of the package. |
| `working_path(...$path)` | Resolve a path from the package root when running through the Testbench CLI, or from `base_path()` otherwise. |
| `transform_relative_path($path, $workingPath)` | Resolve a path starting with `./` from `$workingPath`. Other paths are returned unchanged. |
| `Filesystem\is_symlink($path)` | Determine if a path is a symlink, including directory junctions on Windows. |
| `Filesystem\filename_from_classname($className)` | Get the real path of the file declaring a loaded class, or `false`. |

```php
use function Orchestra\Sidekick\Filesystem\join_paths;
use function Orchestra\Sidekick\package_path;

join_paths(__DIR__, 'stubs', 'config.stub'); // "/path/to/src/stubs/config.stub"

package_path('resources', 'views'); // "/path/to/package/resources/views"
```

`package_path()` uses the `TESTBENCH_WORKING_PATH` constant or environment variable when it's set, and the root Composer package otherwise.

`Orchestra\Sidekick\join_paths()` and `Orchestra\Sidekick\is_symlink()` are still available and call the `Filesystem` functions, but new code should use the `Filesystem` namespace.

### Runtime

| Function | Description |
| --- | --- |
| `after_resolving($app, $name, $callback)` | Run `$callback` after `$name` is resolved from the container. Runs it straight away when `$name` is already resolved. |
| `once($callback)` | Wrap `$callback` in a closure that calls it the first time and returns the same result afterwards. |
| `is_safe_callable($value)` | Determine if a value is callable without being a function name string, such as `'system'`. Use it before calling values from user input or configuration. |
| `is_testbench_cli($dusk = null)` | Determine if the code runs through the Testbench CLI. Pass `true` or `false` to check whether it's Testbench Dusk. |
| `php_binary()` | Find the PHP binary, including [Laravel Herd](https://herd.laravel.com)'s. Falls back to `php`. |
| `windows_os()` | Determine if PHP runs on Windows. |

```php
use Illuminate\Contracts\View\Factory;

use function Orchestra\Sidekick\after_resolving;

after_resolving($this->app, 'view', function (Factory $view) {
    $view->addNamespace('acme', __DIR__.'/../resources/views');
});
```

### Enums

| Function | Description |
| --- | --- |
| `enum_name($enum)` | Get a readable name from an enum case's name: underscores become spaces and each word is title-cased, so `PENDING_REVIEW` becomes `Pending Review`. |
| `enum_value($value, $default = null)` | Get the value of a backed enum, or the name of a pure enum. Other values are returned unchanged, and `null` returns `$default`, which can be a closure. |

```php
use function Orchestra\Sidekick\enum_value;

enum_value(Status::Active); // "active"
enum_value('active'); // "active"
enum_value(null, 'draft'); // "draft"
```

### Environment variables

`Orchestra\Sidekick\Env` extends Laravel's `Illuminate\Support\Env` with a few methods:

| Method | Description |
| --- | --- |
| `Env::has($key)` | Determine if an environment variable is set, even when its value is empty or `null`. |
| `Env::set($key, $value)` | Set an environment variable. |
| `Env::forget($key)` | Unset an environment variable. |
| `Env::forward($key, $default = null)` | Get a value that can be passed to a child process, encoded with `Env::encode()`. Returns `false` when the variable isn't set and no default is given. |
| `Env::encode($value)` | Encode `null`, `true`, `false` and empty values as `(null)`, `(true)`, `(false)` and `(empty)`, which `Env::get()` decodes. |

### Values

| Class | Description |
| --- | --- |
| `SensitiveValue` | Wrap a value that mustn't be logged or displayed. It serializes to `******` as a string and as JSON, and is empty in `var_dump()`. Use `getValue()` to get the original value. |
| `UndefinedValue` | Tell a missing value apart from `null`. It serializes to `null` as JSON, and `UndefinedValue::equalsTo($value)` is `true` for both. |
| `FluentDecorator` | Extend it to build a typed wrapper around `Illuminate\Support\Fluent`. Array access, property access and method calls are forwarded to the `Fluent` instance. |

`Http\safe_int($value)` converts integers outside JavaScript's safe integer range (±9007199254740991) to strings, and numeric strings inside it to integers, so large IDs keep their value in JSON responses.

### Eloquent

The `Orchestra\Sidekick\Eloquent` namespace has helpers for working with models, including models from other packages you can't change. Functions that accept a model also accept its class name.

| Function | Description |
| --- | --- |
| `table_name($model)` | Get the model's table name. |
| `column_name($model, $attribute)` | Get the column name qualified with the table, such as `users.email`. |
| `model_key_type($model)` | Get the key type: `ulid`, `uuid`, `int` or `string`. |
| `model_exists($model)` | Determine if a value is a model that exists in the database. |
| `model_from($model, $attributes)` | Make a model instance with the given raw attributes, without saving it or applying mass assignment rules. |
| `is_pivot_model($model)` | Determine if a model is a pivot model. |

#### Tracking changes

`model_state()` and `model_diff()` describe how a model changed, such as for an audit log:

```php
use function Orchestra\Sidekick\Eloquent\model_state;

$user->update(['name' => 'Taylor']);

[$original, $changes] = model_state($user, withTimestamps: false);

// $original: ['name' => 'Taylor Otwell']
// $changes: ['name' => 'Taylor']
```

`$original` is `null` when the model was just created. `model_diff()` returns only `$changes`. Both accept a list of attributes to exclude, and include timestamps unless `withTimestamps` is `false`. Hidden attributes are wrapped in `SensitiveValue`, and other values are converted to scalars with `normalize_value()`, which turns dates into ISO 8601 strings, backed enums into their values, and arrays and objects into JSON.

To know the original values after a model is saved, Sidekick uses the model's `getPrevious()` method, added in Laravel 12.15. On earlier Laravel versions, add the `Orchestra\Sidekick\Eloquent\Concerns\HasPreviousAttributes` trait to the model, or call `model_snapshot($model)` before it's saved.

### Console

#### `Task`

`Orchestra\Sidekick\Console\Task` runs a step of a command and reports its result. It supports a `--pretend` option: when pretending, the action is skipped and reported as successful.

```php
use Orchestra\Sidekick\Console\Task;

Task::action(fn () => $filesystem->copy($stub, $target))
    ->requirements(fn () => ! $filesystem->exists($target))
    ->response(function (bool $result, bool $pretending) use ($target) {
        $this->components->info($pretending ? "Would copy [{$target}]." : "Copied [{$target}].");
    })
    ->dispatch($this->option('pretend'));
```

The task doesn't run when its requirements return `false`.

#### `PackageManager`

The `Orchestra\Sidekick\Console\PackageManager` enum builds commands for the JavaScript package manager a project uses: `Npm`, `Pnpm`, `Yarn` or `Bun`.

```php
use Orchestra\Sidekick\Console\PackageManager;

$manager = PackageManager::detect(base_path()); // PackageManager::Pnpm

$manager->installDevDependencies(['vite', 'laravel-vite-plugin']);
// "pnpm add --save-dev vite laravel-vite-plugin"

$manager->runScript('build'); // "pnpm run build"
```

`detect()` uses the `packageManager` field of `package.json` first, then the lockfile in the directory, and falls back to `Npm`. Arguments that aren't plain package names or version constraints are escaped with `escapeshellarg()`.

#### `ConfiguresPrompts`

The `Orchestra\Sidekick\Console\Concerns\ConfiguresPrompts` trait makes [Laravel Prompts](https://laravel.com/docs/prompts) fall back to Symfony Console questions. Call `$this->configurePrompts($input, $output)` from a Symfony command. Prompts fall back when the input isn't interactive, on Windows, and unless the `PROMPTS_ENABLED` environment variable is set to a truthy value.

## Contributing

Thank you for considering contributing to Sidekick! You can read the contribution guide [here](CONTRIBUTING.md).

## Code of Conduct

In order to ensure that the community is welcoming to all, please review and abide by the [Code of Conduct](CODE_OF_CONDUCT.md).

## Security Vulnerabilities

Please review [our security policy](SECURITY.md) on how to report security vulnerabilities.

## License

Sidekick is open-sourced software licensed under the [MIT license](LICENSE).
