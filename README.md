# AFPedia CMS

Open-source, independently deployable content management system for cultural organizations.

This repository contains AFPedia CMS. For the current Ya Fatemeh MVP, the CMS is deployed as the backend/admin system for the Ya Fatemeh public website. A central multi-tenant management platform and tenant self-registration are out of scope for this release.

## Technology baseline

- PHP 8.2+
- Laravel 12
- PostgreSQL is the primary database engine. The current development/CI baseline uses PostgreSQL 16; the minimum supported production version will be confirmed against the deployment provider.
- Modular Monolith

## Development setup

Requires PHP 8.2+, Composer, PostgreSQL, and the `pdo_pgsql` PHP extension.

    cp .env.example .env
    composer install
    php artisan key:generate

Create an empty PostgreSQL database and configure its credentials in `.env`, then run:

    php artisan migrate --seed
    php artisan storage:link
    php artisan cms:create-first-manager
    php artisan test
    php artisan serve

Do not commit `.env` files or real credentials. Never ship a default production password. The first administrator account must be created through the secure, documented bootstrap process provided for the release; a general-purpose browser installer is out of scope for the Ya Fatemeh MVP.

## Uploads

The CMS accepts files up to 100 MB. Set PHP `upload_max_filesize=100M`, `post_max_size=110M` and the web server body limit (nginx `client_max_body_size 110m`) to match.

## Hosting

The target server must provide a supported PostgreSQL version and PHP `pdo_pgsql` extension. Verify the actual provider, backups, SSL, storage, and restore procedure before production release.

## Product scope

See [Ya Fatemeh Azar MVP scope](docs/product/yafatemah-mvp-scope.md) for the release features, exclusions, delivery sequence, and acceptance criteria.
