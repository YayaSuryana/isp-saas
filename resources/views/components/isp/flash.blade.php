{{-- Result of the last action: session('status') and the "delete" error. --}}
@if (session('status'))
    <div class="alert alert-success isp-flash" role="status">{{ session('status') }}</div>
@endif
@error('delete')
    <div class="alert alert-danger isp-flash" role="alert">{{ $message }}</div>
@enderror
@error('plan')
    <div class="alert alert-danger isp-flash" role="alert">{{ $message }}</div>
@enderror
