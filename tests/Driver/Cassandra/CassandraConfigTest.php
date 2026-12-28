<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Tests\Driver\Cassandra;

use Erikwang2013\BigData\Driver\Cassandra\CassandraConfig;
use PHPUnit\Framework\TestCase;

final class CassandraConfigTest extends TestCase
{
    public function test_requires_contact_points(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        CassandraConfig::fromArray([]);
    }

    public function test_defaults(): void
    {
        $config = CassandraConfig::fromArray(['contact_points' => ['127.0.0.1:9042']]);

        self::assertSame(['127.0.0.1:9042'], $config->contactPoints);
        self::assertSame('', $config->keyspace);
        self::assertSame(4, $config->protocolVersion);
        self::assertSame(5.0, $config->connectTimeout);
        self::assertSame(10.0, $config->timeout);
        self::assertFalse($config->tls);
        self::assertTrue($config->verifySsl);
        self::assertSame('random', $config->nodeSelection);
    }

    public function test_accepts_round_robin_node_selection(): void
    {
        $config = CassandraConfig::fromArray([
            'contact_points' => ['127.0.0.1:9042'],
            'node_selection' => 'round_robin',
        ]);

        self::assertSame('round_robin', $config->nodeSelection);
    }

    public function test_rejects_unknown_node_selection(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('node_selection');

        CassandraConfig::fromArray([
            'contact_points' => ['127.0.0.1:9042'],
            'node_selection' => 'token_aware',
        ]);
    }

    public function test_rejects_unsupported_protocol_version(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('protocol_version');

        CassandraConfig::fromArray([
            'contact_points' => ['127.0.0.1:9042'],
            'protocol_version' => 2,
        ]);
    }

    public function test_rejects_unbracketed_ipv6_contact_point(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('IPv6');

        CassandraConfig::fromArray(['contact_points' => ['2001:db8::1']]);
    }

    public function test_accepts_bracketed_ipv6_contact_point(): void
    {
        $config = CassandraConfig::fromArray(['contact_points' => ['[2001:db8::1]:9042']]);

        self::assertSame(['[2001:db8::1]:9042'], $config->contactPoints);
    }

    public function test_empty_string_values_fall_back_to_defaults(): void
    {
        $config = CassandraConfig::fromArray([
            'contact_points' => ['127.0.0.1:9042'],
            'keyspace' => '',
            'username' => '',
            'password' => '',
            'protocol_version' => '',
            'connect_timeout' => '',
            'timeout' => '',
            'node_selection' => '',
        ]);

        self::assertSame('', $config->keyspace);
        self::assertSame('', $config->username);
        self::assertSame('', $config->password);
        self::assertSame(4, $config->protocolVersion);
        self::assertSame(5.0, $config->connectTimeout);
        self::assertSame(10.0, $config->timeout);
        self::assertSame('random', $config->nodeSelection);
    }

    public function test_tls_and_verify_ssl_accept_string_booleans_and_aliases(): void
    {
        $config = CassandraConfig::fromArray([
            'contact_points' => ['127.0.0.1:9042'],
            'tls' => 'false',
            'verify_ssl' => 'false',
        ]);
        self::assertFalse($config->tls);
        self::assertFalse($config->verifySsl);

        self::assertFalse(CassandraConfig::fromArray([
            'contact_points' => ['127.0.0.1:9042'],
            'verifySsl' => 'off',
        ])->verifySsl);
        self::assertTrue(CassandraConfig::fromArray([
            'contact_points' => ['127.0.0.1:9042'],
            'verify_ssl' => null,
        ])->verifySsl);
    }
}
