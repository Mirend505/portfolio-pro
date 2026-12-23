<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\DesignWork;
use App\Models\Graphic;
use App\Models\Media;
use App\Models\PersonalProfile;
use App\Models\Post;
use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_render_admin_module_pages(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $resources = ['projects', 'posts', 'services', 'design-works', 'categories', 'skills', 'skill-categories', 'tags'];

        $this->actingAs($administrator);

        foreach (['/admin', '/admin/profile', '/admin/settings', '/admin/media', '/admin/messages'] as $path) {
            $this->get($path)->assertOk();
        }

        foreach ($resources as $resource) {
            $this->get("/admin/content/{$resource}")->assertOk();
            $this->get("/admin/content/{$resource}/create")->assertOk();
        }
    }

    public function test_dashboard_metrics_and_recent_activity_reflect_persisted_records(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        Project::query()->create(['slug' => 'published-project', 'status' => 'published']);
        Project::query()->create(['slug' => 'second-published-project', 'status' => 'published']);
        Project::query()->create(['slug' => 'draft-project', 'status' => 'draft']);
        Post::query()->create(['slug' => 'draft-post-one', 'status' => 'draft']);
        Post::query()->create(['slug' => 'draft-post-two', 'status' => 'draft']);
        Service::query()->create(['slug' => 'draft-service', 'status' => 'draft']);
        DesignWork::query()->create(['slug' => 'draft-design', 'status' => 'draft']);
        ContactMessage::query()->create([
            'name' => 'Dashboard sender',
            'email' => 'dashboard@example.test',
            'subject' => 'Dashboard message',
            'message' => 'A persisted message.',
            'locale' => 'fr',
            'status' => 'new',
        ]);

        $response = $this->actingAs($administrator)->get('/admin');

        $response->assertOk()
            ->assertViewHas('stats', [
                'projects' => 3,
                'published_projects' => 2,
                'drafts' => 5,
                'design_works' => 1,
                'posts' => 2,
                'messages' => 1,
            ])
            ->assertSee('draft-project')
            ->assertSee('Dashboard message');
    }

    public function test_administrator_can_save_bilingual_profile_information(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->put('/admin/profile', [
                'full_name' => 'Portfolio Owner',
                'email' => 'owner@example.test',
                'availability_status' => 'available',
                'translations' => [
                    'fr' => ['headline' => 'Développeur full-stack'],
                    'en' => ['headline' => 'Full-stack developer'],
                ],
            ])
            ->assertRedirect();

        $profile = PersonalProfile::query()->firstOrFail();

        $this->assertSame('Portfolio Owner', $profile->full_name);
        $this->assertSame('Développeur full-stack', $profile->translated('fr', 'headline'));
        $this->assertSame('Full-stack developer', $profile->translated('en', 'headline'));
    }

    public function test_administrator_can_create_and_update_a_site_setting(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $this->actingAs($administrator);

        $this->post('/admin/settings', [
            'group' => 'contact',
            'key' => 'email',
            'value' => ['fr' => 'bonjour@example.test', 'en' => 'hello@example.test'],
        ])->assertRedirect();

        $setting = SiteSetting::query()->firstOrFail();
        $this->put("/admin/settings/{$setting->id}", [
            'group' => 'contact',
            'key' => 'email',
            'value' => ['fr' => 'contact@example.test', 'en' => 'contact@example.test'],
        ])->assertRedirect();

        $this->assertSame('contact@example.test', $setting->fresh()->value['fr']);
    }

    public function test_google_site_verification_setting_accepts_a_token_and_rejects_markup(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $this->actingAs($administrator)
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('SEO &amp; Google Search Console', false)
            ->assertSee('google_site_verification', false);

        $this->post('/admin/settings', [
            'group' => 'seo',
            'key' => 'google_site_verification',
            'value' => ['fr' => 'valid_token-123'],
        ])
            ->assertRedirect();

        $setting = SiteSetting::query()->where('key', 'google_site_verification')->firstOrFail();
        $this->post('/admin/settings', [
            'group' => 'seo',
            'key' => 'site_name',
            'value' => ['fr' => 'Portfolio personnel', 'en' => 'Portfolio Studio'],
        ])->assertRedirect();

        $this->get('/en')
            ->assertOk()
            ->assertSee('<meta name="google-site-verification" content="valid_token-123">', false)
            ->assertSee('<title>Full-Stack Developer &amp; Graphic Designer | Portfolio Studio</title>', false)
            ->assertSee('"name":"Portfolio Studio"', false);

        $this->put("/admin/settings/{$setting->id}", [
            'group' => 'seo',
            'key' => 'google_site_verification',
            'value' => ['fr' => '<script>alert(1)</script>'],
        ])->assertSessionHasErrors('value.fr');

        $this->assertSame('valid_token-123', $setting->fresh()->value['fr']);
    }

    public function test_non_administrator_cannot_save_google_site_verification_setting(): void
    {
        $administrator = User::factory()->create(['role' => 'editor']);

        $this->actingAs($administrator)
            ->post('/admin/settings', [
                'group' => 'seo',
                'key' => 'google_site_verification',
                'value' => ['fr' => 'valid_token-123'],
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('site_settings', ['key' => 'google_site_verification']);
    }

    public function test_administrator_can_update_a_contact_message_status(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $message = ContactMessage::query()->create([
            'name' => 'Test sender',
            'email' => 'sender@example.test',
            'message' => 'A test message.',
            'locale' => 'fr',
            'status' => 'new',
        ]);

        $this->actingAs($administrator)
            ->patch("/admin/messages/{$message->id}", ['status' => 'processed'])
            ->assertRedirect();

        $this->assertSame('processed', $message->fresh()->status);
    }

    public function test_administrator_can_upload_an_image_with_localized_alt_text(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->post('/admin/media', [
                'file' => UploadedFile::fake()->image('portfolio.png', 640, 480),
                'alt_text_fr' => 'Visuel de démonstration',
                'alt_text_en' => 'Demonstration visual',
            ])
            ->assertRedirect();

        $media = Media::query()->firstOrFail();

        Storage::disk('public')->assertExists($media->path);
        $this->assertSame(640, $media->width);
        $this->assertSame('image/webp', $media->mime_type);
        Storage::disk('public')->assertExists($media->variants['original']['path']);
        Storage::disk('public')->assertExists($media->variants['thumbnail']['path']);
        $this->assertSame('Visuel de démonstration', $media->translated('fr', 'alt_text'));
        $this->assertSame('Demonstration visual', $media->translated('en', 'alt_text'));
    }

    public function test_administrator_can_upload_multiple_images_with_individual_alt_texts(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->post('/admin/media', [
                'files' => [
                    UploadedFile::fake()->image('first.png', 800, 600),
                    UploadedFile::fake()->image('second.png', 640, 480),
                ],
                'alt_texts' => [
                    0 => ['fr' => 'Première image', 'en' => 'First image'],
                    1 => ['fr' => 'Deuxième image', 'en' => 'Second image'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success', '2 image(s) uploaded.');

        $media = Media::query()->orderBy('id')->get();

        $this->assertCount(2, $media);
        $this->assertSame('Première image', $media[0]->translated('fr', 'alt_text'));
        $this->assertSame('Second image', $media[1]->translated('en', 'alt_text'));
        Storage::disk('public')->assertExists($media[0]->path);
        Storage::disk('public')->assertExists($media[1]->path);
    }

    public function test_administrator_cannot_upload_more_than_three_images_at_once(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->post('/admin/media', [
                'files' => [
                    UploadedFile::fake()->image('one.png'),
                    UploadedFile::fake()->image('two.png'),
                    UploadedFile::fake()->image('three.png'),
                    UploadedFile::fake()->image('four.png'),
                ],
            ])
            ->assertSessionHasErrors('files');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_administrator_cannot_upload_a_non_image_file(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create(['role' => 'admin']);

        $this->actingAs($administrator)
            ->post('/admin/media', [
                'file' => UploadedFile::fake()->create('payload.txt', 2, 'text/plain'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('media', 0);
    }

    public function test_administrator_cannot_delete_media_attached_to_a_project(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'portfolio/cover.png',
            'original_name' => 'cover.png',
            'mime_type' => 'image/png',
            'size' => 100,
            'width' => 10,
            'height' => 10,
        ]);
        $project = Project::query()->create(['slug' => 'protected-project']);
        $project->media()->attach($media, ['role' => 'cover', 'sort_order' => 0]);

        $this->actingAs($administrator)
            ->delete("/admin/media/{$media->id}")
            ->assertSessionHasErrors('media');

        $this->assertModelExists($media);
    }

    public function test_administrator_can_delete_unreferenced_media_from_storage(): void
    {
        Storage::fake('public');
        $administrator = User::factory()->create(['role' => 'admin']);
        $path = 'portfolio/orphan.png';
        $thumbnailPath = 'portfolio/thumbnails/orphan.webp';
        $originalPath = 'portfolio/originals/orphan.png';
        Storage::disk('public')->put($path, 'image bytes');
        Storage::disk('public')->put($thumbnailPath, 'thumbnail bytes');
        Storage::disk('public')->put($originalPath, 'original bytes');
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => $path,
            'original_name' => 'orphan.png',
            'mime_type' => 'image/png',
            'size' => 11,
            'width' => 10,
            'height' => 10,
            'variants' => [
                'thumbnail' => ['path' => $thumbnailPath],
                'original' => ['path' => $originalPath],
            ],
        ]);

        $this->actingAs($administrator)
            ->delete("/admin/media/{$media->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing($thumbnailPath);
        Storage::disk('public')->assertMissing($originalPath);
    }

    public function test_selected_cover_media_is_associated_as_the_content_cover(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $firstMedia = Media::query()->create([
            'disk' => 'public',
            'path' => 'portfolio/first.webp',
            'original_name' => 'first.webp',
            'mime_type' => 'image/webp',
            'size' => 100,
            'width' => 10,
            'height' => 10,
        ]);
        $coverMedia = Media::query()->create([
            'disk' => 'public',
            'path' => 'portfolio/cover.webp',
            'original_name' => 'cover.webp',
            'mime_type' => 'image/webp',
            'size' => 100,
            'width' => 10,
            'height' => 10,
        ]);

        $this->actingAs($administrator)
            ->post('/admin/content/projects', [
                'status' => 'draft',
                'media_ids' => [$firstMedia->id, $coverMedia->id],
                'cover_media_id' => $coverMedia->id,
            ])
            ->assertRedirect();

        $project = Project::query()->firstOrFail();
        $this->assertSame('cover', $project->media()->whereKey($coverMedia->id)->firstOrFail()->pivot->role);
        $this->assertSame('gallery', $project->media()->whereKey($firstMedia->id)->firstOrFail()->pivot->role);
    }

    public function test_cover_media_must_be_in_the_selected_media_list(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $coverMedia = Media::query()->create([
            'disk' => 'public',
            'path' => 'portfolio/cover.webp',
            'original_name' => 'cover.webp',
            'mime_type' => 'image/webp',
            'size' => 100,
            'width' => 10,
            'height' => 10,
        ]);

        $this->actingAs($administrator)
            ->post('/admin/content/projects', [
                'status' => 'draft',
                'media_ids' => [],
                'cover_media_id' => $coverMedia->id,
            ])
            ->assertSessionHasErrors('cover_media_id');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_content_with_media_requires_an_explicit_cover_selection(): void
    {
        $administrator = User::factory()->create(['role' => 'admin']);
        $media = Media::query()->create([
            'disk' => 'public',
            'path' => 'portfolio/image.webp',
            'original_name' => 'image.webp',
            'mime_type' => 'image/webp',
            'size' => 100,
            'width' => 10,
            'height' => 10,
        ]);

        $this->actingAs($administrator)
            ->post('/admin/content/projects', [
                'status' => 'draft',
                'media_ids' => [$media->id],
            ])
            ->assertSessionHasErrors('cover_media_id');

        $this->assertDatabaseCount('projects', 0);
    }

    public function test_legacy_model_names_use_the_current_content_tables_and_relations(): void
    {
        $article = Article::query()->create(['slug' => 'legacy-post']);
        $article->translations()->create([
            'locale' => 'fr',
            'field' => 'title',
            'value' => 'Ancien article',
        ]);
        $graphic = Graphic::query()->create(['slug' => 'legacy-design']);
        $graphic->translations()->create([
            'locale' => 'fr',
            'field' => 'title',
            'value' => 'Ancienne creation',
        ]);
        Setting::query()->create([
            'group' => 'legacy',
            'key' => 'label',
            'value' => ['fr' => 'Ancienne valeur'],
        ]);

        $this->assertSame('Ancien article', Post::query()->findOrFail($article->id)->translated('fr', 'title'));
        $this->assertSame('Ancienne creation', DesignWork::query()->findOrFail($graphic->id)->translated('fr', 'title'));
        $setting = SiteSetting::query()->where('group', 'legacy')->firstOrFail();

        $this->assertSame('Ancienne valeur', $setting->value['fr']);
    }
}
