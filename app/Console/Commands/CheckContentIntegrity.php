<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class CheckContentIntegrity extends Command
{
    protected $signature = 'cms:check-integrity';

    protected $description = 'Check content relationships and media files for inconsistencies (use before and after migrating content)';

    public function handle(): int
    {
        $errors = [
            'Application content without an application record' => $this->ids(
                DB::table('contents')->where('type', 'application')
                    ->whereNotExists(fn ($q) => $q->from('applications')->whereColumn('applications.content_id', 'contents.id'))
                    ->pluck('contents.id'),
            ),
            'Application record attached to non-application content' => $this->ids(
                DB::table('applications')->join('contents', 'contents.id', '=', 'applications.content_id')
                    ->where('contents.type', '!=', 'application')->pluck('applications.id'),
            ),
            'Content without any translation' => $this->ids(
                DB::table('contents')
                    ->whereNotExists(fn ($q) => $q->from('content_translations')->whereColumn('content_translations.content_id', 'contents.id'))
                    ->pluck('contents.id'),
            ),
            'Published translation without a publication date' => $this->ids(
                DB::table('content_translations')->where('status', 'published')->whereNull('published_at')->pluck('id'),
            ),
            'Audio/video content without a matching media file' => $this->ids(
                DB::table('contents')->whereIn('type', ['audio', 'video'])
                    ->whereNotExists(fn ($q) => $q->from('content_media')
                        ->whereColumn('content_media.content_id', 'contents.id')
                        ->whereRaw("content_media.role = contents.type || '_asset'"))
                    ->pluck('contents.id'),
            ),
            'Audio/video linked to applications is not audio or video content' => $this->ids(
                DB::table('content_applications')->join('contents', 'contents.id', '=', 'content_applications.content_id')
                    ->whereNotIn('contents.type', ['audio', 'video'])->pluck('contents.id'),
            ),
            'Category assigned to content of an incompatible type' => $this->ids(
                DB::table('content_categories')
                    ->join('categories', 'categories.id', '=', 'content_categories.category_id')
                    ->join('contents', 'contents.id', '=', 'content_categories.content_id')
                    ->where('categories.scope', '!=', 'content')
                    ->whereColumn('categories.scope', '!=', 'contents.type')
                    ->pluck('categories.id'),
            ),
            'Category whose parent has a different scope' => $this->ids(
                DB::table('categories as child')->join('categories as parent', 'parent.id', '=', 'child.parent_id')
                    ->whereColumn('child.scope', '!=', 'parent.scope')->pluck('child.id'),
            ),
            'Media record whose file is missing from storage' => $this->missingFiles(),
        ];

        $warnings = [
            'Application with more than one icon' => $this->ids(
                DB::table('content_media')->where('role', 'icon')
                    ->groupBy('content_id')->havingRaw('count(*) > 1')->pluck('content_id'),
            ),
            'Media files not attached to any content' => $this->ids(
                DB::table('media')
                    ->whereNotExists(fn ($q) => $q->from('content_media')->whereColumn('content_media.media_id', 'media.id'))
                    ->pluck('media.id'),
            ),
        ];

        $rows = [];
        foreach ($errors as $label => $ids) {
            $rows[] = [$ids->isEmpty() ? 'OK' : 'ERROR', $label, $ids->count(), $ids->take(10)->implode(', ')];
        }
        foreach ($warnings as $label => $ids) {
            $rows[] = [$ids->isEmpty() ? 'OK' : 'WARN', $label, $ids->count(), $ids->take(10)->implode(', ')];
        }
        $this->table(['Status', 'Check', 'Count', 'First IDs'], $rows);

        $failed = collect($errors)->contains(fn (Collection $ids): bool => $ids->isNotEmpty());
        $failed
            ? $this->error('Integrity problems found. Fix the rows listed above.')
            : $this->info('No integrity problems found.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @return Collection<int, int|string> */
    private function ids(Collection $ids): Collection
    {
        return $ids->values();
    }

    /** @return Collection<int, int|string> */
    private function missingFiles(): Collection
    {
        $missing = collect();
        Media::query()->select(['id', 'disk', 'path'])->chunkById(200, function ($chunk) use ($missing): void {
            foreach ($chunk as $media) {
                if (! Storage::disk($media->disk)->exists($media->path)) {
                    $missing->push($media->getKey());
                }
            }
        });

        return $missing;
    }
}
