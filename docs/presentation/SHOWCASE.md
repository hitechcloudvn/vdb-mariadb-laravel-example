<p align="center"><img src="images/banner-en.png" alt="Laravel notes app on vDB MariaDB"></p>

# Laravel notes app on vDB MariaDB: showcase

**English** · [Tiếng Việt](SHOWCASE.vi.md) · [Back to README](../../README.md)

Laravel 12 with verified TLS, read/write split, Vietnamese collation and full-text search.

Download: [PowerPoint](vdb-mariadb-laravel-example-en.pptx) · [PDF](vdb-mariadb-laravel-example-en.pdf)

## Defaults that hurt in production

| Before | With this project |
| --- | --- |
| PDO connects without checking the certificate | ATTR_SSL_VERIFY_SERVER_CERT and your CA: chain and host name are checked |
| A saved record disappears because the replica is behind | sticky makes a request that wrote read from the primary |
| Searching ha nôi does not find Hà Nội | A Vietnamese collation and FULLTEXT ignore tone marks |

## What the app demonstrates

<img src="images/features-en.png" alt="Verified TLS; Read/write split; Vietnamese collation; Full-text search; Server check command; Tests on three versions">

## Screenshots

**Notes from the Vietnamese seeder, local run**

<img src="../../docs/presentation/images/shot-home.png" alt="Notes from the Vietnamese seeder, local run">

**Searching "ha nôi" finds "Hà Nội"**

<img src="../../docs/presentation/images/shot-search.png" alt="Searching &quot;ha nôi&quot; finds &quot;Hà Nội&quot;">

## What happens to one request

<img src="images/flow-en.png" alt="Browser request → Validate → Write → Read → Search">

## Files worth reading

| Part | What it does |
| --- | --- |
| config/database.php | mariadb connection: TLS, read/write, sticky, collation |
| app/Models/Note.php | search() scope with full-text and ranking |
| app/Console/Commands/DbCheck.php | The php artisan vdb:check command |
| app/Http/Controllers | Pages and GET /api/notes?q= |
| database/ | Migration with FULLTEXT index, factory, Vietnamese seeder |
| tests/ | Unit and feature tests against a real server |

## Run it locally

1. Install packages, copy .env and create the application key
2. Start MariaDB with the scripts and export the DB_* variables
3. Migrate, run vdb:check, then php artisan serve --no-reload

```bash
composer install
cp .env.example .env && php artisan key:generate
scripts/gen-certs.sh certs
export DB_PASSWORD=<local> DB_ROOT_PASSWORD=<local-root>
scripts/start-mariadb.sh 11.4

export DB_HOST=127.0.0.1 DB_READ_HOST=127.0.0.1
export DB_USERNAME=app DB_SSL_CA=$PWD/certs/ca.pem
php artisan migrate --seed
php artisan vdb:check --require-tls
php artisan serve --no-reload
```

## Things to check on your server

- **Exported variables and artisan serve.** Values in .env win unless you use --no-reload. Or write your settings into .env
- **ơ is not o.** pho does not find phở. Use utf8mb4_uca1400_ai_ci for search without any marks
- **Short syllables.** Two-letter words need innodb_ft_min_token_size=2. On vDB, ask support to set it

## Deck preview

[<img src="images/deck-en.png" alt="Deck preview">](vdb-mariadb-laravel-example-en.pdf)
