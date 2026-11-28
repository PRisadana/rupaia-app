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
            <div class="d-inline-flex gap-2 my-4">
                <button class="d-inline-flex align-items-center btn btn-dark px-4 rounded-pill" type="button">
                    <a class="text-white nav-link" href="{{ route('profile.edit') }}">{{ __('Profile Setting') }}</a>
                </button>
                <button class="d-inline-flex align-items-center btn btn-outline-secondary px-4 rounded-pill" type="button">
                    <a class="text-dark nav-link" href="{{ route('content.create') }}">{{ __('Upload Content') }}</a>
                </button>
                <button class="d-inline-flex align-items-center btn btn-outline-secondary px-4 rounded-pill" type="button">
                    <a class="text-dark nav-link" href="{{ route('content.batch.create') }}">{{ __('Batch Upload') }}</a>
                </button>
            </div>
        </div>
    </div>

    @include('components.seller-nav', ['active' => 'content'])

    @include('components.list-filter', [
        'route' => route('content.index'),
        'placeholder' => 'Search title or description',
        'sorts' => \App\Models\Content::SORT_OPTIONS,
        'cardStyleToggle' => true,
    ])

    <div class="row my-4" id="contentGrid" data-view="default">

        <div class="row my-4">
            @foreach ($contents as $content)
                <div class="col-md-4 mb-4">
                    <div class="card">
                        <img src="{{ asset('storage/' . $content->path_low_res) }}" class="card-img-top"
                            alt="{{ $content->content_title }}">

                        <div class="card-body">
                            <h4 class="card-title">{{ $content->content_title }}</h4>
                            <p class="card-text">Description: {{ $content->content_description }}</p>
                            <p class="card-text">Folder: {{ $content->folder->folder_name }}</p>
                            <p class="card-text">Visibility Content: {{ $content->visibility }}</p>
                            <p class="card-text"> <strong>Rp {{ number_format($content->price, 0, ',', '.') }}</strong>
                            </p>
                            <p class="card-text">Sold: <strong>{{ $content->sold_count }}</strong> time(s)</p>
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
                                    <span class="badge text-bg-light border">{{ $tag->tag_name }}</span>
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

                                @if ($content->status === 'rejected')
                                    <div class="alert alert-danger py-2 px-3 mt-2 mb-0 small">
                                        <strong>Rejected Reason:</strong>
                                        <div>
                                            {{ $content->review_note ?? 'This content was rejected by admin.' }}
                                        </div>

                                        @if ($content->reviewed_at)
                                            <div class="text-muted mt-1">
                                                Reviewed at: {{ $content->reviewed_at->format('d M Y H:i') }}
                                            </div>
                                        @endif
                                    </div>
                                @endif
                            </p>

                            <div class="d-flex flex-row mb-2 my-3">
                                <a href="{{ route('content.download', $content) }}"
                                    class="btn btn-sm btn-outline-secondary mx-1" title="Download original file"><i
                                        class="fi fi-rr-download"></i></a>

                                <a href="{{ route('content.edit', $content) }}" class="btn btn-sm btn-secondary mx-1"><i
                                        class="fi fi-rr-edit"></i></a>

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
            <div class="my-2">
                {{ $contents->links() }}
            </div>
        </div>

        <style>
            #contentGrid[data-view="text-first"] .card {
                flex-direction: column-reverse;
            }

            #contentGrid[data-view="text-first"] .card-img-top {
                border-radius: 0 0 var(--bs-card-inner-border-radius) var(--bs-card-inner-border-radius);
            }
        </style>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const grid = document.getElementById('contentGrid');
                const buttons = document.querySelectorAll('[data-view-option]');
                const KEY = 'rupaia.contentView';

                function apply(view) {
                    grid.dataset.view = view;
                    buttons.forEach(b => b.classList.toggle('active', b.dataset.viewOption === view));
                }

                let saved = 'default';
                try {
                    saved = localStorage.getItem(KEY) || 'default';
                } catch (e) {}
                apply(saved === 'text-first' ? 'text-first' : 'default');

                buttons.forEach(b => b.addEventListener('click', function() {
                    apply(b.dataset.viewOption);
                    try {
                        localStorage.setItem(KEY, b.dataset.viewOption);
                    } catch (e) {}
                }));
            });
        </script>
    @endsection
