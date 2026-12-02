{{-- Checkbox sending 1 when checked. Requests treat a missing value as false. --}}
@props(['name', 'label', 'checked' => false, 'help' => null])
@php($id = $attributes->get('id', 'field-'.$name))
<div class="form-group">
    <div class="custom-control custom-checkbox">
        <input type="checkbox" class="custom-control-input" id="{{ $id }}" name="{{ $name }}" value="1"
            @checked(old($name, $checked)) @if ($help) aria-describedby="{{ $id }}-help" @endif>
        <label class="custom-control-label" for="{{ $id }}">{{ $label }}</label>
    </div>
    @if ($help)
        <small class="form-text text-muted" id="{{ $id }}-help">{{ $help }}</small>
    @endif
</div>
