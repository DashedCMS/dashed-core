@php
    $fieldId = $id ?? ('field-' . \Illuminate\Support\Str::random(8));
    $fieldName = $name ?? $fieldId;
    $errorKey = $model ?? $fieldName;
@endphp
<div class="flex items-center">
    <div class="flex h-6 items-center">
        <input type="checkbox"
               class="w-4 h-4 form-checkbox {{ $class ?? '' }}"
               id="{{ $fieldId }}"
               name="{{ $fieldName }}"
               @if($required ?? false) required @endif
               @error($errorKey) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @enderror
               @if($model) wire:model.live.debounce.500ms="{{ $model }}" @endif>
        <div class="ml-3 text-sm leading-6">
            <label for="{{ $fieldId }}"
                   class="font-bold text-gray-900 {{ $labelClass ?? '' }}">
                {!! $label !!}
                @if($required ?? false)
                    <span class="text-red-500" aria-hidden="true">*</span>
                @endif
            </label>
        </div>
    </div>
    @error($errorKey) <span id="{{ $fieldId }}-error" class="text-red-500">{{ $message }}</span> @enderror
</div>
