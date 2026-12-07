<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Media;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ApplicationMediaApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\CmsRoleSeeder::class);
    }

    public function test_application_media_is_saved_ordered_and_exposed_publicly_only_when_published(): void
    {
        $author = $this->author();
        $icon = $this->media($author, 'icon.png', 'image/png');
        $shotA = $this->media($author, 'a.png', 'image/png');
        $shotB = $this->media($author, 'b.png', 'image/png');
        $pdf = $this->media($author, 'prayer.pdf', 'application/pdf');
        $audio = $this->media($author, 'reciter.mp3', 'audio/mpeg');

        $created = $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa',
            'title' => 'دعای کمیل',
            'slug' => 'komeil',
            'media' => [
                ['media_id' => $shotB->id, 'role' => 'screenshot', 'position' => 2],
                ['media_id' => $icon->id, 'role' => 'icon'],
                ['media_id' => $shotA->id, 'role' => 'screenshot', 'position' => 1],
                ['media_id' => $pdf->id, 'role' => 'prayer_pdf'],
                ['media_id' => $audio->id, 'role' => 'audio'],
            ],
        ])->assertCreated()->assertJsonCount(5, 'data.media');

        $roles = collect($created->json('data.media'))->pluck('role')->all();
        $this->assertEqualsCanonicalizing(['icon', 'screenshot', 'screenshot', 'prayer_pdf', 'audio'], $roles);

        // Draft applications are never public.
        $this->getJson('/api/v1/public/applications/komeil?locale=fa')->assertNotFound();

        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$created->json('data.id'), [
            'locale' => 'fa',
            'status' => 'published',
        ])->assertOk();

        $this->getJson('/api/v1/public/applications/komeil?locale=fa')
            ->assertOk()
            ->assertJsonPath('data.icon.id', $icon->id)
            ->assertJsonCount(2, 'data.screenshots')
            ->assertJsonPath('data.screenshots.0.id', $shotA->id)
            ->assertJsonPath('data.screenshots.1.id', $shotB->id)
            ->assertJsonPath('data.prayer_pdfs.0.id', $pdf->id)
            ->assertJsonPath('data.audio.0.id', $audio->id);

        $this->getJson('/api/v1/public/applications?locale=fa')
            ->assertOk()
            ->assertJsonPath('data.0.icon.id', $icon->id);
    }

    public function test_media_must_match_its_role_and_only_one_icon_is_allowed(): void
    {
        $author = $this->author();
        $image = $this->media($author, 'x.png', 'image/png');
        $other = $this->media($author, 'y.png', 'image/png');
        $pdf = $this->media($author, 'p.pdf', 'application/pdf');

        $base = ['locale' => 'fa', 'title' => 'اپ', 'slug' => 'app-one'];

        $this->actingAs($author)->postJson('/api/v1/admin/applications', $base + [
            'media' => [['media_id' => $pdf->id, 'role' => 'icon']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['media.0.role']);

        $this->actingAs($author)->postJson('/api/v1/admin/applications', $base + [
            'media' => [['media_id' => $image->id, 'role' => 'audio']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['media.0.role']);

        $this->actingAs($author)->postJson('/api/v1/admin/applications', $base + [
            'media' => [
                ['media_id' => $image->id, 'role' => 'icon'],
                ['media_id' => $other->id, 'role' => 'icon'],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['media']);

        $this->actingAs($author)->postJson('/api/v1/admin/applications', $base + [
            'media' => [
                ['media_id' => $image->id, 'role' => 'screenshot'],
                ['media_id' => $image->id, 'role' => 'screenshot'],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['media.1.media_id']);

        $this->actingAs($author)->postJson('/api/v1/admin/applications', $base + [
            'media' => [['media_id' => 999999, 'role' => 'icon']],
        ])->assertUnprocessable()->assertJsonValidationErrors(['media.0.media_id']);

        $this->assertDatabaseCount('applications', 0);
    }

    public function test_updates_replace_media_only_when_the_media_key_is_sent(): void
    {
        $author = $this->author();
        $icon = $this->media($author, 'icon.png', 'image/png');
        $shot = $this->media($author, 's.png', 'image/png');

        $id = $this->actingAs($author)->postJson('/api/v1/admin/applications', [
            'locale' => 'fa', 'title' => 'اپ', 'slug' => 'app-two',
            'media' => [
                ['media_id' => $icon->id, 'role' => 'icon'],
                ['media_id' => $shot->id, 'role' => 'screenshot'],
            ],
        ])->assertCreated()->json('data.id');

        // No `media` key: attachments stay untouched.
        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, [
            'locale' => 'fa', 'version' => '2.0.0',
        ])->assertOk()->assertJsonCount(2, 'data.media');

        // Replacing with a new list.
        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, [
            'locale' => 'fa',
            'media' => [['media_id' => $shot->id, 'role' => 'screenshot']],
        ])->assertOk()->assertJsonCount(1, 'data.media')->assertJsonPath('data.media.0.role', 'screenshot');

        // Empty list clears the application's media.
        $this->actingAs($author)->patchJson('/api/v1/admin/applications/'.$id, [
            'locale' => 'fa', 'media' => [],
        ])->assertOk()->assertJsonCount(0, 'data.media');

        // Files themselves stay in the library after being detached.
        $this->assertDatabaseHas('media', ['id' => $icon->id]);
    }

    private function author(): User
    {
        return $this->userWithRole(UserRole::Author);
    }

    private function media(User $uploader, string $name, string $mime): Media
    {
        return Media::query()->create([
            'disk' => 'public',
            'path' => 'tests/'.Str::uuid().'-'.$name,
            'original_name' => $name,
            'mime_type' => $mime,
            'size' => 1024,
            'uploaded_by' => $uploader->getKey(),
        ]);
    }

    private function userWithRole(UserRole $role): User
    {
        $user = User::query()->create([
            'name' => $role->value,
            'email' => Str::lower($role->value).'-'.Str::uuid().'@example.org',
            'password' => 'ValidPassword123',
            'role' => $role,
            'is_active' => true,
        ]);

        $user->roles()->attach(
            Role::query()->where('normalized_name', mb_strtoupper($role->value))->firstOrFail(),
        );

        return $user;
    }
}
