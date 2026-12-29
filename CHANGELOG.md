# Changelog

All notable changes to `erikwang2013/bigdata-php` are documented here.
Versions follow `vMAJOR.MINOR.PATCH`.

## [2.2.5] - 2026-12-29

### Changed

- CI matrix adds PHP 8.6; framework smoke adds PHP 8.5 and 8.6; quality,
  integration and release workflows run on PHP 8.6. setup-php is bumped to
  2.41.0, which adds PHP 8.6 support.
- Verified on PHP 8.5.6 and PHP 8.6.1 with no runtime code changes: 345 unit
  tests / 1150 assertions and 14 integration tests / 16 assertions pass on
  PHP 8.5.6; the same suite passes on PHP 8.6.1 with no deprecations or
  warnings, and PHPStan reports no errors. A fresh ThinkPHP 8.1.4 app passes
  `php think service:discover`, boots, publishes `config/bigdata.php`, and
  resolves `bigdata` on both PHP versions.

### Docs

- README, ThinkPHP guides, Packagist notes and the static site document PHP
  8.5/8.6 support and the ThinkPHP auto-discovery check.

## [2.2.4] - 2026-12-29

### Fixed

- Iceberg REST catalog OAuth token requests reject responses whose
  `access_token` is missing or not a non-empty string, keep half the TTL for
  tokens with short lifetimes, and cache tokens for 300 seconds when
  `expires_in` is missing or non-positive instead of caching forever.
- Druid SQL queries reject non-object rows in the response array with
  `RequestException` instead of PHP array-offset warnings.
- HBase `scan()` no longer masks the original scan error when scanner cleanup
  also fails; the cleanup failure is logged as a warning and the scan exception
  is rethrown.
- Hudi, Paimon and Delta Lake table readers reject an empty or whitespace-only
  `base_path` with `InvalidArgumentException`.
- Configuration parsing for Doris, StarRocks, Delta Sharing, Hudi/Paimon/Delta
  Lake WebHDFS, Hudi/Paimon S3 storage, Hive and Cassandra normalizes empty
  strings to defaults and uses the shared `Config` helpers for ints, floats,
  strings and booleans, so `''` no longer yields zero ports/timeouts or empty
  schemes/regions.

### Docs

- Driver docs (Chinese and English) fix broken config tables for Hudi, Paimon
  and Delta Lake, document Hive `NONE` auth's dummy `anonymous` password and
  Iceberg OAuth token caching/validation rules, and note `base_path` and
  `DeltaLog::open()` validation.
- README/README_EN test counts updated.

### Tests

- Added 16 unit tests (59 assertions) covering the fixes above.
- 345 unit tests / 1150 assertions; 14 integration tests / 16 assertions (6
  skipped without external services).

## [2.2.3] - 2026-12-29

### Fixed

- CI Laravel 10 smoke workflow disables Composer advisory blocking so Laravel
  10 dependencies blocked by the advisory policy can be installed.

### Tests

- 329 unit tests / 1091 assertions; 14 integration tests / 16 assertions (6
  skipped without external services).

## [2.2.2] - 2026-12-29

### Security

- Trino `query()` rejects `nextUri` values and `cancel()` rejects URIs whose
  scheme, host or port differs from the configured origin, and repeated
  `nextUri` values raise `RequestException` instead of looping.
- WebHDFS redirects (Hadoop, Delta Lake, Hudi, Paimon) resolve relative
  `Location` headers and reject non-`http(s)` targets before sending.
- Doris and StarRocks Stream Load percent-encode the database and table path
  segments so names cannot inject path or query components.
- Boolean config parsing treats `null`/`''` as unset (an explicit `null`
  previously disabled TLS verification where `Config::bool()` was used), parses
  string booleans such as `"false"` correctly, and accepts `verifySsl` aliases
  in Doris, StarRocks, Delta Sharing, WebHDFS, Hive and Cassandra configs.
- The Hyperf `ConfigProvider` no longer references undefined `BASE_PATH` (which
  raised a fatal error) and only declares the publish path when it is defined.

### Fixed

- Iceberg REST catalog pagination rejects repeated page tokens instead of
  looping indefinitely.
- Hudi and Paimon S3 storage follows `IsTruncated` / `NextContinuationToken`
  across all pages and raises a driver exception on a missing or repeated
  continuation token.
- Hive `ThriftTransport::execute()` closes the previous operation before
  running a new statement.

### Tests

- 329 unit tests / 1091 assertions; 14 integration tests / 16 assertions (6
  skipped without external services).

## [2.2.1] - 2026-11-05

### Security

- HBase `scannerGet()` / `scannerDelete()` now reject absolute scanner URLs
  whose scheme, host or port differs from `baseUrl`, before any request is
  sent, so Basic auth cannot be forwarded to another origin.
- The site keeps the busuanzi page-view counter but forces its script URL to
  HTTPS; the sample nginx config now enables HSTS and a CSP that only allows
  the counter origin in addition to `'self'`. Config auto-publishing creates
  directories with `0755` instead of `0777`.

### Changed

- GitHub Actions are pinned to commit SHAs (`actions/checkout` v7.0.1,
  `shivammathur/setup-php` 2.40.0); demo and CI container images are pinned by
  digest. Airflow remains on 2.10.5, the last 2.x release; Airflow 3.x needs
  the v2 API and a different auth flow.
- Site theme, pet expressions and diagrams use open-source font stacks instead
  of commercial font names.

### Removed

- Unused generated Thrift server processor and constants, plus an unreferenced
  WebP expression sheet.

### Tests

- 298 unit tests / 998 assertions; the built-site Playwright audit passes.

## [2.2.0] - 2026-10-30

### Added

- Webman and Yii2 adapters now register automatically:
  - Webman's `post-package-install` hook runs `src/Install.php`, which writes
    `config/plugin/erikwang2013/bigdata-php/app.php` and `bootstrap.php`.
  - Yii2's `yiisoft/yii2-composer` reads `type=yii2-extension` and
    `extra.bootstrap`, then registers `BigDataBootstrap` and the `bigdata`
    component on application start-up.
- The project site generates standalone `docs.html` / `en-docs.html` pages from
  README sections 3-15, plus `drivers.html` / `en-drivers.html` and one page per
  driver, with sticky TOCs, in-page search and local driver-matrix links.

### Changed

- The package type is `yii2-extension` and `extra.bootstrap` is declared so
  Yii2 can auto-register the component. Composer's default installer still
  installs the package as a library in non-Yii2 projects.
- Framework installation docs now follow each framework's Composer registration
  rule; Webman's supported floor is 1.4+.
- The project site uses a refined light theme with brand blue, teal and violet
  tints, glass panels, rounded cards and a richer hero. The shared site builder
  is unchanged; `docs/site/theme.css` is injected at build time. The site
  version list is trimmed to the six most recent releases.
- The homepage keeps a compact install CTA and links to the docs/driver pages
  instead of embedding every example in tabs.
- Architecture and functional-design diagrams, gallery assets and social
  previews were refreshed.

### Tests

- 296 unit tests / 994 assertions; 14 integration tests / 16 assertions (6
  external-service skips).
- A unit test locks the auto-discovery entries for Laravel, ThinkPHP, Hyperf,
  Yii2 and Yii3, and the Webman plugin installer.
- `scripts/site-check.py` audits the docs, driver index and sample driver pages
  at both viewports, including TOC scrolling and search.

## [2.1.2] - 2026-10-30

### Changed

- Duoduo and its 12 expression SVGs now animate per mood (blink, tentacle sway,
  hops, trembling, tears, knocking and more) and honor `prefers-reduced-motion`;
  the expression sheet was regenerated from the updated SVGs.

### CI

- Bump `actions/checkout` from v4 to v7 in all GitHub Actions workflows.

## [2.1.1] - 2026-10-30

### Fixed

- Config auto-publishing writes a temporary file and renames it into place, so
  concurrent Webman/Hyperf workers can never read a half-written config.

## [2.1.0] - 2026-10-30

### Added

- Hive `auth => 'NONE'` now performs the SASL PLAIN handshake HiveServer2
  expects by default; `auth => 'NOSASL'` keeps the raw Thrift transport.
- Framework adapters publish their config template on first boot, following
  each framework's path convention: `config/bigdata.php` for Laravel, ThinkPHP,
  Webman and Yii2, and `config/autoload/bigdata.php` for Hyperf. Existing files
  are never overwritten. Yii3 keeps using yiisoft/config's automatic merge and
  copies nothing.

### Fixed

- Framework smoke CI now installs `illuminate/container` and
  `vlucas/phpdotenv`; the Laravel provider resolves `Illuminate\Container\Container`
  and `Env` directly.
- Dependabot no longer attempts Composer updates. The package supports PHP 8.0
  while dev tooling needs PHP 8.1+, so Dependabot's 8.0 platform resolution
  cannot satisfy `require-dev`. GitHub Actions updates remain automated.

### Tests

- 294 unit tests / 978 assertions; 14 integration tests / 16 assertions (6
  external-service skips).

## [2.0.0] - 2026-10-30

### Breaking

- HTTP-based drivers (Trino, Hadoop, Spark, Flink, Kylin, Druid, Iceberg,
  DolphinScheduler, Airflow, Azkaban, Oozie, HBase, and the Hudi / Paimon /
  Delta Lake HTTP paths) now throw the shared
  `Erikwang2013\BigData\Exception\ConnectionException` and `RequestException`.
  Their per-driver `Exception/*` and `Support/Http` classes were removed. Catch
  `BigDataException` or the shared classes instead.
- Driver-specific exceptions remain for Hive, Cassandra, Doris and StarRocks
  (their own hierarchy) and for Hudi/Paimon/Delta Lake metadata
  (`HudiException`, `PaimonException`, `DeltaLakeException`).

### Added

- Shared support layer: `Support\Http` (Guzzle wrapper with consistent 2xx
  handling), `Support\ResultSet`, `Support\Config`, and the
  `BigDataException` / `ConnectionException` / `RequestException` hierarchy.
- Hudi and Paimon S3-compatible storage (`storage => 's3'`) through the optional
  `aws/aws-sdk-php`, plus `StorageFactory` for local / WebHDFS / S3 selection.
- Read-only `DeltaLog` for Delta Lake `_delta_log` on local disk and WebHDFS
  (versions, protocol, metadata, active files, commit info).
- Hive binary TLS (`tls => true` via `TSSLSocket`), `scheme` / `verifySsl`
  options, `HiveClient::withTransport()`, and `CloseOperation` cleanup after an
  exhausted fetch.
- Cassandra `node_selection` (`random` / `round_robin`), explicit
  `pageSize` / `pagingState` arguments, and prepared-statement paging support.
- PHPStan level 5 and PHPUnit coverage workflows; framework boot smoke matrix
  (Laravel, ThinkPHP, Webman, Hyperf, Yii2, Yii3); HiveServer2 integration job;
  Dependabot updates.
- English driver and framework docs; committed site source, build script and
  Playwright audit.

### Changed

- Doris and StarRocks are no longer gated on `ext-pdo_mysql`: `streamLoad()`
  works without it, while `query()` / `execute()` raise a clear driver exception.
- Azkaban accepts `baseUrl` as an alias of `base_url`.
- Hadoop/HBase/Iceberg/Hudi/Paimon/Delta Lake use the shared HTTP helper while
  preserving manual WebHDFS redirects without forwarding credentials.
- PHP 8.0 full unit lane; test suite runs on PHPUnit 9.6 and 10.5.

### Fixed

- Hive Thrift timeouts are sent as milliseconds; empty Flink properties encode
  as a JSON object; HTTP status handling is consistent across drivers; Doris /
  StarRocks PDO failures map to the driver exception hierarchy.

### Tests

- 289 unit tests / 969 assertions; 14 integration tests / 16 assertions (6
  external-service skips).

## [1.2.4] - 2026-10-30

### Changed

- `site/` is now a local build artifact. It is excluded from the repository,
  future tags and GitHub release source archives. Existing v1.2.0-v1.2.3 tags
  still contain it.
- No runtime code changed.

## [1.2.3] - 2026-10-30

### Added

- Project pet **Duoduo** (`docs/pet.svg`), a teal data-octopus with eight
  colored tentacles for SQL/OLAP, Hadoop, lakehouse, scheduling and NoSQL, a
  19-platform badge, and 12 expression SVGs in `docs/pet-expressions/`.
- README section linking the pet and expression gallery.
- Site rebuilt with the new pet, expressions and v1.2.3 version log entry.

No runtime code changed.

## [1.2.2] - 2026-10-30

### Changed

- Packagist is live. Installation docs now use
  `composer require erikwang2013/bigdata-php:^1.2`; the VCS fallback is no longer
  needed.
- Site version log includes v1.2.2.

## [1.2.1] - 2026-10-30

### Fixed

- CI: the PHP 8.0 full unit lane now disables Composer's generated
  platform-check, which included resolved dev packages that need PHP 8.1+.
  No runtime code changed; v1.2.0 remains the feature release.

## [1.2.0] - 2026-10-30

### Added

- Bilingual static project site under `site/`: responsive layout, project intro,
  feature iterations, version log, install/usage docs, per-driver docs links,
  image gallery with zoomable lightbox, pet expressions, textless pet back-to-top,
  client-side search, WeChat/Alipay donation QR modals, busuanzi counter, Three.js
  hero, 404 page, SEO metadata/sitemap/robots and social previews.
- Chinese/English SVG architecture, functional design, request lifecycle and
  lifecycle diagrams, with separate image sets per language.
- Cassandra paging (`pageSize`, `pagingState`) and prepared-statement column
  metadata; integration test covers CREATE/INSERT/UPDATE/DELETE/DROP.
- Hudi 1.0 timeline naming (`{begin}_{completion}.{action}`).
- `base_url` aliases for Airflow, Flink, DolphinScheduler and Oozie configs.
- GitHub Actions integration workflow (Trino and Cassandra service containers plus
  the Docker demo stack) and a PHP 8.0 full unit-test lane.
- Hive TCLIService generated classes moved into
  `Erikwang2013\BigData\Driver\Hive\Thrift`, removing the global class namespace
  collision.

### Tests

- 230 unit tests / 799 assertions; 12 integration tests / 16 assertions (4
  external-service skips).
- Static site audit, mobile UI test and 10 ms first-byte benchmark pass locally:
  median 0.52 ms, max 1.73 ms.

### Notes

- Framework boot smoke CI was not completed in this environment; the framework
  Manager/adapter tests run, but real Laravel/ThinkPHP/Webman/Hyperf/Yii2/Yii3
  bootstraps remain a follow-up.
- Live Docker/cluster runs were blocked locally; the integration workflow runs
  them on GitHub Actions.
- Packagist is live; v1.2.0+ is installable from the default repository.

## [1.1.0] - 2026-10-29

### Added

- PHP 8.0–8.5 runtime compatibility (PHP 8.1 `readonly` syntax removed;
  PHPUnit 9.6/10.5-compatible configuration; PHP 8.0 smoke CI lane).
- Framework integrations: Laravel, ThinkPHP, Webman, Hyperf, Yii2 and Yii3,
  with a shared `Integration\Manager`, per-framework configuration templates and
  Composer discovery metadata.
- Complete README rewrite with project introduction, installation, framework
  guides, driver matrix, directory structure, and four SVG diagrams:
  architecture, functional design, request lifecycle and lifecycle.
- Per-driver documentation for all 19 driver/namespace groups.
- GitHub Actions CI (PHP 8.1–8.5 matrix plus PHP 8.0 smoke) and a tag-driven
  GitHub release workflow; MIT `LICENSE`.

### Fixed

- Cassandra DDL/DML results (Void/SchemaChange/SetKeyspace) no longer call
  `asRowsResult()`; they return an empty `ResultSet`.
- Hadoop WebHDFS 307 redirects strip both client headers and client-level auth,
  and delegation tokens are redacted from debug logs.
- Hive HTTP transport honours an explicit `scheme` (`http`/`https`) and TLS
  verification.
- Flink `openSession()` sends `properties` as `{}` when empty.
- HTTP status handling is consistent across non-redirect drivers.
- Doris/StarRocks PDO errors map to the driver exception hierarchy.
- Cassandra protocol version and IPv6 contact points are validated.
- Hudi/Paimon storage selector is case-insensitive and rejects unknown values.

### Tests

- 217 unit tests / 777 assertions; 10 integration tests / 16 assertions
  (external-service tests skip when unavailable).

## [1.0.0] - 2026-10-29

### Added

- Initial unified Composer package for 19 big-data platforms:
  Trino, Hadoop (WebHDFS + YARN), Hive / Spark Thrift Server, Spark (Livy),
  Flink (SQL Gateway + JobManager), Doris, StarRocks, Kylin, Druid,
  Iceberg (REST Catalog), Hudi, Paimon, Delta Lake (Delta Sharing),
  DolphinScheduler, Airflow, Azkaban, Oozie, HBase (Stargate), Cassandra.
- Optional driver mode: `BigData::driver()`, `BigData::drivers()`,
  `BigData::available()`.
- Optional dependencies: `ext-pdo_mysql` (Doris/StarRocks),
  `apache/thrift` (Hive), `mroosz/php-cassandra` (Cassandra).
- Metadata-only lakehouse clients for Iceberg, Hudi, Paimon and Delta Sharing.
- 200 unit tests / 744 assertions using mocks, local fixtures and fake servers.

### Notes

- No live-cluster integration tests are included in this release.
- Cassandra is an optional driver backed by `mroosz/php-cassandra`.
- Hive supports NONE and SASL PLAIN/LDAP (QOP auth); Kerberos/GSSAPI and
  binary TLS are not included.
