<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Tests;

use PHPUnit\Framework\TestCase;

final class HyperfConfigProviderTest extends TestCase
{
    private function runPhp(string $code): string
    {
        $output = [];
        $exitCode = 0;
        exec(
            escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg(
                'require ' . var_export(dirname(__DIR__) . '/vendor/autoload.php', true) . ';' . $code
            ),
            $output,
            $exitCode,
        );
        self::assertSame(0, $exitCode, implode("\n", $output));

        return implode("\n", $output);
    }

    public function test_provider_does_not_fail_when_base_path_is_undefined(): void
    {
        $output = $this->runPhp(
            'echo json_encode(array_keys((new \Erikwang2013\BigData\Integration\Hyperf\ConfigProvider())()));'
        );

        self::assertSame(['dependencies'], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }

    public function test_provider_publishes_config_when_base_path_is_defined(): void
    {
        $root = sys_get_temp_dir() . '/bigdata-hyperf-' . bin2hex(random_bytes(4));
        mkdir($root . '/config', 0777, true);

        try {
            $output = $this->runPhp(
                'define("BASE_PATH", ' . var_export($root, true) . ');'
                . '$provided = (new \Erikwang2013\BigData\Integration\Hyperf\ConfigProvider())();'
                . 'echo json_encode($provided["publish"][0]["destination"] ?? null);'
            );

            self::assertSame(
                $root . '/config/autoload/bigdata.php',
                json_decode($output, true, flags: JSON_THROW_ON_ERROR),
            );
            self::assertFileExists($root . '/config/autoload/bigdata.php');
        } finally {
            foreach (glob($root . '/config/autoload/*') ?: [] as $file) {
                unlink($file);
            }
            @rmdir($root . '/config/autoload');
            @rmdir($root . '/config');
            @rmdir($root);
        }
    }
}
