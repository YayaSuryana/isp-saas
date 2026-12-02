{{-- Submit and cancel at the bottom of a form. --}}
@props(['cancel', 'submit' => 'Simpan'])
<div class="isp-form__actions">
    <a href="{{ $cancel }}" class="btn btn-outline-secondary">Batal</a>
    <button type="submit" class="btn btn-primary">{{ $submit }}</button>
</div>
