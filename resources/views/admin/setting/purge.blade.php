@extends('layouts.admin')

@section('content')
    <div class="container-fluid px-4 admin-page-wrapper">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-8 col-xl-7">
                <div class="card admin-card">
                    <div class="card-body p-4 p-md-5">
                        <div class="mb-4 text-center">
                            <h2 class="card-title mb-1">Archive Purge</h2>
                            <p class="text-muted mb-0">
                                Control the permanent deletion of archived contents.
                            </p>
                        </div>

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

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <div>
                                <div class="text-muted">Current status</div>
                                @if ($enabled)
                                    <span class="badge bg-danger fs-6">ON: files are deleted automatically</span>
                                @else
                                    <span class="badge bg-secondary fs-6">OFF: nothing is deleted</span>
                                @endif
                            </div>
                            <div class="text-end">
                                <div class="small text-muted">Archived contents</div>
                                <strong>{{ $archivedCount }}</strong>
                                <div class="small text-muted mt-1">Past their purge date</div>
                                <strong>{{ $dueCount }}</strong>
                            </div>
                        </div>

                        <div class="alert alert-light border small">
                            <ul class="mb-0 ps-3">
                                <li>The purge runs daily at 03:00 and only touches archived contents whose purge date has
                                    passed.</li>
                                <li>Contents with a pending payment or an active buyer download period are always skipped.
                                </li>
                                <li>Deletion is permanent. Hi-res files, previews, and buyers' final files of the deleted
                                    content cannot be recovered.</li>
                                <li>When OFF, contents are still archived, but no countdown is shown to buyers or sellers.
                                </li>
                                <li>Buyers' purchased files are deleted 2 days after their download period ends, including
                                    bundle ZIPs.</li>
                            </ul>
                        </div>

                        <div class="alert alert-warning small">
                            This setting is stored in the application cache. Running <code>cache:clear</code> resets it to
                            OFF.
                        </div>

                        @if ($changedAt)
                            <p class="small text-muted">
                                Last changed {{ $changedAt->format('d M Y H:i') }}@if ($changedBy)
                                    by {{ $changedBy }}
                                @endif.
                            </p>
                        @endif

                        <form method="POST" action="{{ route('admin.setting.purge.update') }}"
                            @if (!$enabled) onsubmit="return confirm('Turn ON automatic permanent deletion? Eligible archived contents will be deleted at the next 03:00 run and this cannot be undone.');" @endif>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="enabled" value="{{ $enabled ? 0 : 1 }}">

                            <button type="submit" class="btn {{ $enabled ? 'btn-outline-dark' : 'btn-danger' }} w-100">
                                {{ $enabled ? 'Turn OFF automatic purge' : 'Turn ON automatic purge' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
