{{--
    Select with label and error. options: value => label. Extra <option>
    markup (e.g. with data attributes) can go in the default slot instead.
--}}
@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null, 'required' => false])
@php
    $errors ??= new \Illuminate\Support\ViewErrorBag;
    $id = $attributes->get('id', 'field-'.$name);
    $selected = (string) old($name, $value);
    $describedBy = collect([$help ? "{$id}-help" : null, $errors->has($name) ? "{$id}-error" : null])->filter()->implode(' ');
@endphp
<div class="form-group">
    <label for="{{ $id }}">{{ $label }}@if ($required) <span class="text-danger" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}"
        {{ $attributes->except('id')->class(['custom-select', 'is-invalid' => $errors->has($name)]) }}
        @required($required)
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected($selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @if ($help)
        <small class="form-text text-muted" id="{{ $id }}-help">{{ $help }}</small>
    @endif
    @error($name)
        <div class="invalid-feedback d-block" id="{{ $id }}-error">{{ $message }}</div>
    @enderror
</div>
