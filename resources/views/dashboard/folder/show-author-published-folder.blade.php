@extends('layouts.main')

@section('content')
    @include('components.author-header', ['user' => $user, 'active' => 'folders'])

    <div class="container pb-5 my-4">
        <div class="row">
            @forelse ($folders as $folder)
                <div class="col-6 col-md-4 col-lg-3 mb-4">
                    <a href="{{ route('folder.show', $folder) }}" class="text-decoration-none text-dark">
                        <div class="card h-100 shadow-sm">
                            <img src="{{ asset('storage/' . $folder->cover_path) }}" alt="{{ $folder->folder_name }}"
                                class="card-img-top" style="aspect-ratio: 4 / 3; object-fit: cover;" loading="lazy">
                            <div class="card-body">
                                <h6 class="card-title mb-2">{{ $folder->folder_name }}</h6>
                                <div class="d-flex flex-wrap gap-1">
                                    <span class="badge {{ $folder->is_bundle ? 'bg-dark' : 'bg-secondary' }}">
                                        {{ $folder->is_bundle ? 'Bundle' : 'Collection' }}
                                    </span>
                                    <span class="badge text-bg-light border">
                                        {{ \App\Models\Folder::IMAGE_TYPES[$folder->image_type] ?? 'Photo' }}
                                    </span>
                                </div>
                                @if ($folder->is_bundle && $folder->bundle_price)
                                    <div class="fw-bold mt-2">Rp {{ number_format($folder->bundle_price, 0, ',', '.') }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </a>
                </div>
            @empty
                <div class="w-100 text-center py-5">
                    <p class="text-muted fs-4 mt-5">There is no published folder yet.</p>
                </div>
            @endforelse
        </div>

        <div class="my-2">{{ $folders->links() }}</div>
    </div>
@endsection
