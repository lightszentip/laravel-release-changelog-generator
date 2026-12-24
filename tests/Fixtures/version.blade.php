@php
    $version = \Illuminate\Support\Facades\File::json(resource_path('.version/version.json'));
@endphp

{{ $version['major'] }}.{{ $version['minor'] }}.{{ $version['patch'] }}
