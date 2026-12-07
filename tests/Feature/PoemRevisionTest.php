<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\Poem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PoemRevisionTest extends TestCase
{
    use RefreshDatabase;

    private User $editor;

    private Poem $poem;

    private string $path;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->editor = User::create(['name' => 'Editor', 'email' => 'editor@example.test', 'password' => 'test-only-password']);
        $this->poem = Poem::orderBy('position')->firstOrFail();
        $this->path = '/admin/gedichten/'.$this->poem->id;
        $this->actingAs($this->editor);
    }

    private function revision(): string
    {
        return $this->get($this->path)->assertOk()->viewData('revision');
    }

    private function changes(): array
    {
        return [
            'title' => 'Het uur van de duiven',
            'slug' => 'uur-van-de-duiven',
            'position' => 17,
            'chapter_id' => Chapter::where('id', '!=', $this->poem->chapter_id)->firstOrFail()->id,
            'verse' => 'Bij de fontein',
            'body' => "  De duiven wachten.\n\nHet water slaapt.\n",
        ];
    }

    public function test_readers_see_each_edition_only_after_its_publication(): void
    {
        Storage::fake('local');
        $changes = $this->changes();
        $oldUrl = route('poem', $this->poem->slug);
        $newUrl = route('poem', $changes['slug']);
        $bundleUrl = route('bundle', $this->poem->chapter->bundle->slug);
        $image = UploadedFile::fake()->createWithContent('duiven.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+nmS8AAAAASUVORK5CYII='));
        $this->post($this->path, $changes + ['revision' => $this->revision(), 'image' => $image])
            ->assertSessionHasNoErrors()->assertRedirect($this->path.'/voorbeeld');
        $this->get('/admin')->assertOk()->assertSee('Gepubliceerd · conceptversie');
        $preview = $this->get($this->path.'/voorbeeld')->assertOk()->assertSee($this->poem->body)->assertSee($changes['body']);
        $media = route('media.show', $preview->viewData('item')->image_path);
        $this->get($media)->assertOk();
        $this->post('/admin/uitloggen');

        $this->get($oldUrl)->assertOk()->assertSee($this->poem->body)->assertDontSee($changes['body']);
        $this->get($bundleUrl)->assertOk()->assertSee($this->poem->title)->assertDontSee($changes['title']);
        $this->get('/sitemap.xml')->assertOk()->assertSee($oldUrl)->assertDontSee($newUrl);
        $this->get($newUrl)->assertNotFound();
        $this->get($media)->assertNotFound();
        $this->get($this->path.'/voorbeeld')->assertRedirect('/admin/inloggen');
        $this->post($this->path.'/publiceren', ['revision' => $preview->viewData('revision'), 'confirm' => 1])->assertRedirect('/admin/inloggen');
        $this->assertSame($this->poem->getRawOriginal(), $this->poem->fresh()->getRawOriginal());

        $this->actingAs($this->editor);
        $revision = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $this->post($this->path.'/publiceren', ['revision' => $revision, 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->post('/admin/uitloggen');
        $this->get($newUrl)->assertOk()->assertSee($changes['body'])->assertSee($changes['verse'])->assertSee($media);
        $this->get($oldUrl)->assertNotFound();
        $this->get($media)->assertOk();
        $this->get('/sitemap.xml')->assertOk()->assertSee($newUrl)->assertDontSee($oldUrl);
        $this->assertDatabaseHas('poems', ['id' => $this->poem->id, 'published_at' => $this->poem->published_at] + $changes);
    }

    public function test_a_stale_editor_or_preview_cannot_overwrite_a_newer_revision(): void
    {
        $changes = $this->changes();
        $initial = $this->revision();
        $this->post($this->path, ['revision' => $initial] + $changes)->assertSessionHasNoErrors();
        $first = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $this->post($this->path, ['revision' => $initial, 'body' => 'Verouderd'] + $changes)->assertConflict();
        $this->post($this->path, ['revision' => $first, 'body' => 'Tweede versie'] + $changes)->assertSessionHasNoErrors();
        $latest = $this->revision();
        $this->post($this->path.'/publiceren', ['revision' => $first, 'confirm' => 1])->assertConflict();
        $this->post($this->path.'/publiceren', ['revision' => $latest, 'confirm' => 1])->assertConflict();
        $this->get(route('poem', $this->poem->slug))->assertOk()->assertSee($this->poem->body);
        $this->get($this->path.'/voorbeeld')->assertOk()->assertSee('Tweede versie')->assertDontSee('Verouderd');
        $this->post($this->path.'/publiceren', ['revision' => $latest, 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->assertSame('Tweede versie', $this->poem->fresh()->body);
    }

    public function test_slug_claimed_after_preview_keeps_both_versions_and_allows_withdrawal(): void
    {
        $changes = $this->changes();
        $this->post($this->path, ['revision' => $this->revision()] + $changes)->assertSessionHasNoErrors();
        $revision = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $this->post('/admin/gedichten/nieuw', ['title' => 'Een ander gedicht'] + $changes)->assertSessionHasNoErrors();
        $this->post($this->path.'/publiceren', ['revision' => $revision, 'confirm' => 1])->assertSessionHasErrors('slug');
        $this->get(route('poem', $this->poem->slug))->assertOk()->assertSee($this->poem->body);
        $this->assertSame($revision, $this->revision());
        $this->post($this->path.'/intrekken', ['revision' => $revision])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->get(route('poem', $this->poem->slug))->assertNotFound();
        $draft = $this->get($this->path)->assertOk()->viewData('item');
        $this->assertSame($changes['body'], $draft->body);
        $this->assertSame($changes['slug'], $draft->slug);
        $this->post($this->path, ['revision' => $this->revision(), 'slug' => 'eigen-webadres'] + $changes)->assertSessionHasNoErrors();
        $revision = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $this->post($this->path.'/publiceren', ['revision' => $revision, 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->get(route('poem', 'eigen-webadres'))->assertOk()->assertSee($changes['body']);
        $this->assertDatabaseHas('poems', ['slug' => $changes['slug'], 'title' => 'Een ander gedicht']);
    }

    public function test_a_text_revision_preserves_a_later_change_to_the_live_reading_order(): void
    {
        $fields = $this->poem->only(['title', 'slug', 'position', 'verse', 'chapter_id']);
        $this->post($this->path, ['revision' => $this->revision(), 'body' => 'Ander slot.'] + $fields)->assertSessionHasNoErrors();
        $beforeMove = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $this->post($this->path.'/volgorde', ['revision' => $beforeMove, 'rank' => 3])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->post($this->path.'/publiceren', ['revision' => $beforeMove, 'confirm' => 1])->assertConflict();
        $preview = $this->get($this->path.'/voorbeeld')->assertOk()->assertSee('Ander slot.');
        $this->assertSame(3, (int) $preview->viewData('item')->position);
        $this->post($this->path.'/publiceren', ['revision' => $preview->viewData('revision'), 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->assertDatabaseHas('poems', ['id' => $this->poem->id, 'position' => 3, 'body' => 'Ander slot.']);
    }

    public function test_moving_a_revision_into_a_private_chapter_respects_its_visibility(): void
    {
        $changes = $this->changes();
        $destination = Chapter::findOrFail($changes['chapter_id']);
        $destination->update(['published_at' => null]);
        $this->post($this->path, ['revision' => $this->revision()] + $changes)->assertSessionHasNoErrors();
        $this->get(route('poem', $this->poem->slug))->assertOk();
        $revision = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $this->post($this->path.'/publiceren', ['revision' => $revision, 'confirm' => 1])->assertSessionHasNoErrors()->assertRedirect('/admin');
        $this->get(route('poem', $changes['slug']))->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($changes['slug']);
        $destination->update(['published_at' => now()]);
        $this->get(route('poem', $changes['slug']))->assertOk()->assertSee($changes['body']);
    }

    public function test_restoring_the_published_text_removes_the_pending_revision(): void
    {
        $fields = $this->poem->only(['title', 'slug', 'position', 'verse', 'chapter_id', 'body']);
        $this->post($this->path, ['revision' => $this->revision(), 'body' => 'Tijdelijke tekst'] + $fields)->assertSessionHasNoErrors();
        $outdated = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $this->post($this->path, ['revision' => $outdated] + $fields)->assertSessionHasNoErrors();
        $this->get('/admin')->assertOk()->assertDontSee('Gepubliceerd · conceptversie');
        $this->post($this->path.'/publiceren', ['revision' => $outdated, 'confirm' => 1])->assertConflict();
        $this->assertSame($this->poem->getRawOriginal(), $this->poem->fresh()->getRawOriginal());
    }

    public function test_a_deleted_destination_chapter_preserves_the_publication_and_the_draft(): void
    {
        $destination = Chapter::create(['bundle_id' => $this->poem->chapter->bundle_id, 'title' => 'Leeg hoofdstuk', 'slug' => 'leeg-hoofdstuk']);
        $changes = ['chapter_id' => $destination->id] + $this->changes();
        $this->post($this->path, ['revision' => $this->revision()] + $changes)->assertSessionHasNoErrors();
        $revision = $this->get($this->path.'/voorbeeld')->assertOk()->viewData('revision');
        $destination->delete();
        $this->post($this->path.'/publiceren', ['revision' => $revision, 'confirm' => 1])->assertSessionHasErrors('chapter_id');
        $this->get(route('poem', $this->poem->slug))->assertOk()->assertSee($this->poem->body);
        $this->assertSame($changes['body'], $this->get($this->path)->assertOk()->viewData('item')->body);
    }

    public function test_validation_keeps_the_stale_forms_token_with_its_old_input(): void
    {
        $stale = $this->revision();
        $changes = $this->changes();
        $this->post($this->path, ['revision' => $stale] + $changes)->assertSessionHasNoErrors();
        $oldInput = ['revision' => $stale, 'body' => 'Nog in het oude tabblad.'] + $changes;
        $this->from($this->path)->post($this->path, ['position' => 0] + $oldInput)->assertSessionHasErrors('position')->assertRedirect($this->path);
        $form = $this->get($this->path)->assertOk()->assertSee($oldInput['body']);
        $document = new \DOMDocument;
        $document->loadHTML($form->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $token = (new \DOMXPath($document))->evaluate('string(//form[@enctype="multipart/form-data"]//input[@name="revision"]/@value)');
        $this->assertSame($stale, $token);
        $this->post($this->path, ['revision' => $token] + $oldInput)->assertConflict();
        $this->get($this->path.'/voorbeeld')->assertOk()->assertSee($changes['body'])->assertDontSee($oldInput['body']);
    }
}
