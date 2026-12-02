{{-- Text-like input with label, help text and validation error. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'required' => false])
@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']', '.'], '-', $name));
    $describedBy = collect([$help ? "{$id}-help" : null, $errors->has($name) ? "{$id}-error" : null])->filter()->implode(' ');
@endphp
<div class="form-group">
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $errors->has($name)]) }}
        @required($required)
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror>
    @if ($help)
        <small class="form-text text-muted" id="{{ $id }}-help">{{ $help }}</small>
    @endif
    @error($name)
        <div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>
    @enderror
</div>
