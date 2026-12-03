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
        <h1>Detail Folder {{ $currentFolder->folder_name }}</h1>
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ route('folder.index') }}" class="text-decoration-none text-dark">Folder</a>
                </li>
                @foreach ($breadcrumbs as $crumb)
                    <li class="breadcrumb-item {{ $loop->last ? 'active' : '' }}">
                        @if ($loop->last)
                            {{ $crumb->folder_name }}
                        @else
                            <a href="{{ route('detail.folder.show', $crumb) }}"
                                class="text-decoration-none text-dark">{{ $crumb->folder_name }}</a>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        <div class="d-inline-flex gap-2 my-2">
            <button class="d-inline-flex align-items-center btn btn-dark btn-sm px-4" type="button">
                <a href="{{ route('detail.folder.create', ['parent_id' => $currentFolder->id]) }}"
                    class="text-white nav-link">
                    Add Subfolder
                </a>
            </button>
            <button class="d-inline-flex align-items-center btn btn-outline-secondary btn-sm px-4" type="button">
                <a href="{{ route('content.detail.folder.create', ['parent_id' => $currentFolder->id]) }}"
                    class="text-dark nav-link">
                    Add Content
                </a>
            </button>
            <button class="d-inline-flex align-items-center btn btn-outline-secondary btn-sm px-4" type="button">
                <a href="{{ route('content.folder.batch.create', ['folder' => $currentFolder->id]) }}"
                    class="text-dark nav-link">
                    Batch Upload Content
                </a>
            </button>
        </div>

        @php $exportState = $export['state'] ?? 'none'; @endphp

        <div class="card card-body my-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>Download folder (ZIP)</strong>
                    <div class="small text-muted">
                        Original files of the contents directly in this folder. Subfolders are not included.
                    </div>
                    @if ($exportState === 'ready')
                        <div class="small">Last generated: {{ $export['generated_at']->format('d M Y H:i') }}</div>
                    @elseif ($exportState === 'processing')
                        <div class="small text-warning">Preparing your ZIP...</div>
                    @elseif ($exportState === 'failed')
                        <div class="small text-danger">The last attempt failed. Please try again.</div>
                    @endif
                </div>

                <div class="d-flex gap-2">
                    @if ($exportState === 'ready')
                        <a href="{{ route('folder.export.download', $currentFolder) }}" class="btn btn-dark">Download
                            ZIP</a>
                    @endif

                    @if ($exportState !== 'processing')
                        <form method="POST" action="{{ route('folder.export.request', $currentFolder) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-dark">
                                {{ $exportState === 'ready' ? 'Regenerate' : 'Prepare ZIP' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        @if ($exportState === 'processing')
            <script>
                setTimeout(function() {
                    window.location.reload();
                }, 8000);
            </script>
        @endif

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
                            <p class="card-text">Visibility subolder: {{ $folder->visibility }}</p>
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
                            <p class="card-text"> <strong>Rp
                                    {{ number_format($folder->bundle_price, 0, ',', '.') }}</strong>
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

                                {{-- @if ($content->status === 'pending_review')
                                    <div class="small text-muted mt-2">
                                        {{ $content->validation_reason }}
                                    </div>
                                @endif --}}
                            </p>
                            <div class="card">
                                <div></div>
                            </div>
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

                                        <select name="parent_id" id="move-folder-{{ $folder->id }}"
                                            class="form-select">
                                            <option value="">Root (main folder)</option>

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
                                            Chose folder destination.
                                        </div>
                                    </div>

                                </div>

                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Move</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row my-4">
            @foreach ($contents as $content)
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <img src="{{ asset('storage/' . $content->path_low_res) }}" class="card-img-top"
                            alt="{{ $content->content_title }}">

                        <div class="card-body">
                            <h5 class="card-title">{{ $content->content_title }}</h5>
                            <p class="card-text">Description: {{ $content->content_description }}</p>
                            <p class="card-text">Folder: {{ $content->folder->folder_name }}</p>
                            <p class="card-text">Visibility Content: {{ $content->visibility }}</p>
                            <p class="card-text"> <strong>Rp {{ number_format($content->price, 0, ',', '.') }}</strong>
                            <p class="card-text">Sold: <strong>{{ $content->sold_count }}</strong> time(s)</p>
                            </p>
                            <p class="card-text">
                                Sale Type:
                                @if ($content->sale_type === 'single_sale')
                                    <span class="badge bg-warning text-dark ">
                                        premium
                                    </span>
                                @else
                                    <span class="badge text-bg-light border">
                                        multi sale
                                    </span>
                                @endif
                            </p>
                            <p class="card-text">
                                Sale Status:
                                @if ($content->sale_status === 'available')
                                    <span class="badge bg-success">available</span>
                                @elseif ($content->sale_status === 'inactive')
                                    <span class="badge bg-dark">inactive</span>
                                @elseif ($content->sale_status === 'sold_out')
                                    <span class="badge bg-secondary">sold out</span>
                                @else
                                    <span class="badge bg-light text-dark border">{{ $content->sale_status }}</span>
                                @endif
                            </p>
                            <p class="card-text">
                                Tags:
                                @foreach ($content->tags as $tag)
                                    <span class="badge bg-secondary">{{ $tag->tag_name }}</span>
                                @endforeach
                            </p>
                            <p class="card-text">
                                Content License:
                                @if ($content->license_id)
                                    <span class="badge bg-info text-dark border">{{ $content->license->name }}</span>
                                @else
                                    <span class="badge bg-light text-dark border">N/A</span>
                                @endif
                            </p>
                            <p class="card-text">Status:
                                @if ($content->status === 'active')
                                    <span class="badge bg-success">active</span>
                                @elseif ($content->status === 'pending_review')
                                    <span class="badge bg-warning text-dark">pending review</span>
                                @elseif ($content->status === 'rejected')
                                    <span class="badge bg-danger">rejected</span>
                                @elseif ($content->status === 'banned')
                                    <span class="badge bg-dark">banned</span>
                                @else
                                    <span class="badge bg-secondary">N/A</span>
                                @endif

                                @if ($content->status === 'pending_review')
                                    <div class="small text-muted mt-2">
                                        {{ $content->validation_reason }}
                                    </div>
                                @endif
                            </p>

                            <div col-4>

                            </div>
                            <div class="card">
                                <div></div>
                            </div>
                            <div class="d-flex flex-row mb-2 my-3">
                                <a href="{{ route('content.download', $content) }}"
                                    class="btn btn-sm btn-outline-secondary mx-1" title="Download original file"><i
                                        class="fi fi-rr-download"></i></a>

                                <a href="{{ route('content.edit', $content) }}"
                                    class="btn btn-sm btn-outline-primary mx-1"><i class="fi fi-rr-edit"></i></a>

                                <button type="button" class="btn btn-sm btn-outline-dark mx-1" data-bs-toggle="modal"
                                    data-bs-target="#moveContentModal-{{ $content->id }}">
                                    <i class="fi fi-rr-move-to-folder-2"></i>
                                </button>

                                <form action="{{ route('content.destroy', $content) }}" method="POST"
                                    onsubmit="return confirm ('Are you sure for delete this content?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger mx-1"><i
                                            class="fi fi-rr-trash"></i></button>
                                </form>

                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal fade" id="moveContentModal-{{ $content->id }}" tabindex="-1"
                    aria-labelledby="moveContentModalLabel-{{ $content->id }}" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('content.move', $content) }}">
                                @csrf
                                @method('PUT')

                                <div class="alert alert-warning">
                                    <strong>Important:</strong>
                                    If this content is moved into a bundle folder, its license will automatically follow the
                                    bundle folder license.
                                    Single-sale content cannot be moved into a bundle folder.
                                </div>

                                <div class="modal-header">
                                    <h5 class="modal-title" id="moveContentModalLabel-{{ $content->id }}">
                                        Move: {{ $content->content_title }}
                                    </h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>

                                <div class="modal-body">
                                    {{-- Lokasi sekarang --}}
                                    <div class="mb-3">
                                        <label class="form-label">Now Location</label>
                                        <div class="small text-muted">
                                            @if ($content->folder)
                                                @php
                                                    $bc = collect();
                                                    $temp = $content->folder;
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
                                        <label for="move-folder-{{ $content->id }}" class="form-label">Move to
                                            folder</label>

                                        <select name="folder_id" id="move-folder-{{ $content->id }}"
                                            class="form-select">
                                            {{-- <option value="">Root (tanpa folder)</option> --}}

                                            @php
                                                $allFoldersForMove = auth()
                                                    ->user()
                                                    ->folders()
                                                    ->orderBy('folder_name')
                                                    ->get();

                                                $printTree = function ($folders, $parentId = null, $prefix = '') use (
                                                    &$printTree,
                                                    $content,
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
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary">Move</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        {{-- <div class="mt-4 d-flex justify-content-center">
            {{ $folders->links() }}
        </div> --}}
    @endsection
