<form method="GET" action="{{ $route }}" class="row g-2 my-3 align-items-center">
    <div class="col-md-6">
        <input type="search" name="q" value="{{ request('q') }}" maxlength="100" class="form-control"
            placeholder="{{ $placeholder }}">
    </div>

    @if (!empty($sorts))
        <div class="col-md-3">
            <select name="sort" class="form-select">
                @foreach ($sorts as $value => $label)
                    <option value="{{ $value }}" @selected(request('sort', 'newest') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-dark">Search</button>
        @if (request()->hasAny(['q', 'sort']))
            <a href="{{ $route }}" class="btn btn-outline-secondary">Reset</a>
        @endif
    </div>
</form>
