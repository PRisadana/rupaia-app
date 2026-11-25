@extends('layouts.main')

@section('content')
    <div class="container my-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>Something went wrong:</strong>
                <ul class="mb-0 mt-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        <div class="p-5 text-center bg-body-tertiary rounded-3">
            <img src="{{ Auth::user()->profile_photo_path ? asset('storage/' . Auth::user()->profile_photo_path) : asset('aset/rupaia_logo.png') }}"
                alt="Profile" class="rounded-circle" width="100" height="100" style="object-fit: cover;">
            <h1 class="text-body-emphasis my-3">{{ Auth::user()->name }}</h1>
            <p class="col-lg-8 mx-auto my-3 fs-5 text-muted">
                {{ Auth::user()->bio ?? 'This user has not set a bio yet.' }}
            </p>
            <div class="d-inline-flex gap-2 my-3">
                <button class="d-inline-flex align-items-center btn btn-dark px-4 rounded-pill" type="button">
                    <a class="text-white nav-link" href="{{ route('profile.edit') }}">{{ __('Profile Setting') }}</a>
                </button>
                <button class="d-inline-flex align-items-center btn btn-outline-secondary px-4 rounded-pill" type="button">
                    <a class="text-dark nav-link" href="{{ route('folder.create') }}">{{ __('Add Folder') }}</a>
                </button>
            </div>
        </div>
    </div>

    {{-- <ul class="nav nav-underline justify-content-center">
        <li class="nav-item">
            <a class="nav-link text-secondary" aria-current="page" href="{{ route('showcase.index') }}">Showcases</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-secondary" href="{{ route('content.index') }}">Contents</a>
        </li>
        <li class="nav-item">
            <a class="nav-link active" aria-current="page" href="{{ route('folder.index') }}">Folders</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-secondary" aria-current="page" href="{{ route('seller.report.index') }}">Reported
                Items</a>
        </li>
        <li class="nav-item">
            <a class="nav-link text-secondary" href="{{ route('seller.sales.index') }}">Sales</a>
        </li>
    </ul> --}}
    @include('components.seller-nav', ['active' => 'folder'])

    <div class="row my-4">
        @foreach ($folders as $folder)
            <div class="col-md-4 mb-4">
                <div class="card">
                    {{-- <img src="{{ asset('storage/' . $content->path_low_res) }}" class="card-img-top"
                        alt="{{ $content->content_title }}"> --}}

                    <div class="card-body">
                        <h5><a href="{{ route('detail.folder.show', $folder) }}"
                                class="card-title">{{ $folder->folder_name }}</a>
                        </h5>
                        <p class="card-text">Description: {{ $folder->folder_description }}</p>
                        <p class="card-text">Visibility Folder: {{ $folder->visibility }}</p>
                        <p class="card-text">
                            Is Bundle:
                            @if ($folder->is_bundle)
                                <span class="badge bg-success">Yes</span>
                            @else
                                <span class="badge bg-danger">No</span>
                            @endif
                        </p>
                        <p class="card-text">
                            Image Type:
                            <span
                                class="badge text-bg-light border">{{ \App\Models\Folder::IMAGE_TYPES[$folder->image_type] ?? 'Photo' }}</span>
                        </p>
                        <p class="card-text">
                            Allow Individual Sale:
                            @if ($folder->allow_individual_sale)
                                <span class="badge bg-success">Yes</span>
                            @else
                                <span class="badge bg-danger">No</span>
                            @endif
                        </p>
                        <p class="card-text">
                            Folder License:
                            @if ($folder->license_id)
                                <span class="badge bg-info text-dark border">{{ $folder->license->name }}</span>
                            @else
                                <span class="badge bg-light text-dark border">N/A</span>
                            @endif
                        </p>
                        <p class="card-text"> <strong>Rp {{ number_format($folder->bundle_price, 0, ',', '.') }}</strong>
                        </p>
                        @if ($folder->is_bundle)
                            <p class="card-text">Bundle sold: <strong>{{ $folder->sold_count }}</strong> time(s)</p>
                        @endif
                        <p class="card-text">Status:
                            @if ($folder->status === 'active')
                                <span class="badge bg-success">active</span>
                            @elseif ($folder->status === 'pending_review')
                                <span class="badge bg-warning text-dark">pending review</span>
                            @elseif ($folder->status === 'rejected')
                                <span class="badge bg-danger">rejected</span>
                            @elseif ($folder->status === 'banned')
                                <span class="badge bg-dark">banned</span>
                            @else
                                <span class="badge bg-secondary">N/A</span>
                            @endif

                            {{-- @if ($folder->status === 'pending_review')
                                <div class="small text-muted mt-2">
                                    {{ $folder->validation_reason }}
                                </div>
                            @endif --}}
                        </p>

                        <div class="d-flex flex-row mb-2 my-3">
                            <a href="{{ route('folder.edit', $folder) }}" class="btn btn-sm btn-secondary mx-1"><i
                                    class="fi fi-rr-edit"></i></a>

                            <button type="button" class="btn btn-sm btn-outline-dark mx-1" data-bs-toggle="modal"
                                data-bs-target="#moveFolderModal-{{ $folder->id }}">
                                <i class="fi fi-rr-move-to-folder-2"></i>
                            </button>

                            <form action="{{ route('folder.destroy', $folder) }} " method="POST"
                                onsubmit="return confirm ('Are you sure for delete this folder?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger mx-1"><i
                                        class="fi fi-rr-trash"></i></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="moveFolderModal-{{ $folder->id }}" tabindex="-1"
                aria-labelledby="moveFolderModalLabel-{{ $folder->id }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="{{ route('folder.move', $folder) }}">
                            @csrf
                            @method('PUT')

                            <div class="modal-header">
                                <h5 class="modal-title" id="moveFolderModalLabel-{{ $folder->id }}">
                                    Move: {{ $folder->folder_name }}
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>

                            <div class="modal-body">
                                {{-- Lokasi sekarang --}}
                                <div class="mb-3">
                                    <label class="form-label">Now Location</label>
                                    <div class="small text-muted">
                                        @if ($folder->parent)
                                            @php
                                                $bc = collect();
                                                $temp = $folder->parent;
                                                while ($temp) {
                                                    $bc->prepend($temp);
                                                    $temp = $temp->parent;
                                                }
                                            @endphp

                                            @foreach ($bc as $crumb)
                                                {{ $loop->first ? '' : ' / ' }}
                                                {{ $crumb->folder_name }}
                                            @endforeach
                                        @endif
                                    </div>
                                </div>

                                {{-- Folder tujuan --}}
                                <div class="mb-3">
                                    <label for="move-folder-{{ $folder->id }}" class="form-label">Move to
                                        folder</label>

                                    <select name="parent_id" id="move-folder-{{ $folder->id }}" class="form-select">
                                        {{-- <option value="">Root (jadikan folder utama)</option> --}}

                                        @php
                                            $allFoldersForMove = auth()
                                                ->user()
                                                ->folders()
                                                ->orderBy('folder_name')
                                                ->get();

                                            $printTree = function ($folders, $parentId = null, $prefix = '') use (
                                                &$printTree,
                                            ) {
                                                $children = $folders->where('parent_id', $parentId);
                                                foreach ($children as $f) {
                                                    // Jangan tampilkan folder tempat konten berada sekarang sebagai selected? boleh, tapi biasanya tetap boleh dipilih
                                                    echo '<option value="' .
                                                        $f->id .
                                                        '">' .
                                                        $prefix .
                                                        $f->folder_name .
                                                        '</option>';
                                                    $printTree($folders, $f->id, $prefix . '+ ');
                                                }
                                            };

                                            $printTree($allFoldersForMove, null, '');
                                        @endphp

                                    </select>
                                    <div class="form-text">
                                        Choose folder destination.
                                    </div>
                                </div>

                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Move</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="my-2">
        {{ $folders->links() }}
    </div>
@endsection
