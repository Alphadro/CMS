# Category module — MVP data model

The category module is shared by the CMS content catalogue. It is not limited to applications and can classify application pages, audio, video, and other content types.

## Tables

- `categories`: category identity, optional parent category, scope, display position, active state.
- `category_translations`: localized name, slug, and description. Each category has at most one translation per locale; slugs are unique within a locale.
- `content_categories`: many-to-many assignment between generic CMS content and categories.

## Relationships

- A category may have one parent and multiple child categories.
- A category may have multiple localized translations.
- A category may be assigned to multiple content records.
- A content record may belong to multiple categories.

## Scope convention

The `scope` column is a lightweight classification boundary for the MVP (for example `application`, `audio`, `video`, or `content`). It is not a dynamic content-type builder. The application service/API must validate that a category's scope is compatible with the content type being assigned.

## Integrity and service rules

- Reject assigning a category to content when the category is inactive.
- Validate scope compatibility in the application/service layer.
- Prevent a category from being its own parent and prevent parent cycles in the category service.
- Do not delete categories that are still assigned to content without an explicit detach/reassignment policy.
- Public APIs should only expose active categories and published content.
- Normalize locale and slug values before persistence; database unique constraints remain the final collision guard.

The schema and Eloquent relationships are implemented. Category CRUD endpoints, authorization, validation requests, admin UI, and public category endpoints are separate implementation tasks and are not claimed complete by this data-model change.
