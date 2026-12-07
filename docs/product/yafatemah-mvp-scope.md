# Ya Fatemeh Website — Azar MVP Scope

**Status:** Product scope baseline for the Azar release  
**Repository:** AFPedia CMS  
**Target branch:** `migration/php-laravel-final`  
**Release goal:** Publish the Ya Fatemeh website with a dedicated CMS admin panel and real database-backed content.

## 1. Release principles

- Deliver only the capabilities required to launch and operate the Ya Fatemeh website in this release.
- Keep the implementation modular and maintainable, without implementing future-facing subsystems prematurely.
- Preserve all existing PHP/Laravel capabilities; extend them rather than removing or replacing them.
- This is an open-source project. Keep setup and development documentation in the repository, do not commit secrets, and make configuration explicit.
- A general-purpose browser installer / setup wizard is **out of scope for this release**.
- A multi-tenant control plane, tenant self-registration, plugin marketplace, dynamic content-type builder, multiple themes, advanced analytics, and full archive migration are out of scope.
- Do not claim production readiness until the production deployment and acceptance checks have actually passed.

## 2. Scope for the developer

### Platform and foundation
- Backend and frontend integration support.
- PostgreSQL schema and migrations for the MVP.
- Initial administrator account creation through a documented, secure, non-default-password process (not a public installer).
- Environment configuration, API structure, authentication, and authorization for admin endpoints.
- Modular application structure for the MVP modules.
- Deployment support: domain, server, HTTPS, storage, and production configuration.

### CMS modules
- Pages: create, list, update, delete, draft/publish, title, slug, excerpt/body, and featured image.
- Applications: create, list, update, delete, publish/unpublish, metadata, icon/screenshots, platform/version information, store links, and direct download link.
- Media: image, audio, and video upload or external video URL; metadata, validation, size/type limits, and error handling.
- Audio/video content: create, update, delete, categorize, publish, order, and associate with one or more applications.
- Categories: create, update, delete, list, and associate with relevant content.
- Menus: create and manage menu items and ordering.
- General site settings required by the Ya Fatemeh frontend.
- Public APIs for published pages, applications, application details, audio/video archives, content details, categories, and application-related content. Draft content must never appear in public responses.

## 3. Application detail content

Each application detail page must be supportable by CMS-managed data, including:

- Title, author, view count, publication date, category, short text, full description.
- Application screenshots and icon.
- PDF prayer text and downloadable files.
- Audio associated with the application and online audio playback support.
- Store/download options: App Store, Google Play, Cafe Bazaar, and direct download where applicable.
- Prayer text translations with locale tabs for Persian, Urdu, and English.
- Version/platform information and technical identity.
- Cumulative rating, total vote count, and installation count when supplied from a reliable source.
- Ratings grouped by store, with store identity available to the frontend.
- User experiences/reviews: display name or pseudonym, rating, source store, and short text.
- User-reported issues, FAQ entries, update history, privacy information.
- Report-an-error / suggestion form.
- Related Ya Fatemeh religious applications.

For this release, the CMS must support storing and editing the content that the frontend needs. A full third-party review ingestion system, verified install analytics, automated store-rating synchronization, advanced moderation workflows, or analytics platform is not implied by this requirement.

## 4. Public website content areas

- Applications and software.
- Nawa and video clips.
- Reciters' audio.
- Events and activities.
- Support and contact.

The public frontend consumes published content from the CMS APIs. The developer's responsibility includes backend contracts and integration support; public visual design and frontend implementation follow the project task ownership plan.

## 5. Delivery sequence

### Week 2 — CMS backend and admin capabilities
- Audit the existing Laravel foundation and current migrations for PostgreSQL compatibility.
- Configure PostgreSQL as the primary database and run CI against PostgreSQL.
- Implement/complete page, application, media, audio/video, category, menu, settings, and public API capabilities.
- Prepare the admin frontend integration contract and verify protected/public API behavior.

### Week 3 — Website integration
- Complete and refine public API contracts.
- Support integration of the public frontend with real CMS data.
- Verify application-to-content relationships and published/draft visibility.

### Week 4 — hardening and release
- Test CMS workflows and public rendering.
- Transfer only selected launch content; migrating the full archive of 500+ media items is not part of this release.
- Support production deployment, domain/HTTPS, storage, database migration, smoke tests, initial backup, and handover documentation.

## 6. Database decision

**PostgreSQL is the primary and selected database engine for AFPedia.** The current repository configuration and CI baseline use PostgreSQL 16. The minimum supported production version must be confirmed against the actual hosting provider and validated with migrations and tests.

SQLite may remain available for isolated lightweight tests only where appropriate; it is not the production database. MySQL/MariaDB are not current supported targets for this release unless explicitly reintroduced and tested in a future decision.

## 7. Explicit exclusions for this release

- General browser installer / setup wizard.
- Full multi-tenant platform and organization self-registration.
- Dynamic content-type builder.
- Plugin system or marketplace.
- Multiple themes and theme selection.
- Advanced role/permission management.
- Full migration of the 500+ item media archive.
- Complete multilingual CMS/admin experience beyond the required application prayer translations.
- Advanced analytics and reporting.
- Any feature not needed for the Ya Fatemeh MVP launch.

## 8. Acceptance principles

A feature is accepted only when its required behavior exists, validation and authorization are applied, relevant automated tests pass, and its integration contract is documented. A database table or Eloquent model alone does not count as a completed feature. Production acceptance additionally requires successful deployment and smoke tests on the actual target environment.
