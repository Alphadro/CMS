# API conventions

## Responses

- Every `/api/*` response is JSON, including 401, 404, 405, 422, 429 and 500, even if the client sends `Accept: text/html`.
- Error body: `{"message": "..."}`. Validation errors (422) add `"errors": {"field": ["..."]}`.
- Missing resources return `404 {"message": "Resource not found."}`; internal class names are never exposed.
- Lists use `{"data": [...], "meta": {"current_page", "last_page", "per_page", "total"}}`; single items use `{"data": {...}}`.
- Public endpoints require `locale` and only return published content.

## Rate limiting

| Scope | Default | Keyed by | Setting |
| --- | --- | --- | --- |
| Public API | 600/min | client IP | `PUBLIC_API_RATE_LIMIT` |
| Admin API | 300/min | signed-in user | `ADMIN_API_RATE_LIMIT` |
| Login | 10 per 15 min | email + IP | fixed |

Exceeding a limit returns `429` with a `Retry-After` header.

## CORS

Allowed origins come from `CORS_ALLOWED_ORIGINS` (comma-separated, exact origins). Credentials are allowed, so never use `*`. Preflight responses are cached for 10 minutes.

## Performance guard

`PublicApiQueryEfficiencyTest` fails when the number of queries of a public endpoint grows with the number of returned items (N+1). Keep eager loading in the controllers when adding fields.

## Admin API security

All `/api/v1/admin/*` routes require an authenticated, active user with the content-editor role (`auth:sanctum`, `active`, `can:ContentEditors`). Unauthenticated, inactive and unauthorized access is covered by feature tests.

## Sorting, filters and the view counter

| Endpoint | `sort` values (default first) | Other filters |
| --- | --- | --- |
| `GET /public/applications` | `latest`, `oldest`, `popular` (view count), `title` | `category=<slug>` |
| `GET /public/audio-video` | `manual` (admin `sort_order`), `latest`, `oldest`, `title` | `type=audio\|video`, `category=<slug>` |
| `GET /public/applications/{slug}/content` | `manual`, `latest`, `oldest`, `title` | `type=audio\|video`, `category=<slug>` |

`latest`/`oldest` use the publication date of the translation in the requested locale. An unknown `sort` or `type` returns a 422.

`POST /public/applications/{slug}/views?locale=fa` adds one view to a published application and returns `{"data": {"view_count": n}}`. The public site calls it when an application page opens (not the API detail request, so crawlers and server-side renders do not inflate the number). It is limited per client IP and application (`APPLICATION_VIEWS_RATE_LIMIT`, default 30/min) and does not change `updated_at`.
Keep the public site's origin in `CORS_ALLOWED_ORIGINS` but **out of** `SANCTUM_STATEFUL_DOMAINS`; stateful origins must send a CSRF token on POST requests.
