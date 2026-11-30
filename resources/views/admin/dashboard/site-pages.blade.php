@extends('admin.layouts.app')

@section('content')
    <div class="admin-site-editor">
        @foreach ($sections as $section)
            <section aria-labelledby="editor-group-{{ $section['key'] }}">
                <h2 id="editor-group-{{ $section['key'] }}">{{ $section['label'] }}</h2>
                <div class="admin-editor-cards">
                    @foreach ($section['items'] as $editor)
                        <a class="admin-editor-card" href="{{ route('admin.resources.index', ['resource' => $editor['key']], false) }}">
                            <span class="admin-editor-icon"><x-admin.nav-icon :name="$editor['key']" /></span>
                            <span><strong>{{ $editor['label'] }}</strong><span>{{ $guidance[$editor['key']] ?? $editor['description'] }}</span></span>
                            <span class="admin-editor-arrow" aria-hidden="true">→</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
@endsection
