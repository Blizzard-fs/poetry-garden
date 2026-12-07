<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Chapter;
use App\Models\Poem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GardenAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Test', 'email' => 'editor@example.test', 'password' => 'test-only-password']);
    }

    public function test_dashboard_and_write_routes_require_the_single_administrator(): void
    {
        $this->get('/admin')->assertRedirect('/admin/inloggen');
        $this->post('/admin/bundels/nieuw', [])->assertRedirect('/admin/inloggen');
        $this->admin();
        $other = User::create(['name' => 'Ander', 'email' => 'ander@example.test', 'password' => 'test-only-other']);
        $this->actingAs($other)->post('/admin/instellingen', [])->assertRedirect('/admin/inloggen');
        $this->assertDatabaseCount('bundles', 0);
    }

    public function test_login_dashboard_and_logout(): void
    {
        $user = $this->admin();
        $this->get('/admin/inloggen')->assertOk();
        $this->post('/admin/inloggen', ['email' => $user->email, 'password' => 'incorrect'])->assertSessionHasErrors('email');
        $this->post('/admin/inloggen', ['email' => $user->email, 'password' => 'test-only-password'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('De redactie');
        $this->post('/admin/uitloggen')->assertRedirect('/admin/inloggen');
        $this->assertGuest();
    }

    public function test_cli_creates_a_single_administrator_and_refuses_a_second(): void
    {
        $password = 'only-a-test-password';
        $this->artisan('garden:admin')
            ->expectsQuestion('E-mailadres', 'editor@example.test')
            ->expectsQuestion('Wachtwoord (minimaal 14 tekens, maximaal 72 bytes)', $password)
            ->expectsQuestion('Herhaal het wachtwoord', $password)
            ->assertSuccessful();
        $this->assertTrue(Hash::check($password, User::sole()->password));
        $this->artisan('garden:admin')->assertExitCode(1);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_failed_logins_are_rate_limited(): void
    {
        $credentials = ['email' => 'unknown@example.test', 'password' => 'incorrect'];
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/admin/inloggen', $credentials)->assertSessionHasErrors('email');
        }
        $this->post('/admin/inloggen', $credentials)->assertTooManyRequests();
    }

    public function test_draft_creation_changes_preview_publication_and_removal(): void
    {
        $this->actingAs($this->admin());
        $this->get('/admin/bundels/nieuw')->assertOk();
        $this->post('/admin/bundels/nieuw', ['title' => 'Eén bundel', 'position' => 1, 'foreword' => 'Voor', 'afterword' => 'Na'])->assertSessionHasNoErrors();
        $bundle = Bundle::sole();
        $this->assertSame('een-bundel', $bundle->slug);
        $this->post('/admin/hoofdstukken/nieuw', ['title' => 'Eerste', 'position' => 1, 'bundle_id' => $bundle->id])->assertSessionHasNoErrors();
        $chapter = Chapter::sole();
        $content = ['title' => 'Nieuwe tekst', 'position' => 2, 'chapter_id' => $chapter->id, 'body' => "Eerste.\n\nTweede! 💖", 'verse' => 'Psalm 1'];
        $this->post('/admin/gedichten/nieuw', $content)->assertSessionHasNoErrors();
        $poem = Poem::sole();
        $this->assertSame($content['body'], $poem->body);
        $this->assertNull($poem->published_at);
        $path = '/admin/gedichten/'.$poem->id;
        $revision = $this->get($path)->assertOk()->viewData('revision');
        $this->post($path.'/publiceren', ['revision' => $revision, 'confirm' => '1'])->assertConflict();
        $this->get($path.'/voorbeeld')->assertOk()->assertSee($content['body']);
        $this->post($path.'/publiceren', ['revision' => $revision, 'confirm' => '1'])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->assertNotNull($poem->refresh()->published_at);
        $this->post($path, ['revision' => $revision] + $content)->assertConflict();
        $revision = $this->get($path)->viewData('revision');
        $this->post($path, ['revision' => $revision, 'position' => 5] + $content)->assertSessionHasNoErrors();
        $this->assertSame(5, $poem->refresh()->position);
        $this->assertNull($poem->published_at);
        $this->post($path.'/verwijderen', ['confirm_delete' => 1, 'revision' => $this->get($path)->viewData('revision')])->assertRedirect('/admin');
        $this->assertDatabaseMissing('poems', ['id' => $poem->id]);
    }

    public function test_only_valid_images_can_be_uploaded_and_draft_media_remains_private(): void
    {
        Storage::fake('local');
        $this->actingAs($this->admin());
        $fields = ['title' => 'Omslag', 'position' => 1, 'foreword' => 'Voor', 'afterword' => 'Na'];
        $this->post('/admin/bundels/nieuw', $fields + ['image' => UploadedFile::fake()->createWithContent('beeld.png', 'geen afbeelding')])->assertSessionHasErrors('image');
        $image = UploadedFile::fake()->createWithContent('beeld.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+nmS8AAAAASUVORK5CYII='));
        $this->post('/admin/bundels/nieuw', $fields + ['image' => $image])->assertSessionHasNoErrors();
        $bundle = Bundle::sole();
        $url = '/afbeeldingen/'.$bundle->cover_path;
        $this->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post('/admin/uitloggen');
        $this->get($url)->assertNotFound();
        $bundle->update(['published_at' => now()]);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_settings_validate_external_links_and_preserve_copy(): void
    {
        $this->actingAs($this->admin());
        $settings = ['brand' => 'Redactie', 'home_intro' => 'Een tuin vol woorden'];
        $this->post('/admin/instellingen', $settings + ['instagram_url' => 'javascript:void(0)'])->assertSessionHasErrors('instagram_url');
        $this->post('/admin/instellingen', $settings + ['instagram_url' => 'https://example.test/poetry-garden'])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->assertDatabaseHas('site_settings', ['key' => 'home_intro', 'value' => $settings['home_intro']]);
    }

    public function test_reordering_shifts_siblings_while_preserving_publication(): void
    {
        $this->actingAs($this->admin());
        $bundle = Bundle::create(['title' => 'Test', 'slug' => 'bundel']);
        $chapter = Chapter::create(['title' => 'Test', 'slug' => 'hoofdstuk', 'bundle_id' => $bundle->id]);
        foreach (['een', 'twee', 'drie'] as $index => $slug) {
            $poem = Poem::create(['title' => $slug, 'slug' => $slug, 'chapter_id' => $chapter->id, 'body' => $slug, 'position' => $index + 1, 'published_at' => now()]);
        }
        $path = '/admin/gedichten/'.$poem->id;
        $this->post($path.'/volgorde', ['rank' => 1, 'revision' => $this->get($path)->viewData('revision')])->assertRedirect('/admin');
        $this->assertSame(['drie', 'een', 'twee'], Poem::orderBy('position')->pluck('slug')->all());
        $this->assertNotNull($poem->refresh()->published_at);
    }
}
