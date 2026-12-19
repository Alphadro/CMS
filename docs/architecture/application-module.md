# Application module — MVP data model

This document describes the first application-catalog slice for the Ya Fatemeh MVP. It deliberately reuses the existing generic content and media modules rather than duplicating their responsibilities.

## Ownership and relationships

- `contents` is the canonical content identity. It owns the author and content type.
- `content_translations` owns the localized page title, slug, short text (`excerpt`), main body, publication status/date, and SEO fields.
- `applications` extends a content record with application-specific, non-localized metadata. Its `content_id` is unique, so one content record can have at most one application profile.
- `application_translations` stores locale-specific application description, prayer text, privacy policy, and technical information.
- `application_downloads` stores external store/direct-download links, platform, label, active state, and display order.
- `content_media` associates reusable media records with content using a role and position. Application icons, screenshots, PDF files, and attached audio can be represented as media roles without duplicating media metadata.

## Application page field mapping

| Website field | Data source |
|---|---|
| Page title | `content_translations.title` |
| Author | `contents.author_id` → users |
| View count | `applications.view_count` |
| Publication date/status | `content_translations.published_at/status` |
| Category | To be delivered by the shared category module |
| Short text | `content_translations.excerpt` |
| Main application description | `application_translations.description` |
| Screenshots and icon | `content_media` roles |
| Prayer PDF / audio files | `content_media` roles |
| Prayer text | `application_translations.prayer_text` |
| Translation tabs | One `application_translations` row per locale (fa, ur, en) |
| Store/direct download buttons | `application_downloads` |
| Version / package / platforms | `applications` |
| Installation count / total votes / aggregate rating | `applications` nullable aggregate fields |

## CMS-managed application detail sections

The Azar MVP must store and edit the content required by the application detail frontend. These are curated CMS records, not an automated third-party ingestion system.

- `application_store_ratings`: one rating per application/store, including score, vote count, source URL, and display order.
- `application_experiences`: localized user experiences/reviews with display name or pseudonym, optional rating, source store, active state, and order.
- `application_faqs`: localized question/answer entries with active state and order.
- `application_updates`: localized version history with platform, title, body, release date, active state, and order.
- `application_reports`: public error/suggestion submissions linked to an application and locale, with a minimal pending/resolved/dismissed review state.

Admin application create/update accepts these arrays. When an array is present it replaces that section; when absent the existing section is left unchanged. Public application detail responses include only active localized experiences, FAQs, and updates. Store ratings are application-wide. Public reports are rate-limited and are not exposed by public read APIs; content editors review them through the admin report endpoint.

## Deliberate non-goals in this slice

- Store rating synchronization, verified install analytics, and automatic third-party review ingestion.
- A full moderation suite, automated spam detection, and analytics platform. The MVP provides a rate-limited submission form and basic report status/note handling only.
- Automated synchronization with external stores or user account/reputation systems.

## Integrity rules to enforce in application services

- Only content with type `application` may be linked to an application profile.
- Only published content translations are returned by public application endpoints.
- Aggregate rating must be between 0 and 5; vote/install/view counts must not be negative.
- Locale codes must be normalized and unique per application.
- Download URLs must be validated and limited to allowed schemes (HTTPS for external stores; HTTPS or an explicitly approved local path for direct downloads).
- Media upload type, size, and role validation must be enforced by the media service, not by trusting client-provided MIME metadata.

## Application media API contract

Admin endpoints (`POST /api/v1/admin/applications`, `PUT|PATCH /api/v1/admin/applications/{id}`) accept an optional `media` array:

```json
"media": [
  {"media_id": 12, "role": "icon"},
  {"media_id": 13, "role": "screenshot", "position": 0},
  {"media_id": 14, "role": "prayer_pdf"},
  {"media_id": 15, "role": "audio"}
]
```

- Roles: `icon` (images, at most one), `screenshot` (images), `prayer_pdf` (`application/pdf`), `audio` (`audio/*`).
- When the `media` key is present, it **replaces** all application-owned roles of that application; an empty array clears them. When the key is absent, attachments are left untouched. Other roles stored on the same content are never modified.
- The same file cannot be attached twice with the same role. A role/file-type mismatch or a second icon returns a 422 validation error.
- Detaching never deletes the file from the media library.

Public endpoints (`/api/v1/public/applications` and `/api/v1/public/applications/{slug}`) expose `icon` (object or `null`), `screenshots`, `prayer_pdfs` and `audio` (arrays ordered by `position`). Each item contains `id`, `original_name`, `mime_type`, `size` and `url`. Only published applications are returned.

## Categories, filtering and related applications

- Admin application endpoints accept `category_ids` (replace semantics like `media`: absent keeps, `[]` clears). Categories must be active and have scope `content` or `application`; otherwise a 422 is returned. Responses include `category_ids`.
- `GET /api/v1/public/categories?locale=fa[&scope=application]` lists active categories that have a translation in the locale (`id`, `parent_id`, `scope`, `position`, `name`, `slug`, `description`).
- Published applications expose `categories` (same shape). `GET /api/v1/public/applications` and `GET /api/v1/public/audio-video` accept `category=<slug>` (the category slug in the requested locale).
- `GET /api/v1/public/applications/{slug}` includes `related_applications`: up to six other published applications of the locale (`id`, `slug`, `title`, `excerpt`, `icon`).
