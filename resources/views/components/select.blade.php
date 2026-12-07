@props([
    'name', 'options' => [], 'selected' => null, 'label' => null, 'placeholder' => null,
    'allowClear' => true, 'disabledOptions' => [], 'ajax' => null, 'multiple' => false, 'required' => false,
])

@php
    $key = str_replace(['[', ']'], ['.', ''], rtrim($name, '[]'));
    $id = $attributes->get('id') ?? \Illuminate\Support\Str::slug($key).'-'.\Illuminate\Support\Str::random(8);
    $value = old($key, $selected);
    $values = collect($multiple ? (array) $value : [$value])
        ->map(fn ($value) => $value instanceof \BackedEnum ? $value->value : $value)
        ->filter(fn ($value) => is_scalar($value))->map(fn ($value) => (string) $value);
    $disabled = collect($disabledOptions)->map(fn ($value) => (string) $value);
@endphp

@if ($label)
    <label @class(['form-label', 'required' => $required]) for="{{ $id }}">{{ $label }}</label>
@endif
<select data-select2 {{ $attributes->except('id')->class(['form-select', 'is-invalid' => $errors->has($key)]) }}
    id="{{ $id }}" name="{{ $multiple && !str_ends_with($name, '[]') ? $name.'[]' : $name }}"
    @if ($placeholder !== null) data-placeholder="{{ $placeholder }}" @endif
    @if ($ajax) data-ajax-url="{{ $ajax }}" @endif
    @if (!$allowClear || $required) data-allow-clear="false" @endif
    @if ($multiple) multiple @endif @if ($required) required @endif
    @error($key) aria-invalid="true" aria-describedby="{{ $id }}-error" @enderror>
    @if (!$multiple && $placeholder !== null)
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach ($options as $optionValue => $text)
        @if ($text instanceof \BackedEnum)
            @php([$optionValue, $text] = [$text->value, $text->label()])
        @endif
        <option value="{{ $optionValue }}"{{ $values->containsStrict((string) $optionValue) ? ' selected' : '' }}{{ $disabled->containsStrict((string) $optionValue) ? ' disabled' : '' }}>{{ $text }}</option>
    @endforeach
</select>
@error($key)
    <div class="invalid-feedback" id="{{ $id }}-error">{{ $message }}</div>
@enderror
