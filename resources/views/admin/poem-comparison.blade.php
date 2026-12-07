@php
    $labels = [
        'title' => 'Titel',
        'slug' => 'Webadres',
        'chapter_id' => 'Hoofdstuk',
        'position' => 'Positie in de bundel',
        'verse' => 'Inspiratiebron',
        'body' => 'Gedichttekst',
        'image_path' => 'Afbeelding',
    ];
    $changes = array_filter($labels, fn ($field) => (string) $liveItem->$field !== (string) $item->$field, ARRAY_FILTER_USE_KEY);
@endphp
<section aria-labelledby="vergelijking">
    <h2 id="vergelijking">Wijzigingen in dit concept</h2>
    @forelse($changes as $field => $label)
        <h3>{{ $label }}</h3>
        <dl class="revision-comparison">
            @foreach(['Gepubliceerd' => $liveItem, 'Concept' => $item] as $version => $record)
                <div>
                    <dt>{{ $version }}</dt>
                    @if($field === 'image_path')
                        <dd>
                            @if($record->image_path)
                                <img class="preview-image" src="{{ route('media.show', $record->image_path) }}" alt="Afbeelding bij deze versie">
                            @else
                                Geen afbeelding
                            @endif
                        </dd>
                    @elseif($field === 'chapter_id')
                        <dd>{{ $parents[$record->chapter_id] ?? 'Hoofdstuk verwijderd' }}</dd>
                    @else
                        <dd class="lines">{{ $record->$field }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>
    @empty
        <p>Het concept komt overeen met de gepubliceerde versie.</p>
    @endforelse
</section>
