<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Application\Content\ContentPublicationService;
use App\Enums\UserRole;
use App\Models\Content;
use App\Models\ContentRevision;
use App\Models\ContentTranslation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

final class ContentPublicationServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_records_the_previous_draft_and_sets_publication_time(): void
    {
        $editor = $this->createEditor();
        $translation = $this->createTranslation($editor);

        $published = app(ContentPublicationService::class)->publish($translation, $editor);

        self::assertSame('published', $published->status);
        self::assertNotNull($published->published_at);
        self::assertSame(1, ContentRevision::query()->count());
        $revision = ContentRevision::query()->firstOrFail();
        self::assertSame($translation->id, $revision->translation_id);
        self::assertSame($editor->id, $revision->editor_id);
        self::assertSame([
            'locale' => 'fa',
            'title' => 'عنوان آزمایشی',
            'slug' => 'test-title',
            'excerpt' => 'خلاصه',
            'body' => 'متن',
            'status' => 'draft',
            'published_at' => null,
            'seo_title' => null,
            'seo_description' => null,
        ], $revision->snapshot);
    }

    public function test_unpersisted_editor_cannot_change_publication_state(): void
    {
        $author = $this->createEditor();
        $translation = $this->createTranslation($author);
        $unpersistedEditor = new User();

        try {
            app(ContentPublicationService::class)->publish($translation, $unpersistedEditor);
            self::fail('Publishing with an unpersisted editor must be rejected.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('A persisted editor is required to change publication state.', $exception->getMessage());
        }

        self::assertSame('draft', $translation->fresh()->status);
        self::assertSame(0, ContentRevision::query()->count());
    }

    public function test_unpublishing_records_the_published_state_then_returns_translation_to_draft(): void
    {
        $editor = $this->createEditor();
        $translation = $this->createTranslation($editor);
        $service = app(ContentPublicationService::class);
        $service->publish($translation, $editor);

        $draft = $service->unpublish($translation->fresh(), $editor);

        self::assertSame('draft', $draft->status);
        self::assertNull($draft->published_at);
        self::assertSame(2, ContentRevision::query()->count());

        $revisions = ContentRevision::query()->orderBy('id')->get();
        self::assertSame('draft', $revisions[0]->snapshot['status']);
        self::assertSame('published', $revisions[1]->snapshot['status']);
        self::assertNotNull($revisions[1]->snapshot['published_at']);
    }

    public function test_repeated_publish_or_unpublish_does_not_create_duplicate_revisions(): void
    {
        $editor = $this->createEditor();
        $translation = $this->createTranslation($editor);
        $service = app(ContentPublicationService::class);

        $service->publish($translation, $editor);
        $service->publish($translation->fresh(), $editor);
        $service->unpublish($translation->fresh(), $editor);
        $service->unpublish($translation->fresh(), $editor);

        self::assertSame(2, ContentRevision::query()->count());
    }

    private function createEditor(): User
    {
        return User::query()->create([
            'name' => 'Editor',
            'email' => 'editor-' . uniqid() . '@example.org',
            'password' => 'StrongPassword123',
            'role' => UserRole::OrganizationManager,
            'is_active' => true,
        ]);
    }

    private function createTranslation(User $author): ContentTranslation
    {
        $content = Content::query()->create([
            'type' => 'page',
            'author_id' => $author->id,
        ]);

        return ContentTranslation::query()->create([
            'content_id' => $content->id,
            'locale' => 'fa',
            'title' => 'عنوان آزمایشی',
            'slug' => 'test-title',
            'excerpt' => 'خلاصه',
            'body' => 'متن',
            'status' => 'draft',
        ]);
    }
}
