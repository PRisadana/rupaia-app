@extends('layouts.main')

@section('content')
    <div class="container my-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <h1 class="h3 text-center mb-3">Archive</h1>
    </div>

    @include('components.seller-nav', ['active' => 'archive'])

    @php
        $printTree = function ($folders, $parentId = null, $prefix = '', $selectedId = null) use (&$printTree) {
            foreach ($folders->where('parent_id', $parentId) as $f) {
                echo '<option value="' .
                    $f->id .
                    '"' .
                    ($f->id === $selectedId ? ' selected' : '') .
                    '>' .
                    $prefix .
                    e($f->folder_name) .
                    '</option>';
                $printTree($folders, $f->id, $prefix . '+ ', $selectedId);
            }
        };
    @endphp

    <div class="alert alert-info">
        @if ($purgeEnabled)
            Purchased contents you delete are kept here until every buyer's download period has ended, then their
            files are permanently deleted. You can restore them before that time, except premium contents that have
            been sold.
        @else
            Purchased contents you delete are kept here. You can restore them, except premium contents that have
            been sold.
        @endif
    </div>

    <div class="row my-4">
        @forelse ($contents as $content)
            <div class="col-md-4 mb-4">
                <div class="card h-100">
                    <img src="{{ asset('storage/' . $content->path_low_res) }}" class="card-img-top"
                        alt="{{ $content->content_title }}">

                    <div class="card-body">
                        <h5 class="card-title">{{ $content->content_title }}</h5>
                        <p class="card-text">Sold: <strong>{{ $content->sold_count }}</strong> time(s)</p>
                        <p class="card-text small text-muted mb-1">
                            Archived: {{ $content->deleted_at->format('d M Y H:i') }}
                        </p>

                        @if ($purgeEnabled && $content->purge_at)
                            <p class="card-text small mb-2">
                                Permanent deletion:
                                <strong>{{ $content->purge_at->format('d M Y H:i') }}</strong>
                                ({{ $content->purge_at->diffForHumans() }})
                            </p>
                        @endif

                        @if ($content->isSoldPremium())
                            <span class="badge bg-warning text-dark">Premium sold, cannot be restored</span>
                        @endif
                    </div>

                    <div class="card-footer bg-white border-0 d-flex gap-2">
                        <a href="{{ route('content.download', $content) }}" class="btn btn-sm btn-outline-secondary"
                            title="Download original file"><i class="fi fi-rr-download"></i></a>

                        @unless ($content->isSoldPremium())
                            <button type="button" class="btn btn-sm btn-dark" data-bs-toggle="modal"
                                data-bs-target="#restoreModal-{{ $content->id }}">Restore</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal"
                                data-bs-target="#deleteModal-{{ $content->id }}">Delete permanently</button>
                        @endunless
                    </div>
                </div>
            </div>

            @unless ($content->isSoldPremium())
                <div class="modal fade" id="restoreModal-{{ $content->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('content.restore', $content->id) }}">
                                @csrf
                                <div class="modal-header">
                                    <h5 class="modal-title">Restore: {{ $content->content_title }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <label for="restore-folder-{{ $content->id }}" class="form-label">Restore into
                                        folder</label>
                                    <select name="folder_id" id="restore-folder-{{ $content->id }}" class="form-select"
                                        required>
                                        @php $printTree($folders, null, '', $content->folder_id); @endphp
                                    </select>
                                    <div class="form-text">
                                        If the folder is a bundle, the content license follows the bundle license.
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-dark">Restore</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="modal fade" id="deleteModal-{{ $content->id }}" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('content.force-delete', $content->id) }}">
                                @csrf
                                @method('DELETE')
                                <div class="modal-header">
                                    <h5 class="modal-title">Delete permanently: {{ $content->content_title }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <p>This cannot be undone. The original file, preview, and tags of this content will be
                                        deleted.</p>
                                    <ul class="small text-muted mb-0">
                                        <li>Buyers keep access to the file they purchased until their download period ends.</li>
                                        <li>Sales history, ratings, and your earnings are not affected.</li>
                                        <li>You will not be able to restore or download this content afterwards.</li>
                                    </ul>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-danger">Delete permanently</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            @endunless
        @empty
            <div class="text-center py-5">
                <p class="text-muted fs-5">There is no archived content.</p>
            </div>
        @endforelse
    </div>

    <div class="my-2">{{ $contents->links() }}</div>
    </div>
@endsection
