<?php

declare(strict_types=1);

namespace ZiraPHP\ServiceProvider\Tests\Config;

use PHPUnit\Framework\TestCase;
use ZiraPHP\ServiceProvider\Config\ConfigLoader;
use ZiraPHP\ServiceProvider\Exception\ConfigException;
use ZiraPHP\ServiceProvider\Tests\TemporaryDirectory;

final class ConfigLoaderTest extends TestCase
{
    use TemporaryDirectory;

    private string $config;

    protected function setUp(): void
    {
        $this->config = $this->makeDirectory() . DIRECTORY_SEPARATOR . 'config';
        $this->putConfig('config/app.php', ['name' => 'Zira', 'debug' => false, 'providers' => ['A', 'B']]);
        $this->putConfig('config/database.php', [
            'default' => 'pgsql',
            'connections' => ['pgsql' => ['host' => 'db', 'port' => 5432]],
        ]);
        $this->putFile('config/README.md', 'not configuration');
        $this->putConfig('config/testing/database.php', ['connections' => ['pgsql' => ['host' => 'localhost']]]);
        $this->putConfig('config/testing/app.php', ['debug' => true, 'providers' => ['C']]);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory();
    }

    public function testLoadsEachPhpFileUnderItsName(): void
    {
        $config = (new ConfigLoader($this->config))->load();

        self::assertSame(['app', 'database'], array_keys($config));
        self::assertSame(['name' => 'Zira', 'debug' => false, 'providers' => ['A', 'B']], $config['app']);
    }

    public function testEnvironmentFilesMergeMapsAndReplaceLists(): void
    {
        $config = (new ConfigLoader($this->config))->load('testing');

        self::assertSame(['name' => 'Zira', 'debug' => true, 'providers' => ['C']], $config['app']);
        self::assertSame(
            ['default' => 'pgsql', 'connections' => ['pgsql' => ['host' => 'localhost', 'port' => 5432]]],
            $config['database'],
        );
    }

    public function testMissingEnvironmentFolderAndEmptyNameChangeNothing(): void
    {
        $loader = new ConfigLoader($this->config);

        self::assertSame($loader->load(), $loader->load('production'));
        self::assertSame($loader->load(), $loader->load(''));
    }

    public function testRejectsEnvironmentNamesThatCouldLeaveTheDirectory(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('Invalid environment name "../secrets"');

        (new ConfigLoader($this->config))->load('../secrets');
    }

    public function testRejectsAMissingDirectory(): void
    {
        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('does not exist');

        (new ConfigLoader($this->config . DIRECTORY_SEPARATOR . 'nope'))->load();
    }

    public function testRejectsFilesThatDoNotReturnAnArray(): void
    {
        $this->putFile('config/broken.php', '<?php return "oops";');

        $this->expectException(ConfigException::class);
        $this->expectExceptionMessage('must return an array; it returned string');

        (new ConfigLoader($this->config))->load();
    }

    public function testMergeReplacesWhenEitherSideIsAListOrScalar(): void
    {
        self::assertSame(
            ['a' => ['x' => 1, 'y' => 2], 'b' => [3], 'c' => 'scalar', 'd' => ['k' => 'v']],
            ConfigLoader::merge(
                ['a' => ['x' => 1], 'b' => [1, 2], 'c' => ['k' => 'v'], 'd' => 'scalar'],
                ['a' => ['y' => 2], 'b' => [3], 'c' => 'scalar', 'd' => ['k' => 'v']],
            ),
        );
    }
}
