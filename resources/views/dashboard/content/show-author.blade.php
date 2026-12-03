@extends('layouts.main')

@section('content')
    @include('components.author-header', ['user' => $user, 'active' => 'portfolio'])

    <div class="container pb-5 my-4">
        @php
            $itemCount = $showcaseItems->count();
            $masonryClass = $itemCount < 4 ? 'masonry-gallery-few items-' . $itemCount : 'masonry-gallery';
        @endphp

        <div class="{{ $masonryClass }}">
            @forelse ($showcaseItems as $showcaseItem)
                <div class="masonry-item">
                    <a href="{{ route('authors.show.detail', $showcaseItem->id) }}" class="text-decoration-none">
                        <div class="content-clean-wrapper shadow-sm">
                            @php
                                $imagePath = $showcaseItem->custom_path ?? $showcaseItem->content?->path_low_res;
                            @endphp
                            <img src="{{ $imagePath ? asset('storage/' . $imagePath) : asset('aset/rupaia_logo.png') }}"
                                alt="{{ $showcaseItem->description ?? 'No caption available.' }}"
                                class="img-fluid w-100 content-clean-image" loading="lazy">
                        </div>
                    </a>
                </div>
            @empty
                <div class="w-100 text-center py-5" style="column-span: all;">
                    <p class="text-muted fs-4 mt-5">
                        There is no featured content available yet.
                    </p>
                </div>
            @endforelse
        </div>
    </div>
@endsection
