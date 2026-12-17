<?php

namespace Orchestra\Sidekick\Tests\Unit\Console;

use Orchestra\Sidekick\Console\PackageManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Orchestra\Sidekick\Filesystem\join_paths;

class PackageManagerTest extends TestCase
{
    protected string $workingPath;

    /** {@inheritDoc} */
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->workingPath = join_paths(sys_get_temp_dir(), 'sidekick-package-manager-'.bin2hex(random_bytes(6)));

        mkdir($this->workingPath);
    }

    /** {@inheritDoc} */
    #[\Override]
    protected function tearDown(): void
    {
        foreach (glob(join_paths($this->workingPath, '*')) ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->workingPath);

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $files
     */
    #[DataProvider('detectionDataProvider')]
    public function test_it_can_detect_the_package_manager(array $files, PackageManager $expected): void
    {
        foreach ($files as $file => $content) {
            file_put_contents(join_paths($this->workingPath, $file), $content);
        }

        $this->assertSame($expected, PackageManager::detect($this->workingPath));
    }

    public static function detectionDataProvider(): iterable
    {
        yield 'nothing' => [[], PackageManager::Npm];
        yield 'package-lock.json' => [['package-lock.json' => '{}'], PackageManager::Npm];
        yield 'pnpm-lock.yaml' => [['pnpm-lock.yaml' => ''], PackageManager::Pnpm];
        yield 'yarn.lock' => [['yarn.lock' => ''], PackageManager::Yarn];
        yield 'bun.lock' => [['bun.lock' => ''], PackageManager::Bun];
        yield 'bun.lockb' => [['bun.lockb' => ''], PackageManager::Bun];
        yield 'lockfile precedence' => [['package-lock.json' => '{}', 'pnpm-lock.yaml' => ''], PackageManager::Pnpm];
        yield 'packageManager field' => [['package.json' => '{"packageManager":"pnpm@10.12.1"}'], PackageManager::Pnpm];
        yield 'packageManager field without version' => [['package.json' => '{"packageManager":"Yarn"}'], PackageManager::Yarn];
        yield 'packageManager field over lockfile' => [
            ['package.json' => '{"packageManager":"yarn@4.9.2"}', 'package-lock.json' => '{}'],
            PackageManager::Yarn,
        ];
        yield 'unknown packageManager field' => [['package.json' => '{"packageManager":"deno@2.0.0"}', 'bun.lock' => ''], PackageManager::Bun];
        yield 'invalid package.json' => [['package.json' => 'not json', 'yarn.lock' => ''], PackageManager::Yarn];
        yield 'scalar package.json' => [['package.json' => '"pnpm"'], PackageManager::Npm];
    }

    public function test_it_can_build_the_install_dev_dependencies_command(): void
    {
        $this->assertSame('npm install --no-progress --save-dev vue axios@~1.7', PackageManager::Npm->installDevDependencies(['vue', 'axios@~1.7']));
        $this->assertSame('pnpm add --save-dev vue @vitejs/plugin-vue@6.0.1', PackageManager::Pnpm->installDevDependencies(['vue', '@vitejs/plugin-vue@6.0.1']));
        $this->assertSame('yarn add --dev vue axios', PackageManager::Yarn->installDevDependencies(['vue', 'axios']));
        $this->assertSame('bun add --dev vue axios', PackageManager::Bun->installDevDependencies(['vue', 'axios']));
    }

    public function test_it_escapes_package_arguments(): void
    {
        $this->assertSame(
            'npm install --no-progress --save-dev vue '.escapeshellarg('axios; rm -rf /'),
            PackageManager::Npm->installDevDependencies(['vue', 'axios; rm -rf /'])
        );
    }

    public function test_it_can_build_the_run_script_command(): void
    {
        $this->assertSame('npm run build', PackageManager::Npm->runScript('build'));
        $this->assertSame('pnpm run build', PackageManager::Pnpm->runScript('build'));
        $this->assertSame('yarn run dev:watch', PackageManager::Yarn->runScript('dev:watch'));
        $this->assertSame('bun run '.escapeshellarg('build && whoami'), PackageManager::Bun->runScript('build && whoami'));
    }
}
