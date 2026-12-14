<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Content;
use App\Models\ContentRevision;
use App\Models\ContentTranslation;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ContentRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_author_translation_revision_editor_and_media_uploader_relations(): void
    {
        $author = User::query()->create([
            'name' => 'Content author',
            'email' => Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
        ]);

        $editor = User::query()->create([
            'name' => 'Content editor',
            'email' => Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
        ]);

        $content = Content::query()->create([
            'type' => 'page',
            'author_id' => $author->getKey(),
        ]);

        $translation = $content->translations()->create([
            'locale' => 'fa',
            'title' => 'صفحه آزمایشی',
            'slug' => 'relationship-test-page',
            'status' => 'draft',
        ]);

        $revision = $translation->revisions()->create([
            'editor_id' => $editor->getKey(),
            'snapshot' => ['title' => 'نسخه قبلی'],
        ]);

        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'media/relationship-test.jpg',
            'original_name' => 'relationship-test.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1024,
            'uploaded_by' => $editor->getKey(),
        ]);

        $this->assertTrue($content->author->is($author));
        $this->assertTrue($translation->content->is($content));
        $this->assertTrue($revision->translation->is($translation));
        $this->assertTrue($revision->editor->is($editor));
        $this->assertTrue($media->uploader->is($editor));
        $this->assertTrue($content->translations->contains('id', $translation->getKey()));
        $this->assertTrue($translation->revisions->contains('id', $revision->getKey()));
        $this->assertTrue($author->authoredContents->contains('id', $content->getKey()));
        $this->assertTrue($editor->editedContentRevisions->contains('id', $revision->getKey()));
        $this->assertTrue($editor->uploadedMedia->contains('id', $media->getKey()));
    }
}
