@php
    $releases = \Illuminate\Support\Facades\File::json(resource_path('.changes/changelog.json')) ?? [];
    unset($releases['unreleased']);
    uksort($releases, fn ($a, $b) => version_compare($b, $a));
@endphp

@foreach ($releases as $version => $release)
    <h2>{{ $version }} – {{ $release['name'] }}</h2>
    <p>{{ $release['date'] }}</p>

    {{-- Entries without a module first, then the entries of each module --}}
    @foreach ([$release, ...array_map(fn ($name, $module) => ['name' => $name, ...$module], array_keys($release['modules'] ?? []), $release['modules'] ?? [])] as $group)
        @unless ($loop->first)
            <h3>{{ $group['name'] }}</h3>
        @endunless

        @foreach ($group as $type => $entries)
            @if (is_array($entries) && $type !== 'modules' && $entries !== [])
                <h4>{{ ucfirst($type) }}</h4>
                <ul>
                    @foreach ($entries as $entry)
                        <li>{{ $entry['message'] }}</li>
                    @endforeach
                </ul>
            @endif
        @endforeach
    @endforeach
@endforeach
