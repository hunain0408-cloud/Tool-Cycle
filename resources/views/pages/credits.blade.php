@extends('layouts.app')
@section('title', 'Photo credits')
@section('content')
    <div class="mx-auto" style="max-width: 760px">
        <h1>Photo credits</h1>
        <p>Sample photos are used under open licences and have been resized. They show the type of tool, not the exact item.</p>
        <ul>
            @foreach (File::exists(database_path('data/credits.json')) ? File::json(database_path('data/credits.json')) : [] as $photo)
                <li><a href="{{ $photo['page'] }}" target="_blank" rel="noopener">{{ $photo['title'] }}</a> by {{ $photo['artist'] ?: 'unknown' }}, <a href="{{ $photo['lic_url'] }}" target="_blank" rel="noopener">{{ strtoupper($photo['lic']) }}</a></li>
            @endforeach
        </ul>
    </div>
@endsection
