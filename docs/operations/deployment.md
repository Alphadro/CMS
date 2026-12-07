# Deployment and hosting requirements

AFPedia CMS is deployed for the Ya Fatemeh MVP on a server that provides the required PHP runtime and PostgreSQL service. Compatibility must be verified against the actual provider before production release.

## MVP platform baseline
- PHP 8.2 or newer.
- PHP extensions required by Laravel, including `pdo_pgsql`.
- PostgreSQL 16 as the current development/CI baseline; confirm the production server version before release.
- HTTPS support.
- Writable application storage, cache, and session directories.
- Document root points to `public/`, or a documented safe layout keeps source code and `.env` outside public web access.
- Server-side access sufficient to install Composer dependencies and run Laravel Artisan commands during deployment.
- A secure backup and restore procedure for PostgreSQL and uploaded media.

## Release packaging and deployment
A general browser installer is out of scope for the Ya Fatemeh Azar MVP. Deployment is performed by the project team or authorized server operator.

1. Provision the application runtime and PostgreSQL database.
2. Deploy the reviewed application release and install production Composer dependencies.
3. Configure environment variables securely; never commit or expose `.env`.
4. Run database migrations using the deployment procedure after taking the required backup.
5. Provision the first manager account through a secure one-time administrative command/process; never ship a default password.
6. Configure HTTPS, document root, storage permissions, and media storage.
7. Run production smoke tests for login, admin APIs, content publication, public APIs, and media delivery.
8. Verify PostgreSQL backup and restore, and record the recovery procedure.

Hosting differs widely. Queue workers, cron, symlinks, shell access, atomic deployments, and long-running processes must be checked against the selected provider. Do not claim compatibility until the real target environment has passed deployment and acceptance tests.
