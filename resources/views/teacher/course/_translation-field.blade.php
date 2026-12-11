{{-- One translatable text: the original on one side, the Arabic box on the other. Expects $label, $name, $original, $value, optional $rich. --}}
@php($rich = $rich ?? false)
@php($errorKey = str_replace(['[', ']'], ['.', ''], $name))
<div class="row g-3 mb-3">
    <div class="col-md-6">
        <div class="form-label text-secondary">{{ $label }} · {{ __('Original') }}</div>
        <div class="border rounded p-2 bg-body-tertiary small" dir="ltr" lang="en" style="max-height: 200px; overflow: auto">
            @if (blank($original))
                <span class="text-secondary">—</span>
            @elseif ($rich)
                {!! clean($original) !!}
            @else
                {{ $original }}
            @endif
        </div>
    </div>
    <div class="col-md-6">
        <label class="form-label">{{ $label }} · {{ __('Arabic') }}</label>
        @if ($rich)
            <textarea name="{{ $name }}" class="form-control translation-rich @error($errorKey) is-invalid @enderror" dir="rtl" lang="ar" rows="5">{{ $value }}</textarea>
        @else
            <input type="text" name="{{ $name }}" value="{{ $value }}" class="form-control @error($errorKey) is-invalid @enderror" dir="rtl" lang="ar">
        @endif
        @error($errorKey)
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
