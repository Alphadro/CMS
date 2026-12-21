<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Admin;

use App\Models\Media;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

final class MediaController extends Controller
{
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
        'audio/mpeg',
        'audio/mp3',
        'audio/wav',
        'audio/x-wav',
        'audio/wave',
        'audio/ogg',
        'audio/aac',
        'audio/mp4',
        'audio/x-m4a',
        'audio/flac',
        'video/mp4',
        'video/webm',
        'video/quicktime',
        'application/pdf',
    ];

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'mime_type' => ['sometimes', 'string', 'max:127'],
            'kind' => ['sometimes', Rule::in(['image', 'audio', 'video', 'document'])],
            'search' => ['sometimes', 'string', 'max:255'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Media::query()->latest('created_at');

        if (isset($filters['mime_type'])) {
            $query->where('mime_type', $filters['mime_type']);
        }

        if (isset($filters['kind'])) {
            $prefix = match ($filters['kind']) {
                'image' => 'image/',
                'audio' => 'audio/',
                'video' => 'video/',
                'document' => 'application/',
            };
            $query->where('mime_type', 'like', $prefix.'%');
            if ($filters['kind'] === 'document') {
                $query->where('mime_type', 'application/pdf');
            }
        }

        if (isset($filters['search'])) {
            $query->where('original_name', 'like', '%'.$filters['search'].'%');
        }

        $media = $query->paginate($filters['per_page'] ?? 20);

        return response()->json([
            'data' => $media->getCollection()->map(fn (Media $item) => $this->mediaData($item)),
            'meta' => [
                'current_page' => $media->currentPage(),
                'last_page' => $media->lastPage(),
                'per_page' => $media->perPage(),
                'total' => $media->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:102400', 'mimetypes:'.implode(',', self::ALLOWED_MIME_TYPES)],
        ]);

        $file = $data['file'];
        $disk = 'public';
        $path = $file->store('media/'.now()->format('Y/m'), $disk);

        if ($path === false) {
            return response()->json(['message' => 'The file could not be stored.'], 500);
        }

        try {
            $media = Media::query()->create([
                'disk' => $disk,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                'size' => $file->getSize(),
                'uploaded_by' => $request->user()->getKey(),
            ]);
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete($path);
            throw $exception;
        }

        return response()->json(['data' => $this->mediaData($media)], 201);
    }

    public function show(int $id): JsonResponse
    {
        $media = Media::query()->findOrFail($id);

        return response()->json(['data' => $this->mediaData($media)]);
    }

    public function destroy(int $id): JsonResponse
    {
        $result = DB::transaction(function () use ($id): string {
            $media = Media::query()->lockForUpdate()->findOrFail($id);

            $logoSetting = Setting::query()->where('key', 'public.logo_media_id')->first();
            if ($media->contents()->exists() || (int) ($logoSetting?->value ?? 0) === (int) $media->getKey()) {
                return 'attached';
            }

            $disk = Storage::disk($media->disk);
            if (! $disk->delete($media->path) && $disk->exists($media->path)) {
                return 'storage_failed';
            }

            $media->delete();

            return 'deleted';
        });

        if ($result === 'attached') {
            return response()->json([
                'message' => 'This media item is referenced by content or site settings and cannot be deleted.',
            ], 409);
        }

        if ($result === 'storage_failed') {
            return response()->json(['message' => 'The media file could not be deleted.'], 500);
        }

        return response()->json([], 204);
    }

    private function mediaData(Media $media): array
    {
        return [
            'id' => $media->getKey(),
            'url' => Storage::disk($media->disk)->url($media->path),
            'disk' => $media->disk,
            'path' => $media->path,
            'original_name' => $media->original_name,
            'mime_type' => $media->mime_type,
            'size' => $media->size,
            'uploaded_by' => $media->uploaded_by,
            'created_at' => $media->created_at?->toISOString(),
            'updated_at' => $media->updated_at?->toISOString(),
        ];
    }
}
