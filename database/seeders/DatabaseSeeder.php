<?php

namespace Database\Seeders;

use App\Models\Bundle;
use App\Models\Chapter;
use App\Models\Poem;
use App\Models\SiteSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $source = file_get_contents(database_path('data/gedichten.json'));
        $poems = json_decode($source, true, flags: JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($poems) {
            if (! DB::table('seed_history')->insertOrIgnore(['edition' => 'first-edition', 'imported_at' => now()])) {
                return;
            }
            $bundle = Bundle::firstOrCreate(['source_key' => 'first-edition'], [
                'title' => 'Stadslicht',
                'slug' => 'stadslicht',
                'foreword' => 'Deze fictieve bundel volgt een dag in de stad.',
                'afterword' => 'De lichten doven. De volgende tram rijdt morgen.',
                'position' => 1, 'published_at' => now(),
            ]);
            $chapters = [];
            foreach (['Ochtend', 'Middag', 'Avond'] as $index => $title) {
                $chapters[] = Chapter::firstOrCreate(['source_key' => 'first-chapter-'.($index + 1)], [
                    'title' => $title, 'slug' => Str::slug($title), 'bundle_id' => $bundle->id,
                    'position' => $index + 1, 'published_at' => now(),
                ]);
            }
            foreach ($poems as $index => $poem) {
                Poem::firstOrCreate(['source_key' => 'first-poem-'.$poem['id']], [
                    'chapter_id' => $chapters[$index < 3 ? 0 : ($index < 7 ? 1 : 2)]->id,
                    'title' => $poem['title'], 'slug' => Str::slug($poem['title']), 'verse' => $poem['verse'],
                    'body' => $poem['body'], 'position' => $index + 1, 'published_at' => now(),
                ]);
            }
            foreach (['brand' => 'Stadslicht', 'home_intro' => 'Tien fictieve gedichten over het leven op straat.', 'instagram_url' => ''] as $key => $value) {
                SiteSetting::firstOrCreate(['key' => $key], ['value' => $value]);
            }
        });
    }
}
