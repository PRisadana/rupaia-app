@php
    $count = $items->count();
    $masonryClass = $count < 4 ? 'masonry-gallery-few items-' . $count : 'masonry-gallery';
@endphp

<div class="{{ $masonryClass }}">
    @forelse ($items as $item)
        @php
            $bundleOnly = $item->folder && $item->folder->is_bundle && !$item->folder->allow_individual_sale;
        @endphp
        <div class="masonry-item">
            <a href="{{ route('content.detail', $item->id) }}" class="text-decoration-none">
                <div class="position-relative content-clean-wrapper shadow-sm overflow-hidden">
                    <img src="{{ asset('storage/' . $item->path_low_res) }}" alt="{{ $item->content_title }}"
                        class="img-fluid w-100 content-clean-image" loading="lazy">
                    @if ($bundleOnly)
                        <span class="badge bg-dark position-absolute top-0 end-0 m-2" style="z-index: 10;">Bundle
                            Only</span>
                    @elseif ($item->sale_type === 'single_sale')
                        <span class="badge bg-warning text-dark position-absolute top-0 end-0 m-2"
                            style="z-index: 10;">Premium</span>
                    @endif
                </div>
            </a>
        </div>
    @empty
        <div class="w-100 text-center py-5" style="column-span: all;">
            <p class="text-muted fs-5 mt-3">{{ $emptyText }}</p>
        </div>
    @endforelse
</div>
