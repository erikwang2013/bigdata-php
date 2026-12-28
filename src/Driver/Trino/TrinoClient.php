<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Driver\Trino;

use Erikwang2013\BigData\Exception\RequestException;
use Erikwang2013\BigData\Support\Http;
use Erikwang2013\BigData\Support\ResultSet;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class TrinoClient
{
    private ClientInterface $http;

    private LoggerInterface $logger;

    public function __construct(
        private TrinoConfig $config,
        ?ClientInterface $http = null,
        ?LoggerInterface $logger = null,
    ) {
        $this->http = $http ?? new Client();
        $this->logger = $logger ?? new NullLogger();
    }

    public function query(string $sql): ResultSet
    {
        $uri = $this->config->baseUri() . '/v1/statement';

        try {
            $this->logger->debug('Trino request', ['method' => 'POST', 'uri' => $uri]);
            $payload = Http::json('POST', $uri, $this->options([
                'body' => $sql,
                'headers' => ['Content-Type' => 'text/plain'],
            ]));

            $columns = [];
            $rows = [];
            $raw = [];
            $seen = [];

            while (true) {
                if (isset($payload['error']['message'])) {
                    throw new RequestException((string) $payload['error']['message']);
                }

                if (!empty($payload['columns'])) {
                    $columns = $payload['columns'];
                }
                foreach ($payload['data'] ?? [] as $row) {
                    $rows[] = $row;
                }
                $raw[] = $payload;

                $nextUri = $payload['nextUri'] ?? null;
                if ($nextUri === null) {
                    break;
                }
                if (!is_string($nextUri)) {
                    throw new RequestException('Trino response returned an invalid nextUri.');
                }

                $nextUri = $this->validateUri($nextUri);
                if (isset($seen[$nextUri])) {
                    throw new RequestException('Trino response repeated nextUri: ' . $nextUri);
                }
                $seen[$nextUri] = true;

                $this->logger->debug('Trino request', ['method' => 'GET', 'uri' => $nextUri]);
                $payload = Http::json('GET', $nextUri, $this->options());
            }

            return new ResultSet($columns, $rows, $raw);
        } catch (RequestException $e) {
            $this->logger->error('Trino query failed: ' . $e->getMessage(), ['exception' => $e]);
            throw $e;
        }
    }

    public function cancel(string $nextUri): void
    {
        Http::request('DELETE', $this->validateUri($nextUri), $this->options());
    }

    public function catalogs(): array
    {
        return $this->firstColumn('SHOW CATALOGS');
    }

    public function schemas(string $catalog): array
    {
        return $this->firstColumn('SHOW SCHEMAS FROM ' . $this->quoteIdentifier($catalog));
    }

    public function tables(string $catalog, string $schema): array
    {
        return $this->firstColumn(sprintf(
            'SHOW TABLES FROM %s.%s',
            $this->quoteIdentifier($catalog),
            $this->quoteIdentifier($schema),
        ));
    }

    public function columns(string $catalog, string $schema, string $table): array
    {
        return $this->firstColumn(sprintf(
            'SHOW COLUMNS FROM %s.%s.%s',
            $this->quoteIdentifier($catalog),
            $this->quoteIdentifier($schema),
            $this->quoteIdentifier($table),
        ));
    }

    private function firstColumn(string $sql): array
    {
        $values = [];
        foreach ($this->query($sql)->rows() as $row) {
            $values[] = $row[0] ?? null;
        }

        return $values;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '"' . str_replace('"', '""', $identifier) . '"';
    }

    /**
     * Only follow URLs on the configured coordinator origin so auth headers
     * cannot be forwarded to another host by a forged response.
     */
    private function validateUri(string $uri): string
    {
        $base = parse_url($this->config->baseUri());
        $target = parse_url($uri);

        if (!is_array($base) || !is_array($target)
            || !isset($base['scheme'], $base['host'], $target['scheme'], $target['host'])
        ) {
            throw new RequestException('Trino URI must be an http(s) URL on the configured origin.');
        }

        $scheme = strtolower($target['scheme']);
        $baseScheme = strtolower($base['scheme']);
        $port = $this->effectivePort($scheme, $target['port'] ?? null);
        $basePort = $this->effectivePort($baseScheme, $base['port'] ?? null);

        if (!in_array($scheme, ['http', 'https'], true)
            || $scheme !== $baseScheme
            || strtolower($target['host']) !== strtolower($base['host'])
            || $port !== $basePort
        ) {
            throw new RequestException('Trino URI must match the configured origin (scheme, host and port).');
        }

        return $uri;
    }

    private function effectivePort(string $scheme, ?int $port): ?int
    {
        if ($port !== null) {
            return $port;
        }

        return match ($scheme) {
            'http' => 80,
            'https' => 443,
            default => null,
        };
    }

    private function options(array $extra = []): array
    {
        $options = array_merge([
            'client' => $this->http,
            'timeout' => $this->config->timeout,
            'verify' => $this->config->verifySsl,
        ], $extra);

        $options['headers'] = array_merge($this->headers(), $extra['headers'] ?? []);

        return $options;
    }

    private function headers(): array
    {
        $headers = ['X-Trino-User' => $this->config->user];

        if ($this->config->catalog !== null && $this->config->catalog !== '') {
            $headers['X-Trino-Catalog'] = $this->config->catalog;
        }
        if ($this->config->schema !== null && $this->config->schema !== '') {
            $headers['X-Trino-Schema'] = $this->config->schema;
        }

        if ($this->config->token !== null && $this->config->token !== '') {
            $headers['Authorization'] = 'Bearer ' . $this->config->token;
        } elseif ($this->config->username !== null && $this->config->username !== '') {
            $headers['Authorization'] = 'Basic ' . base64_encode(
                $this->config->username . ':' . ($this->config->password ?? ''),
            );
        }

        return $headers;
    }
}
