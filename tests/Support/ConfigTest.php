<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Tests\Support;

use Erikwang2013\BigData\Support\Config;
use PHPUnit\Framework\TestCase;

final class ConfigTest extends TestCase
{
    public function test_bool_skips_null_and_empty_string(): void
    {
        self::assertTrue(Config::bool(['verify_ssl' => null], ['verify_ssl'], true));
        self::assertFalse(Config::bool(['verify_ssl' => null], ['verify_ssl'], false));
        self::assertTrue(Config::bool(['verify_ssl' => ''], ['verify_ssl'], true));
        self::assertFalse(Config::bool(['verify_ssl' => ''], ['verify_ssl'], false));
    }

    public function test_bool_falls_back_to_next_alias_when_first_is_null(): void
    {
        self::assertFalse(Config::bool(
            ['verify_ssl' => null, 'verifySsl' => false],
            ['verify_ssl', 'verifySsl'],
            true,
        ));
    }

    public function test_bool_parses_string_values(): void
    {
        foreach (['0', 'false', 'no', 'off', ' FALSE '] as $value) {
            self::assertFalse(Config::bool(['flag' => $value], ['flag'], true), $value);
        }
        foreach (['1', 'true', 'yes', 'on'] as $value) {
            self::assertTrue(Config::bool(['flag' => $value], ['flag'], false), $value);
        }
    }
}
