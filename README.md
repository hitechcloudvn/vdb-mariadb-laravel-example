<p align="center"><img src="docs/presentation/images/banner-en.png" alt="Laravel notes app on vDB MariaDB: Laravel 12 with verified TLS, read/write split, Vietnamese collation and full-text search"></p>

# Laravel notes app on vDB MariaDB

**English** · [Tiếng Việt](README.vi.md)

A small notes and to-do app with a Vietnamese interface, made for Laravel developers who move to HiTechCloud vDB MariaDB. The value is in the database settings: `config/database.php` shows verified TLS, separate read and write hosts, and a Vietnamese collation. The `vdb:check` command tells you whether your server is set up as expected. Needs PHP 8.4, Composer and Docker.

> Independent project by HiTechCloud. Not an official product of, and not endorsed by, the MariaDB Foundation or MariaDB plc. MariaDB is a trademark of MariaDB plc / MariaDB Foundation.

**Showcase**: [features, flow, components](docs/presentation/SHOWCASE.md) · **Overview deck**: [PowerPoint](docs/presentation/vdb-mariadb-laravel-example-en.pptx), [PDF](docs/presentation/vdb-mariadb-laravel-example-en.pdf)

<p align="center"><img src="docs/presentation/images/features-en.png" alt="What the app demonstrates: Verified TLS; Read/write split; Vietnamese collation; Full-text search; Server check command; Tests on three versions"></p>

<p align="center">
<img src="docs/presentation/images/shot-home.png" width="49%" alt="Notes from the Vietnamese seeder, local run">
<img src="docs/presentation/images/shot-search.png" width="49%" alt="Searching &quot;ha nôi&quot; finds &quot;Hà Nội&quot;">
</p>

## How it works

<p align="center"><img src="docs/presentation/images/flow-en.png" alt="Browser request → Validate → Write → Read → Search"></p>

## Database details

* **TLS with verification**: `DB_SSL_CA` + `Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT` (chain and host name).
* **Read/write split**: writes to `DB_HOST`, reads to `DB_READ_HOST` (one or more read replicas),
  `sticky` so a request that wrote reads its own write from the primary.
* **Vietnamese collation**: tables in `utf8mb4_uca1400_vietnamese_ai_ci` (MariaDB 10.10+).
* **Full-text search**: InnoDB `FULLTEXT (title, body)` through `whereFullText`, ranked by `MATCH … AGAINST`.
* **Migrations**, a factory, a Vietnamese seeder and an `php artisan vdb:check` health command.

## Quick start (local MariaDB in Docker)

Requires PHP 8.4 with `pdo_mysql`, Composer, Docker and OpenSSL.

```bash
composer install
cp .env.example .env && php artisan key:generate
scripts/gen-certs.sh certs                       # throwaway CA, valid 2 days
export DB_PASSWORD=<local-password> DB_ROOT_PASSWORD=<local-root-password>
scripts/start-mariadb.sh 11.4                    # or 10.11 / 11.8
export DB_HOST=127.0.0.1 DB_READ_HOST=127.0.0.1 DB_USERNAME=app DB_SSL_CA=$PWD/certs/ca.pem
php artisan migrate --seed
php artisan vdb:check --require-tls
php artisan serve --no-reload                    # http://localhost:8000
vendor/bin/phpunit
```

`--no-reload` lets `artisan serve` pass the exported variables on. Without it the values in `.env` are used; you can also write your settings there.

## Connect to vDB MariaDB

Copy host, port, user and the CA certificate from the [customer portal](https://my.hitechcloud.vn)
into `.env`:

```dotenv
DB_CONNECTION=mariadb
DB_HOST=<your-vdb-host>
DB_PORT=3306
DB_DATABASE=notes
DB_USERNAME=<user>
DB_PASSWORD=<password>
DB_SSL_CA=/path/to/vdb-ca.pem
DB_READ_HOST=<your-vdb-replica-host>    # optional; comma-separated for several replicas
```

`php artisan vdb:check --require-tls` prints the server version, TLS protocol, whether the collation is
available, the `notes` table collation and `innodb_ft_min_token_size`.

## Vietnamese text: what the collation does

`utf8mb4_uca1400_vietnamese_ai_ci` sorts in Vietnamese alphabet order (`a ă â b c d đ e ê …`) and,
being `_ai_ci`, ignores **tone marks** and case. It keeps `ă â đ ê ô ơ ư` as **separate letters**:

| Search | Finds `Đặt vé tàu Hà Nội` / `Nấu phở bò`? | Why |
|---|---|---|
| `ha nôi` | yes | tones ignored (`Hà` = `ha`, `Nội` = `nôi`) |
| `NGUYÊN THI HĂNG` | finds `Nguyễn Thị Hằng` | tones and case ignored |
| `pho` | **no** | `ơ` ≠ `o` |
| `phở` | yes | |

If users must find text typed with no marks at all, use `utf8mb4_uca1400_ai_ci` for that column
(it folds every mark, but sorts `Đ` together with `D`). The tests in
[`tests/Feature/NotesTest.php`](tests/Feature/NotesTest.php) pin these rules down.

## Full-text search and short Vietnamese syllables

InnoDB ignores words shorter than `innodb_ft_min_token_size` (default **3**), and many Vietnamese
syllables have two letters (`cà`, `bò`, `Hà`). The local/CI server runs with
`--innodb-ft-min-token-size=2`. On vDB MariaDB this is a server parameter: ask support to set it, then rebuild the index (`OPTIMIZE TABLE notes` with
`innodb_optimize_fulltext_only=ON`, or drop and re-create the FULLTEXT index).

FULLTEXT indexes only see **committed** rows, which is why the tests use `DatabaseTruncation`
instead of `RefreshDatabase`.

## Layout

| Path | What |
|---|---|
| `config/database.php` | `mariadb` connection: TLS options, `read`/`write`, `sticky`, collation |
| `database/migrations/` | `notes` table with FULLTEXT index |
| `app/Models/Note.php` | `search()` scope (`whereFullText` + relevance order) |
| `app/Http/Controllers/NoteController.php` | HTML pages and `GET /api/notes?q=` |
| `app/Console/Commands/DbCheck.php` | `php artisan vdb:check` |
| `tests/` | unit + feature tests against real MariaDB |

## Related

* [vdb-mariadb-snippets](https://github.com/hitechcloudvn/vdb-mariadb-snippets): connection code in eight languages
* [vdb-mariadb-workshop](https://github.com/hitechcloudvn/vdb-mariadb-workshop): hands-on labs
* Official MariaDB AI tooling (MCP and agent plugins): [mariadb/ai-plugins](https://github.com/mariadb/ai-plugins)

## CI

[![CI](https://github.com/hitechcloudvn/vdb-mariadb-laravel-example/actions/workflows/ci.yml/badge.svg)](https://github.com/hitechcloudvn/vdb-mariadb-laravel-example/actions/workflows/ci.yml)

Feature tests run in CI against a **TLS-only MariaDB 10.11, 11.4 and 11.8** (the LTS versions
vDB MariaDB offers).

## License

[Apache-2.0](LICENSE) © 2026 HiTechCloud. Laravel is MIT-licensed by Taylor Otwell; it is installed
by Composer, not vendored here.

## Project documents

[License](LICENSE) · [Security policy](SECURITY.md) · [Contributing](CONTRIBUTING.md) · [Code of conduct](CODE_OF_CONDUCT.md) · [Support](SUPPORT.md) · [Changelog](CHANGELOG.md)
