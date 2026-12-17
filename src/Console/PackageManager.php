<?php

namespace Orchestra\Sidekick\Console;

use function Orchestra\Sidekick\Filesystem\join_paths;

enum PackageManager: string
{
    case Npm = 'npm';
    case Pnpm = 'pnpm';
    case Yarn = 'yarn';
    case Bun = 'bun';

    /**
     * The lockfiles written by each package manager, in order of precedence.
     *
     * @var array<string, string>
     */
    public const LOCKFILES = [
        'pnpm-lock.yaml' => 'pnpm',
        'yarn.lock' => 'yarn',
        'bun.lock' => 'bun',
        'bun.lockb' => 'bun',
        'package-lock.json' => 'npm',
    ];

    /**
     * Detect the package manager used in the given directory.
     *
     * Uses the `packageManager` field of `package.json` (Corepack), then the lockfile, then falls back to NPM.
     */
    public static function detect(string $path): self
    {
        $packageJson = join_paths($path, 'package.json');

        if (is_file($packageJson)) {
            /** @var mixed $package */
            $package = json_decode((string) file_get_contents($packageJson), true);

            if (\is_array($package)
                && \is_string($field = $package['packageManager'] ?? null)
                && ! \is_null($manager = self::tryFrom(strtolower(explode('@', $field, 2)[0])))) {
                return $manager;
            }
        }

        foreach (self::LOCKFILES as $lockfile => $manager) {
            if (is_file(join_paths($path, $lockfile))) {
                return self::from($manager);
            }
        }

        return self::Npm;
    }

    /**
     * Get the command that installs the given packages as development dependencies.
     *
     * @param  array<int, string>  $packages
     */
    public function installDevDependencies(array $packages): string
    {
        $packages = implode(' ', array_map(self::escapeArgument(...), $packages));

        return match ($this) {
            self::Npm => "npm install --no-progress --save-dev {$packages}",
            self::Pnpm => "pnpm add --save-dev {$packages}",
            self::Yarn => "yarn add --dev {$packages}",
            self::Bun => "bun add --dev {$packages}",
        };
    }

    /**
     * Get the command that runs the given `package.json` script.
     */
    public function runScript(string $script): string
    {
        return \sprintf('%s run %s', $this->value, self::escapeArgument($script));
    }

    /**
     * Escape a command line argument, leaving plain package names and version constraints unquoted.
     */
    private static function escapeArgument(string $argument): string
    {
        return preg_match('/^[A-Za-z0-9@\/._:~=+-]+$/', $argument) === 1
            ? $argument
            : escapeshellarg($argument);
    }
}
