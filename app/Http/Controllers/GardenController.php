<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Poem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\View\View;
use XMLWriter;

class GardenController
{
    private function publicBundles(): Builder
    {
        return Bundle::published()->with([
            'chapters' => fn ($query) => $query->published(),
            'chapters.poems' => fn ($query) => $query->published(),
        ])->orderBy('position')->orderBy('id');
    }

    public function home(): View
    {
        $bundle = $this->publicBundles()->first();
        $poems = $bundle?->chapters->flatMap(fn ($chapter) => $chapter->poems->take(1))->take(3) ?? collect();

        return view('home', compact('bundle', 'poems'));
    }

    public function bundles(): View
    {
        return view('bundles', ['bundles' => $this->publicBundles()->get()]);
    }

    public function bundle(string $slug): View
    {
        return view('bundle', ['bundle' => $this->publicBundles()->where('slug', $slug)->firstOrFail()]);
    }

    public function poem(string $slug): View
    {
        $poem = Poem::published()->with('chapter.bundle')->where('slug', $slug)->firstOrFail();
        $siblings = Poem::published()->whereHas('chapter', fn ($q) => $q->where('bundle_id', $poem->chapter->bundle_id));
        $neighbour = function (string $direction) use ($poem, $siblings) {
            $operator = $direction === 'desc' ? '<' : '>';

            return (clone $siblings)->where(function ($query) use ($poem, $operator) {
                $query->where('position', $operator, $poem->position)
                    ->orWhere(fn ($tie) => $tie->where('position', $poem->position)->where('id', $operator, $poem->id));
            })->orderBy('position', $direction)->orderBy('id', $direction)->first();
        };

        return view('poem', ['poem' => $poem, 'previous' => $neighbour('desc'), 'next' => $neighbour('asc')]);
    }

    public function sitemap(): Response
    {
        $paths = ['/', '/bundels', '/over-de-auteur', '/contact', '/privacy'];
        foreach (['bundels' => Bundle::published(), 'gedichten' => Poem::published()] as $prefix => $query) {
            foreach ($query->orderBy('id')->pluck('slug') as $slug) {
                $paths[] = '/'.$prefix.'/'.rawurlencode($slug);
            }
        }
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNs(null, 'urlset', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($paths as $path) {
            $xml->startElement('url');
            $xml->writeElement('loc', rtrim(config('app.url'), '/').$path);
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
