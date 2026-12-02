{{-- Search box for a settings list. Submits to the current page. --}}
<form method="GET" action="{{ url()->current() }}" class="d-flex flex-wrap align-items-end" role="search">
    <div class="form-group mr-2">
        <label for="settings-search" class="sr-only">Cari</label>
        <input type="search" id="settings-search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ $placeholder }}">
    </div>
    <button type="submit" class="btn btn-outline-secondary">Cari</button>
</form>
