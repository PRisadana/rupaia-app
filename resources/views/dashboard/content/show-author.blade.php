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

{{-- <style>
    /* --- CSS Masonry Gallery --- */
    .masonry-gallery,
    .masonry-gallery-few {
        column-gap: 1.25rem;
        column-fill: balance;
        width: 100%;
    }

    .masonry-gallery {
        column-count: 2;
    }

    .masonry-gallery-few {
        column-count: 2;
    }

    @media (min-width: 768px) {
        .masonry-gallery {
            column-count: 3;
        }

        .masonry-gallery-few.items-2 {
            column-count: 2;
        }

        .masonry-gallery-few.items-3 {
            column-count: 3;
        }
    }

    @media (min-width: 992px) {
        .masonry-gallery {
            column-count: 4;
        }

        .masonry-gallery-few.items-1 {
            column-count: 1;
            max-width: 400px;
            margin: 0 auto;
        }

        .masonry-gallery-few.items-2 {
            column-count: 2;
            max-width: 800px;
            margin: 0 auto;
        }

        .masonry-gallery-few.items-3 {
            column-count: 3;
            max-width: 1100px;
            margin: 0 auto;
        }
    }

    .masonry-item {
        break-inside: avoid;
        -webkit-column-break-inside: avoid;
        page-break-inside: avoid;
        margin-bottom: 1.25rem;
        display: block;
        width: 100%;
    }

    /* --- Efek Hover & Wrapper --- */
    .content-clean-wrapper {
        overflow: hidden;
        border-radius: 0.75rem;
        background: #f8f9fa;
        display: block;
    }

    .content-clean-image {
        display: block;
        width: 100%;
        height: auto;
        transition: transform 0.35s ease;
    }

    .content-clean-wrapper:hover .content-clean-image {
        transform: scale(1.05);
    }
</style> --}}
