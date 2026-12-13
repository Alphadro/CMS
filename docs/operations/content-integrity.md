# Content integrity check

```bash
php artisan cms:check-integrity
```

Prints a table of checks and exits with a non-zero code when an error is found, so it can run in CI or a deploy script. Run it **before and after** migrating content (task 26) and after restoring a backup.

Errors (exit code 1): application content without an application record, application record on non-application content, content without translation, published translation without publication date, audio/video without its media file link, audio/video linked to applications that is not audio/video, category assigned to incompatible content type, category whose parent has a different scope, media record whose file is missing in storage.

Warnings (exit code 0): application with more than one icon, media files not attached to any content.

Database rules the check relies on (covered by `ContentRelationshipIntegrityTest`): deleting an application removes its content, translations, downloads, media and category links but keeps shared audio/video, categories and media files; deleting audio/video removes only its own links; media attached to content cannot be deleted.
