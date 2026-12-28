<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Driver\Hive;

use Erikwang2013\BigData\Support\Config;

final class HiveConfig
{
    public function __construct(
        public string $host,
        public int $port = 10000,
        public string $username = 'php',
        public ?string $password = null,
        public string $auth = 'NONE',
        public string $transport = 'binary',
        public string $httpPath = '/cliservice',
        public string $database = 'default',
        public bool $verifySsl = true,
        public float $timeout = 30.0,
        public string $scheme = 'http',
        public bool $tls = false,
    ) {
    }

    public static function fromArray(array $config): self
    {
        $host = $config['host'] ?? null;
        if (!is_string($host) || $host === '') {
            throw new \InvalidArgumentException('Hive config requires a non-empty "host".');
        }

        $auth = strtoupper(Config::string($config, ['auth'], 'NONE') ?? 'NONE');
        if (!in_array($auth, ['NONE', 'NOSASL', 'PLAIN', 'LDAP'], true)) {
            throw new \InvalidArgumentException('Hive config "auth" must be NONE, NOSASL, PLAIN or LDAP.');
        }

        $transport = strtolower(Config::string($config, ['transport'], 'binary') ?? 'binary');
        if (!in_array($transport, ['binary', 'http'], true)) {
            throw new \InvalidArgumentException('Hive config "transport" must be binary or http.');
        }

        $scheme = strtolower(Config::string($config, ['scheme', 'http_scheme'], 'http') ?? 'http');
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new \InvalidArgumentException('Hive config "scheme" must be http or https.');
        }

        return new self(
            host: $host,
            port: Config::int($config, ['port'], 10000),
            username: Config::string($config, ['username'], 'php') ?? 'php',
            password: Config::string($config, ['password']),
            auth: $auth,
            transport: $transport,
            httpPath: Config::string($config, ['httpPath', 'http_path'], '/cliservice') ?? '/cliservice',
            database: Config::string($config, ['database'], 'default') ?? 'default',
            verifySsl: Config::bool($config, ['verifySsl', 'verify_ssl'], true),
            timeout: Config::float($config, ['timeout'], 30.0),
            scheme: $scheme,
            tls: Config::bool($config, ['tls'], false),
        );
    }
}
