<?php

namespace Tests\Feature;

use App\Models\Bundle;
use App\Models\Chapter;
use App\Models\Poem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class GardenTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_edition_matches_source_in_database_and_html(): void
    {
        $this->seed();
        $source = json_decode(file_get_contents(database_path('data/gedichten.json')), true, flags: JSON_THROW_ON_ERROR);
        $poems = Poem::orderBy('position')->get();
        $this->assertCount(10, $poems);
        $this->assertSame([3, 4, 3], Chapter::orderBy('position')->withCount('poems')->pluck('poems_count')->all());
        foreach ($source as $index => $original) {
            $poem = $poems[$index];
            $this->assertSame([$original['title'], $original['verse'], $original['body']], [$poem->title, $poem->verse, $poem->body]);
            $this->assertSame(Str::slug($original['title']), $poem->slug);
            $response = $this->get(route('poem', $poem->slug));
            $response->assertOk()->assertSee($poem->title)->assertSee($poem->verse)->assertSee($poem->body);
            $document = new \DOMDocument;
            $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $this->assertSame($original['body'], $document->getElementById('poem-text')?->textContent);
            $response->assertViewHas('previous', fn ($previous) => $previous?->id === ($index > 0 ? $poems[$index - 1]->id : null));
            $response->assertViewHas('next', fn ($next) => $next?->id === ($index < 9 ? $poems[$index + 1]->id : null));
        }
    }

    public function test_seed_preserves_edited_records_and_changed_slugs(): void
    {
        $this->seed();
        $first = Poem::orderBy('position')->firstOrFail();
        $first->update(['slug' => 'gewijzigd', 'body' => "Mijn tekst\n\n", 'published_at' => null]);
        $this->seed();
        $this->assertSame(10, Poem::count());
        $this->assertSame("Mijn tekst\n\n", $first->fresh()->body);
        $this->assertNull($first->fresh()->published_at);
        $this->assertSame('gewijzigd', $first->fresh()->slug);
        $first->delete();
        $this->seed();
        $this->assertSame(9, Poem::count());
    }

    public function test_publication_includes_all_ancestors_and_time(): void
    {
        $this->seed();
        $poem = Poem::firstOrFail();
        $poem->update(['published_at' => now()->addDay()]);
        $this->get(route('poem', $poem->slug))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($poem->slug);
        $poem->update(['published_at' => now()]);
        $poem->chapter->update(['published_at' => null]);
        $this->get(route('poem', $poem->slug))->assertNotFound();
        $this->get(route('bundle', $poem->chapter->bundle->slug))->assertDontSee($poem->title);
        $poem->chapter->update(['published_at' => now()]);
        Bundle::query()->update(['published_at' => null]);
        $this->get(route('poem', $poem->slug))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee($poem->slug);
        $this->get('/')->assertOk()->assertDontSee($poem->title);
    }

    public function test_public_pages_and_private_dashboard(): void
    {
        $this->seed();
        foreach (['/', '/bundels', '/bundels/stadslicht', '/over-de-auteur', '/privacy', '/contact', '/sitemap.xml', '/robots.txt', '/up'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get('/admin')->assertRedirect();
        $this->get('/onbekend')->assertNotFound();
    }
}
