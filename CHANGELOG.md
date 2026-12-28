# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added
- Laravel 12 Vietnamese notes app: TLS-verified `mariadb` connection, read/write split with
  `sticky`, `utf8mb4_uca1400_vietnamese_ai_ci` tables, InnoDB FULLTEXT search, `vdb:check` command.
- Feature tests against TLS-only MariaDB 10.11, 11.4 and 11.8 in CI; Pint + Larastan.
