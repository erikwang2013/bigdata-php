<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Tests;

use Erikwang2013\BigData\BigData;
use Erikwang2013\BigData\Driver\Trino\TrinoClient;
use Erikwang2013\BigData\Exception\DriverUnavailableException;
use PHPUnit\Framework\TestCase;

final class BigDataTest extends TestCase
{
    public function test_drivers_lists_all_platforms(): void
    {
        $drivers = BigData::drivers();

        foreach ([
            'trino', 'hadoop-webhdfs', 'hadoop-yarn', 'spark', 'flink-sql', 'flink-jobs',
            'kylin', 'druid', 'iceberg', 'delta-lake', 'dolphinscheduler', 'airflow',
            'azkaban', 'oozie', 'hbase', 'doris', 'starrocks', 'hive', 'hudi', 'paimon',
            'cassandra',
        ] as $name) {
            self::assertContains($name, $drivers);
        }
    }

    public function test_unknown_driver_throws(): void
    {
        $this->expectException(DriverUnavailableException::class);
        BigData::driver('nope');
    }

    public function test_trino_driver_is_created(): void
    {
        $client = BigData::driver('trino', ['host' => 'trino.local']);

        self::assertInstanceOf(TrinoClient::class, $client);
    }

    public function test_hudi_requires_base_path(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BigData::driver('hudi');
    }

    public function test_hudi_and_paimon_reject_empty_base_path(): void
    {
        foreach (['hudi', 'paimon'] as $driver) {
            try {
                BigData::driver($driver, ['base_path' => '']);
                self::fail('Expected InvalidArgumentException for an empty base_path.');
            } catch (\InvalidArgumentException $e) {
                self::assertStringContainsString('base path', $e->getMessage());
            }
        }
    }

    public function test_available_is_a_subset_of_drivers(): void
    {
        $available = BigData::available();

        self::assertSame([], array_diff($available, BigData::drivers()));
        self::assertContains('trino', $available);
    }

    public function test_factories_create_each_http_or_sql_driver(): void
    {
        $configs = [
            'trino' => ['host' => 'trino.local'],
            'hadoop-webhdfs' => ['host' => 'hdfs.local'],
            'hadoop-yarn' => ['host' => 'yarn.local'],
            'spark' => ['host' => 'livy.local'],
            'flink-sql' => ['baseUrl' => 'http://flink.local:8083'],
            'flink-jobs' => ['baseUrl' => 'http://flink.local:8081'],
            'kylin' => ['host' => 'kylin.local', 'username' => 'u', 'password' => 'p'],
            'druid' => ['host' => 'druid.local'],
            'iceberg' => ['base_url' => 'http://iceberg.local'],
            'delta-lake' => ['endpoint' => 'http://delta.local', 'token' => 't'],
            'dolphinscheduler' => ['baseUrl' => 'http://ds.local/dolphinscheduler', 'username' => 'u', 'password' => 'p'],
            'airflow' => ['baseUrl' => 'http://airflow.local'],
            'azkaban' => ['base_url' => 'http://azkaban.local', 'username' => 'u', 'password' => 'p'],
            'oozie' => ['baseUrl' => 'http://oozie.local/oozie'],
            'hbase' => ['baseUrl' => 'http://hbase.local'],
            'doris' => ['host' => 'doris.local', 'database' => 'db'],
            'starrocks' => ['host' => 'starrocks.local', 'database' => 'db'],
            'hive' => ['host' => 'hive.local'],
        ];

        foreach ($configs as $name => $config) {
            if (in_array($name, ['doris', 'starrocks'], true) && !extension_loaded('pdo_mysql')) {
                continue;
            }
            if ($name === 'hive' && !class_exists(\Thrift\Protocol\TBinaryProtocol::class)) {
                continue;
            }

            self::assertIsObject(BigData::driver($name, $config), $name);
        }
    }

    public function test_doris_and_starrocks_are_not_gated_on_pdo_mysql(): void
    {
        $reason = new \ReflectionMethod(BigData::class, 'unavailableReason');
        if (PHP_VERSION_ID < 80100) {
            $reason->setAccessible(true);
        }

        self::assertNull($reason->invoke(null, 'doris'));
        self::assertNull($reason->invoke(null, 'starrocks'));
        self::assertContains('doris', BigData::available());
        self::assertContains('starrocks', BigData::available());
        self::assertInstanceOf(
            \Erikwang2013\BigData\Driver\Doris\DorisClient::class,
            BigData::driver('doris', ['host' => 'doris.local', 'database' => 'db']),
        );
        self::assertInstanceOf(
            \Erikwang2013\BigData\Driver\StarRocks\StarRocksClient::class,
            BigData::driver('starrocks', ['host' => 'starrocks.local', 'database' => 'db']),
        );
    }

    public function test_hudi_rejects_unknown_storage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        BigData::driver('hudi', ['base_path' => '/tmp/table', 'storage' => 'azure']);
    }

    public function test_storage_selector_is_case_insensitive(): void
    {
        $client = BigData::driver('paimon', [
            'base_path' => __DIR__ . '/Driver/Paimon/Fixtures/table',
            'storage' => ' LOCAL ',
        ]);

        self::assertInstanceOf(\Erikwang2013\BigData\Driver\Paimon\PaimonTable::class, $client);
    }

    public function test_cassandra_reports_missing_optional_dependency(): void
    {
        if (class_exists(\Cassandra\Connection::class)) {
            self::markTestSkipped('mroosz/php-cassandra is installed.');
        }

        $this->expectException(DriverUnavailableException::class);
        BigData::driver('cassandra', ['contact_points' => ['127.0.0.1:9042']]);
    }

    public function test_composer_declares_framework_auto_discovery(): void
    {
        $composer = json_decode(
            (string) file_get_contents(dirname(__DIR__) . '/composer.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
        $extra = $composer['extra'];

        self::assertSame('yii2-extension', $composer['type']);
        self::assertSame(
            \Erikwang2013\BigData\Integration\Yii2\BigDataBootstrap::class,
            $extra['bootstrap'],
        );
        self::assertSame(
            [\Erikwang2013\BigData\Integration\Laravel\BigDataServiceProvider::class],
            $extra['laravel']['providers'],
        );
        self::assertSame(
            [\Erikwang2013\BigData\Integration\ThinkPHP\BigDataService::class],
            $extra['think']['services'],
        );
        self::assertSame(
            \Erikwang2013\BigData\Integration\Hyperf\ConfigProvider::class,
            $extra['hyperf']['config'],
        );
        self::assertSame('params.php', $extra['config-plugin']['params']);
        self::assertSame('di.php', $extra['config-plugin']['di']);
        self::assertSame('config', $extra['config-plugin-options']['source-directory']);
        self::assertFileExists(dirname(__DIR__) . '/config/params.php');
        self::assertFileExists(dirname(__DIR__) . '/config/di.php');
    }

    public function test_webman_installer_writes_and_removes_plugin_bootstrap(): void
    {
        if (defined('BASE_PATH') || function_exists('base_path')) {
            self::markTestSkipped('A Webman application root is already defined.');
        }

        $root = sys_get_temp_dir() . '/bigdata-webman-' . bin2hex(random_bytes(4));
        mkdir($root . '/config', 0777, true);
        if (!defined('BASE_PATH')) {
            define('BASE_PATH', $root);
        }

        try {
            \Erikwang2013\BigData\Install::install();
            $directory = $root . '/config/plugin/erikwang2013/bigdata-php';
            $file = $directory . '/bootstrap.php';
            self::assertFileExists($file);
            self::assertContains(
                \Erikwang2013\BigData\Integration\Webman\Bootstrap::class,
                require $file,
            );
            self::assertFileExists($directory . '/app.php');
            self::assertTrue((require $directory . '/app.php')['enable']);

            \Erikwang2013\BigData\Install::uninstall();
            self::assertFileDoesNotExist($file);
            self::assertFileDoesNotExist($directory . '/app.php');
        } finally {
            @rmdir($root . '/config/plugin/erikwang2013/bigdata-php');
            @rmdir($root . '/config/plugin/erikwang2013');
            @rmdir($root . '/config/plugin');
            @rmdir($root . '/config');
            @rmdir($root);
        }
    }
}
