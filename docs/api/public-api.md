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
| `GET /audio-video` | `locale`, `type`, `category=<slug>`, `sort` | The multimedia archive. |
| `GET /audio-video/{slug}` | `locale` | One audio or video item. |
| `GET /categories` | `locale`, `scope` = `content` / `application` / `audio` / `video` | Not paginated. |

## Application fields

`id`, `title`, `slug`, `excerpt`, `body`, `published_at`, `developer_name`, `version`, `package_identifier`, `platforms` (array), `view_count`, `installation_count`, `total_votes`, `average_rating`, `description`, `prayer_text`, `privacy_policy`, `technical_info`, `categories` (`id`, `parent_id`, `scope`, `position`, `name`, `slug`, `description`), `icon` (object or `null`), `screenshots`, `prayer_pdfs`, `audio` (arrays of files), `downloads` (`store`, `platform`, `label`, `url`, `position`).

A file object has `id`, `original_name`, `mime_type`, `size` and `url`.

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
