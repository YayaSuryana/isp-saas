{{-- Search box in a table head, as in the template. A single field submits on Enter. --}}
<form method="GET" action="{{ url()->current() }}" class="isp-table-search" role="search">
    <label for="settings-search" class="sr-only">{{ $placeholder }}</label>
    <x-isp.icon name="search" />
    <input type="search" id="settings-search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ $placeholder }}">
</form>
