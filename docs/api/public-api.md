# Public API reference (for the public site)

Base URL: `{APP_URL}/api/v1/public`. All endpoints return JSON, require `locale` (for example `fa`) and only return **published** content. General rules (error format, rate limits, CORS) are in `docs/architecture/api-conventions.md`.

Lists return `{"data": [...], "meta": {"current_page", "last_page", "per_page", "total"}}` and accept `page` and `per_page` (1–100, default 15). Single items return `{"data": {...}}`.

| Method and path | Query parameters | Notes |
| --- | --- | --- |
| `GET /pages` | `locale` | Published pages. |
| `GET /pages/{slug}` | `locale` | One page. |
| `GET /applications` | `locale`, `sort` = `latest` (default) / `oldest` / `popular` / `title`, `category=<slug>` | Application cards. |
| `GET /applications/{slug}` | `locale` | Full application page data plus `related_applications` (up to 6). |
| `GET /applications/{slug}/content` | `locale`, `type` = `audio` / `video`, `category=<slug>`, `sort` = `manual` (default) / `latest` / `oldest` / `title` | Audio and video linked to the application (reciters, clips). |
| `POST /applications/{slug}/views` | `locale` | Counts one view; returns `{"data": {"view_count": n}}`. Call it from the browser when the page opens. |
| `POST /applications/{slug}/reports` | `locale`, `type` (`error` / `suggestion`), optional `name` and `email`, `message` | Stores a rate-limited issue/suggestion report for a published application. Returns a receipt ID; submissions are private to admins. |
| `GET /audio-video` | `locale`, `type`, `category=<slug>`, `sort` | The multimedia archive. |
| `GET /audio-video/{slug}` | `locale` | One audio or video item. |
| `GET /categories` | `locale`, `scope` = `content` / `application` / `audio` / `video` | Not paginated. |
| `GET /menus/{name}/{locale}` | Menu name and locale in the path | Returns the ordered menu items, including `parent_id` for nesting. |
| `GET /settings` | — | Returns only settings whose keys start with `public.`; the prefix is removed in the response. Private settings are never exposed. If `public.logo_media_id` references an image in the media library, the response also includes a derived `logo_url`. |

## Application fields

`id`, `title`, `slug`, `excerpt`, `body`, `published_at`, `developer_name`, `version`, `package_identifier`, `platforms` (array), `view_count`, `installation_count`, `total_votes`, `average_rating`, `description`, `prayer_text`, `prayer_translations` (`locale`, `text` for available prayer locales such as `fa` / `ur` / `en`), `privacy_policy`, `technical_info`, `categories` (`id`, `parent_id`, `scope`, `position`, `name`, `slug`, `description`), `icon` (object or `null`), `screenshots`, `prayer_pdfs`, `audio` (arrays of files), `downloads` (`store`, `platform`, `label`, `url`, `position`), `store_ratings` (`store`, `rating`, `total_votes`, `source_url`), localized `experiences` (`display_name`, `source_store`, `rating`, `body`), `faqs` (`question`, `answer`), and `updates` (`version`, `platform`, `title`, `body`, `released_at`). Only active localized experiences, FAQs and updates are public.

A file object has `id`, `original_name`, `mime_type`, `size` and `url`.


## Application detail editing and report review

Admin application create/update endpoints accept optional arrays: `store_ratings`, `experiences`, `faqs`, and `updates`. When an array is present, it replaces that section; when omitted, existing entries are preserved. `store_ratings` is application-wide. Experiences, FAQs and updates belong to the selected `locale` translation. All entries have a display position and can be deactivated; inactive localized entries are excluded from public responses.

The public report form sends JSON to `POST /api/v1/public/applications/{slug}/reports`:

```json
{
  "locale": "fa",
  "type": "error",
  "name": "نام یا نام مستعار",
  "email": "optional@example.org",
  "message": "شرح خطا یا پیشنهاد با حداقل ۱۰ نویسه"
}
```

Submissions are rate-limited, linked to the application and locale, and start with status `pending`. Admin content editors can list them with `GET /api/v1/admin/application-reports` (optional `status`, `type`, and `per_page` filters), retrieve an individual report with `GET /api/v1/admin/application-reports/{id}`, and update review state with `PATCH /api/v1/admin/application-reports/{id}`, sending `status` (`pending`, `resolved`, or `dismissed`) and optional `admin_note`.

## Audio/video fields

`id`, `type`, `title`, `slug`, `excerpt`, `body`, `published_at`, `seo_title`, `seo_description`, `media` (file object, the playable file), and in lists `categories` (`id`, `name`, `slug`).

## Example

```js
const base = 'http://localhost:8000/api/v1/public';
const app = await fetch(`${base}/applications/komeil?locale=fa`).then(r => r.json());
const audio = await fetch(`${base}/applications/komeil/content?locale=fa&type=audio`).then(r => r.json());
navigator.sendBeacon?.(`${base}/applications/komeil/views?locale=fa`); // count the page view
```

## Notes for the frontend

- Render `body`, `description` and `prayer_text` through an HTML sanitizer or as plain text. The CMS stores what editors type and does not sanitize it.
- Slugs can be Persian. Build links with `encodeURIComponent(slug)`.
- Keep the site's origin in `CORS_ALLOWED_ORIGINS` and out of `SANCTUM_STATEFUL_DOMAINS`.
- Test the connection with `docs/examples/frontend-smoke-test.html` (see below).

## Testing the connection from a browser origin

```bash
cd docs/examples
python3 -m http.server 3000
```

Open `http://localhost:3000/frontend-smoke-test.html`. The page calls every public endpoint from the origin `http://localhost:3000` and shows the status, time and a sample of each response. A row that says **blocked** means the browser stopped the request: check `CORS_ALLOWED_ORIGINS` in `.env` (it must contain `http://localhost:3000`) and that the CMS server is running.


## Menus and public settings

The admin API manages menus at `/api/v1/admin/menus` (CRUD). A menu has a unique `name` per `locale`. Create or replace its ordered `items` with objects containing `label`, either a relative-path/HTTP(S) `url` or a `content_translation_id` in the same locale, optional `position`, and optional `parent_index`. A `parent_index` refers to an earlier item in the same submitted array; this keeps the hierarchy acyclic and avoids cross-menu parent references. Public menu responses resolve linked translations to `/pages/{slug}`, `/applications/{slug}`, or `/audio-video/{slug}` and omit unpublished links together with their descendants.

The admin settings API uses `GET /api/v1/admin/settings` and `PUT /api/v1/admin/settings`. Send values as an object under `settings`, for example:

```json
{
  "settings": {
    "public.site_name": "یافاطمه",
    "public.contact_email": "info@example.org"
  }
}
```

Only keys prefixed with `public.` are returned by `GET /api/v1/public/settings`. This admin API accepts only `public.*` keys and returns only public settings. Do not store secrets in the CMS settings table; keep credentials and integration tokens in server environment configuration or a dedicated secret manager. The frontend and project configuration should agree on the public keys it consumes.
