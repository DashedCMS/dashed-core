@php
    $fieldId = $id ?? ('field-' . \Illuminate\Support\Str::random(8));
    $fieldName = $name ?? $fieldId;
    $errorKey = $model ?? $fieldName;
    $describedBy = collect([
        $errors->has($errorKey) ? $fieldId . '-error' : null,
        ($helperText ?? false) ? $fieldId . '-help' : null,
    ])->filter()->implode(' ');
@endphp
<div>
    @if($label ?? false)
        <label for="{{ $fieldId }}" class="block text-sm font-bold text-gray-700 {{ $labelClass ?? '' }}">
            {{ $label }}
            @if($required ?? false)
                <span class="text-red-500" aria-hidden="true">*</span>
            @endif
        </label>
        <div class="mt-1">
            @endif
            <textarea class="custom-form-input {{ $class ?? '' }}"
                   id="{{ $fieldId }}"
                   name="{{ $fieldName }}"
                   @if($required ?? false) required @endif
                   @error($errorKey) aria-invalid="true" @enderror
                   @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
                   @if($model) wire:model.live.debounce.500ms="{{ $model }}" @endif
                    rows="{{ $rows ?? 5 }}"
                   placeholder="{{ $placeholder ?? '' }}">
                </textarea>
            @error($errorKey) <span id="{{ $fieldId }}-error" class="text-red-500">{{ $message }}</span> @enderror
            @if($helperText ?? false) <span id="{{ $fieldId }}-help" class="text-xs">{{ $helperText }}</span> @endif
            @if($label ?? false)
        </div>
    @endif
</div>
