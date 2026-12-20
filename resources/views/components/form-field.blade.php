@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'hint' => null, 'bag' => 'default', 'id' => null])

@php
    $fieldId = $id ?? 'f-' . $name;
    $error = $errors->getBag($bag)->first($name);
@endphp

<div @class(['st-field', 'has-error' => $error])>
    <label for="{{ $fieldId }}">{{ __($label) }}</label>
    @if($hint)
        <p class="st-field__hint" id="{{ $fieldId }}-hint">{{ __($hint) }}</p>
    @endif
    <div class="st-field__control">
        <input id="{{ $fieldId }}" name="{{ $name }}" type="{{ $type }}"
               @if($type !== 'password') value="{{ old($name, $value) }}" @endif
               @if($autocomplete) autocomplete="{{ $autocomplete }}" @endif
               @if($error) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @elseif($hint) aria-describedby="{{ $fieldId }}-hint" @endif
               {{ $attributes->merge(['class' => 'st-input']) }}>
        @if($type === 'password')
            <button type="button" class="st-field__reveal" data-st-reveal="{{ $fieldId }}" aria-label="{{ __('Show password') }}" aria-pressed="false">{{ __('Show') }}</button>
        @endif
    </div>
    @if($error)
        <p class="st-field__error" id="{{ $fieldId }}-error">{{ $error }}</p>
    @endif
</div>
