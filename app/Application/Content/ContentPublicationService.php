<?php

declare(strict_types=1);

namespace App\Application\Content;

use App\Models\ContentRevision;
use App\Models\ContentTranslation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ContentPublicationService
{
    public function publish(ContentTranslation $translation, User $editor): ContentTranslation
    {
        return DB::transaction(function () use ($translation, $editor): ContentTranslation {
            $locked = ContentTranslation::query()
                ->whereKey($translation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'published') {
                return $locked;
            }

            $this->recordRevision($locked, $editor);

            $locked->forceFill([
                'status' => 'published',
                'published_at' => $locked->published_at ?? now(),
            ])->save();

            return $locked->refresh();
        });
    }

    public function unpublish(ContentTranslation $translation, User $editor): ContentTranslation
    {
        return DB::transaction(function () use ($translation, $editor): ContentTranslation {
            $locked = ContentTranslation::query()
                ->whereKey($translation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'published') {
                return $locked;
            }

            $this->recordRevision($locked, $editor);

            $locked->forceFill([
                'status' => 'draft',
                'published_at' => null,
            ])->save();

            return $locked->refresh();
        });
    }

    private function recordRevision(ContentTranslation $translation, User $editor): void
    {
        if (! $editor->exists) {
            throw new InvalidArgumentException('A persisted editor is required to change publication state.');
        }

        ContentRevision::query()->create([
            'translation_id' => $translation->getKey(),
            'editor_id' => $editor->getKey(),
            'snapshot' => [
                'locale' => $translation->locale,
                'title' => $translation->title,
                'slug' => $translation->slug,
                'excerpt' => $translation->excerpt,
                'body' => $translation->body,
                'status' => $translation->status,
                'published_at' => $translation->published_at?->toISOString(),
                'seo_title' => $translation->seo_title,
                'seo_description' => $translation->seo_description,
            ],
            'created_at' => now(),
        ]);
    }
}
