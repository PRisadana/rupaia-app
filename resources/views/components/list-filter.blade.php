<form method="GET" action="{{ $route }}" class="d-flex flex-wrap align-items-center gap-2 my-3">
    <input type="search" name="q" value="{{ request('q') }}" maxlength="100" class="form-control"
        placeholder="{{ $placeholder }}" style="flex: 1 1 240px; max-width: 420px;">

    @if (!empty($sorts))
        <select name="sort" class="form-select w-auto">
            @foreach ($sorts as $value => $label)
                <option value="{{ $value }}" @selected(request('sort', 'newest') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    @endif

    <button type="submit" class="btn btn-dark">Search</button>

    @if (request()->hasAny(['q', 'sort']))
        <a href="{{ $route }}" class="btn btn-outline-secondary">Reset</a>
    @endif

    @if (!empty($cardStyleToggle))
        <div class="d-flex align-items-center gap-2 ms-lg-auto">
            <span class="small text-muted d-none d-lg-inline">Card style</span>
            <div class="btn-group" role="group" aria-label="Card style">
                <button type="button" class="btn btn-outline-dark" data-view-option="default">Image first</button>
                <button type="button" class="btn btn-outline-dark" data-view-option="text-first">Text first</button>
            </div>
        </div>
    @endif
</form>
