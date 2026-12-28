<?php
declare(strict_types=1);

namespace Erikwang2013\BigData\Driver\StarRocks;

use Erikwang2013\BigData\Support\Config;

final class StarRocksConfig
{
    public function __construct(
        public string $host,
        public string $database,
        public int $port = 9030,
        public int $httpPort = 8030,
        public string $scheme = 'http',
        public string $username = 'root',
        public string $password = '',
        public string $charset = 'utf8mb4',
        public bool $verifySsl = true,
        public float $timeout = 30.0,
    ) {
    }

    public static function fromArray(array $config): self
    {
        if (!isset($config['host']) || $config['host'] === '') {
            throw new \InvalidArgumentException('StarRocks config requires a non-empty "host".');
        }
        if (!isset($config['database']) || $config['database'] === '') {
            throw new \InvalidArgumentException('StarRocks config requires a non-empty "database".');
        }

        return new self(
            host: (string) $config['host'],
            database: (string) $config['database'],
            port: Config::int($config, ['port'], 9030),
            httpPort: Config::int($config, ['http_port'], 8030),
            scheme: Config::string($config, ['scheme'], 'http') ?? 'http',
            username: Config::string($config, ['username'], 'root') ?? 'root',
            password: Config::string($config, ['password'], '') ?? '',
            charset: Config::string($config, ['charset'], 'utf8mb4') ?? 'utf8mb4',
            verifySsl: Config::bool($config, ['verify_ssl', 'verifySsl'], true),
            timeout: Config::float($config, ['timeout'], 30.0),
        );
    }

    public function dsn(): string
    {
        return sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->host,
            $this->port,
            $this->database,
            $this->charset,
        );
    }
}
