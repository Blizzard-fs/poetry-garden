<?php

namespace App\Http\Controllers;

use App\Models\Bundle;
use App\Models\Poem;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GardenAdminController
{
    private const SECTIONS = [
        'bundels' => ['table' => 'bundles', 'label' => 'Bundel', 'fields' => ['foreword', 'afterword'], 'image' => 'cover_path'],
        'hoofdstukken' => ['table' => 'chapters', 'label' => 'Hoofdstuk', 'fields' => [], 'parent' => ['bundle_id', 'bundles', 'Bundel']],
        'gedichten' => ['table' => 'poems', 'label' => 'Gedicht', 'fields' => ['verse', 'body'], 'parent' => ['chapter_id', 'chapters', 'Hoofdstuk'], 'image' => 'image_path'],
    ];

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email', 'max:254'], 'password' => ['required', 'string', 'max:1024']]);
        if (! Auth::attempt(['id' => 1] + $credentials)) {
            throw ValidationException::withMessages(['email' => 'Inloggen is niet gelukt. Controleer je gegevens.']);
        }
        $request->session()->regenerate();

        return redirect()->route('garden.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('garden.login');
    }

    public function index()
    {
        $sections = [];
        foreach (self::SECTIONS as $kind => $section) {
            $query = DB::table($section['table'])->select('id', 'title', 'position', 'published_at');
            if ($kind === 'gedichten') {
                $query->addSelect(['has_revision' => DB::table('poem_revisions')->selectRaw('1')->whereColumn('poem_id', 'poems.id')]);
            }
            $sections[$kind] = $query->orderBy('position')->orderBy('id')->get();
        }

        return view('admin.index', ['sections' => $sections, 'settings' => DB::table('site_settings')->pluck('value', 'key')]);
    }

    private function record(string $kind, int $id, bool $lock = false)
    {
        $table = self::SECTIONS[$kind]['table'];
        $query = DB::table($table)->where('id', $id);
        if ($kind === 'gedichten') {
            $query->leftJoin('poem_revisions', 'poem_id', '=', 'poems.id')
                ->select('poems.*', 'poem_revisions.version as revision_version', 'poem_revisions.changes as revision_changes');
        }

        return ($lock ? $query->lockForUpdate() : $query)->firstOrFail();
    }

    private function changes(object $record): array
    {
        return isset($record->revision_changes) ? json_decode($record->revision_changes, true, flags: JSON_THROW_ON_ERROR) : [];
    }

    private function effectiveItem(object $record): object
    {
        return (object) array_replace((array) $record, $this->changes($record));
    }

    private function revision(object $record): string
    {
        return hash('sha256', json_encode($record, JSON_THROW_ON_ERROR));
    }

    private function checkRevision(Request $request, object $record): void
    {
        abort_unless(hash_equals($this->revision($record), (string) $request->input('revision')), 409, 'Het item is intussen gewijzigd. Open het opnieuw.');
    }

    public function edit(string $kind, ?int $id = null)
    {
        $section = self::SECTIONS[$kind];
        $record = $id ? $this->record($kind, $id) : null;
        $hasRevision = isset($record->revision_version);
        $liveItem = $hasRevision ? $record : null;
        $item = $record ? $this->effectiveItem($record) : null;
        $parents = isset($section['parent']) ? DB::table($section['parent'][1])->orderBy('position')->orderBy('id')->pluck('title', 'id') : [];

        return view('admin.edit', compact('kind', 'section', 'item', 'parents', 'liveItem', 'hasRevision') + ['revision' => $record ? $this->revision($record) : '']);
    }

    public function save(Request $request, string $kind, ?int $id = null)
    {
        $section = self::SECTIONS[$kind];
        $table = $section['table'];
        $slug = (string) $request->string('slug');
        $request->merge(['slug' => Str::slug($slug !== '' ? $slug : (string) $request->string('title'))]);
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:190', Rule::unique($table, 'slug')->ignore($id)],
            'position' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
        foreach ($section['fields'] as $field) {
            $rules[$field] = ['required', 'string', $field === 'verse' ? 'max:255' : 'max:16000'];
        }
        if (isset($section['parent'])) {
            [$parent, $parentTable] = $section['parent'];
            $rules[$parent] = ['required', 'integer', Rule::exists($parentTable, 'id')];
        }
        if (isset($section['image'])) {
            $rules['image'] = ['nullable', 'file', 'max:2048', 'mimetypes:image/jpeg,image/png,image/webp', 'dimensions:max_width=4096,max_height=4096'];
        }
        $values = $request->validate($rules);
        unset($values['image']);
        $newFile = null;
        if (isset($section['image']) && $request->hasFile('image')) {
            $image = $request->file('image');
            $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$image->getMimeType()];
            $newFile = Str::uuid().'.'.$extension;
            abort_unless(Storage::disk('local')->putFileAs('garden-media', $image, $newFile), 503, 'Opslaan van de afbeelding is mislukt.');
            $values[$section['image']] = $newFile;
        }
        try {
            [$id, $status] = DB::transaction(function () use ($id, $kind, $request, $table, $values) {
                if ($id) {
                    $record = $this->record($kind, $id, true);
                    $this->checkRevision($request, $record);
                    if ($kind === 'gedichten' && ($record->published_at || $record->revision_version)) {
                        // Keep independent changes to the live reading order when the editor left position alone.
                        $changes = array_filter(array_replace($this->changes($record), $values),
                            fn ($value, $field) => (string) $record->$field !== (string) $value, ARRAY_FILTER_USE_BOTH);
                        if ($changes === []) {
                            DB::table('poem_revisions')->where('poem_id', $id)->delete();

                            return [$id, $record->published_at ? 'De tekst is gelijk aan de gepubliceerde versie.' : 'Concept opgeslagen.'];
                        }
                        DB::table('poem_revisions')->updateOrInsert(['poem_id' => $id], [
                            'version' => (string) Str::uuid(),
                            'changes' => json_encode((object) $changes, JSON_THROW_ON_ERROR),
                        ]);
                    } else {
                        DB::table($table)->where('id', $id)->update($values + ['published_at' => null, 'updated_at' => now()]);
                    }

                    return [$id, 'Concept opgeslagen.'];
                }

                return [DB::table($table)->insertGetId($values + ['created_at' => now(), 'updated_at' => now()]), 'Concept opgeslagen.'];
            });
        } catch (\Throwable $error) {
            if ($newFile) {
                Storage::disk('local')->delete('garden-media/'.$newFile);
            }
            if ($error instanceof QueryException && $error->getCode() === '23000') {
                throw ValidationException::withMessages(['slug' => 'Controleer het webadres en de gekozen bundel of het hoofdstuk.']);
            }
            throw $error;
        }

        return redirect()->route('garden.preview', [$kind, $id])->with('status', $status);
    }

    public function preview(Request $request, string $kind, int $id)
    {
        $record = $this->record($kind, $id);
        $revision = $this->revision($record);
        $item = $this->effectiveItem($record);
        $liveItem = isset($record->revision_version) ? $record : null;
        $parents = $liveItem ? DB::table('chapters')->whereIn('id', [$record->chapter_id, $item->chapter_id])->pluck('title', 'id') : [];
        $request->session()->put("garden.preview.$kind.$id", $revision);
        $children = match ($kind) {
            'bundels' => DB::table('chapters')->where('bundle_id', $id)->orderBy('position')->orderBy('id')->pluck('title'),
            'hoofdstukken' => DB::table('poems')->where('chapter_id', $id)->orderBy('position')->orderBy('id')->pluck('title'),
            default => [],
        };

        return view('admin.preview', compact('kind', 'item', 'revision', 'children', 'liveItem', 'parents') + ['section' => self::SECTIONS[$kind]]);
    }

    public function publish(Request $request, string $kind, int $id)
    {
        $request->validate(['confirm' => 'accepted', 'revision' => 'required|string']);
        DB::transaction(function () use ($request, $kind, $id) {
            $item = $this->record($kind, $id, true);
            $this->checkRevision($request, $item);
            abort_unless($request->session()->pull("garden.preview.$kind.$id") === $this->revision($item), 409, 'Bekijk eerst het actuele publicatievoorbeeld.');
            abort_if($kind === 'gedichten' && $item->published_at && ! $item->revision_version, 409, 'Er zijn geen wijzigingen om te publiceren.');
            $values = $this->changes($item);
            if (isset($item->revision_version)) {
                $proposed = $this->effectiveItem($item);
                if (! DB::table('chapters')->where('id', $proposed->chapter_id)->sharedLock()->first()) {
                    throw ValidationException::withMessages(['chapter_id' => 'Het gekozen hoofdstuk bestaat niet meer. Kies opnieuw.']);
                }
            }
            try {
                DB::table(self::SECTIONS[$kind]['table'])->where('id', $id)->update($values + [
                    'published_at' => $item->published_at ?? now(),
                    'updated_at' => now(),
                ]);
            } catch (UniqueConstraintViolationException $error) {
                throw ValidationException::withMessages(['slug' => 'Het gekozen webadres is inmiddels in gebruik. Kies een ander webadres.']);
            }
            if (isset($item->revision_version)) {
                DB::table('poem_revisions')->where('poem_id', $id)->delete();
            }
        });

        return redirect()->route('garden.index')->with('status', 'Publicatie opgeslagen. Een hoofdstuk of gedicht verschijnt zodra ook de bovenliggende delen openbaar zijn.');
    }

    public function withdraw(Request $request, string $kind, int $id)
    {
        DB::transaction(function () use ($request, $kind, $id) {
            $this->checkRevision($request, $this->record($kind, $id, true));
            DB::table(self::SECTIONS[$kind]['table'])->where('id', $id)->update(['published_at' => null, 'updated_at' => now()]);
        });

        return redirect()->route('garden.index')->with('status', 'De publicatie is ingetrokken.');
    }

    public function remove(Request $request, string $kind, int $id)
    {
        $request->validate(['confirm_delete' => 'accepted']);
        DB::transaction(function () use ($request, $kind, $id) {
            $item = $this->record($kind, $id, true);
            $this->checkRevision($request, $item);
            $children = match ($kind) {
                'bundels' => DB::table('chapters')->where('bundle_id', $id)->exists(),
                'hoofdstukken' => DB::table('poems')->where('chapter_id', $id)->exists(),
                default => false,
            };
            if ($item->published_at || $children) {
                throw ValidationException::withMessages(['confirm_delete' => 'Alleen een leeg concept kan worden verwijderd.']);
            }
            DB::table(self::SECTIONS[$kind]['table'])->where('id', $id)->delete();
        });

        return redirect()->route('garden.index')->with('status', 'Concept verwijderd.');
    }

    public function reorder(Request $request, int $id)
    {
        $request->validate(['rank' => 'required|integer|min:1|max:1000000']);
        DB::transaction(function () use ($request, $id) {
            $bundleId = DB::table('poems')->join('chapters', 'chapters.id', '=', 'poems.chapter_id')
                ->where('poems.id', $id)->value('chapters.bundle_id');
            abort_if($bundleId === null, 404);
            DB::table('bundles')->where('id', $bundleId)->lockForUpdate()->firstOrFail();
            $poems = DB::table('poems')->join('chapters', 'chapters.id', '=', 'poems.chapter_id')
                ->where('chapters.bundle_id', $bundleId)->select('poems.*')
                ->orderBy('poems.position')->orderBy('poems.id')->lockForUpdate()->get();
            $current = $poems->firstWhere('id', $id);
            abort_if($current === null, 409);
            $this->checkRevision($request, $this->record('gedichten', $id, true));
            $order = $poems->reject(fn ($poem) => $poem->id === $current->id)->values();
            $order->splice(min($request->integer('rank') - 1, $order->count()), 0, [$current]);
            foreach ($order as $index => $poem) {
                if ((int) $poem->position !== $index + 1) {
                    DB::table('poems')->where('id', $poem->id)->update(['position' => $index + 1, 'updated_at' => now()]);
                }
            }
        }, 3);

        return redirect()->route('garden.index')->with('status', 'De leesvolgorde van de bundel is opgeslagen.');
    }

    public function settings(Request $request)
    {
        $values = $request->validate([
            'brand' => 'required|string|max:70',
            'home_intro' => 'required|string|max:600',
            'instagram_url' => ['nullable', 'url:https', 'max:500'],
        ]);
        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                DB::table('site_settings')->upsert([['key' => $key, 'value' => $value ?? '', 'created_at' => now(), 'updated_at' => now()]], ['key'], ['value', 'updated_at']);
            }
        });

        return redirect()->route('garden.index')->with('status', 'Site-instellingen opgeslagen.');
    }

    public function media(Request $request, string $file)
    {
        $admin = (int) $request->user()?->getAuthIdentifier() === 1;
        $bundles = Bundle::query()->where('cover_path', $file);
        $poems = Poem::query()->where('image_path', $file);
        if (! $admin) {
            $bundles->published();
            $poems->published();
        }
        $draftImage = $admin && DB::table('poem_revisions')->where('changes->image_path', $file)->exists();
        abort_unless($bundles->exists() || $poems->exists() || $draftImage, 404);
        $path = Storage::disk('local')->path('garden-media/'.$file);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][pathinfo($file, PATHINFO_EXTENSION)],
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
