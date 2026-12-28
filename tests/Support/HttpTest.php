<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Tests\Support;

use Erikwang2013\BigData\Exception\RequestException;
use Erikwang2013\BigData\Support\Http;
use PHPUnit\Framework\TestCase;

final class HttpTest extends TestCase
{
    public function test_resolve_redirect_uri_resolves_relative_location(): void
    {
        self::assertSame(
            'http://namenode.local:9870/webhdfs/v1/data/file.txt?op=OPEN',
            Http::resolveRedirectUri(
                'http://namenode.local:9870/webhdfs/v1/data/file.txt?op=OPEN&user.name=php',
                '/webhdfs/v1/data/file.txt?op=OPEN',
            ),
        );
    }

    public function test_resolve_redirect_uri_rejects_non_http_location(): void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('http');

        Http::resolveRedirectUri(
            'http://namenode.local:9870/webhdfs/v1/data/file.txt?op=OPEN',
            'file:///etc/passwd',
        );
    }

    public function test_resolve_redirect_uri_rejects_malformed_location(): void
    {
        $this->expectException(RequestException::class);
        $this->expectExceptionMessage('Invalid redirect Location');

        Http::resolveRedirectUri('http://namenode.local:9870/webhdfs/v1/a', 'http://[::1');
    }
}
