@props(['name', 'label', 'type' => 'text', 'value' => null, 'bag' => 'default', 'id' => null, 'help' => null])
@php($id = $id ?? $name)
@php($hasError = $errors->getBag($bag)->has($name))
<div class="mb-3">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    @if ($type === 'password')
        <div class="input-group">
            <input id="{{ $id }}" name="{{ $name }}" type="password" value="" {{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}>
            <button class="btn btn-outline-secondary" type="button" data-toggle-password="{{ $id }}" aria-label="Show password" title="Show or hide password">
                <i class="bi bi-eye"></i>
            </button>
        </div>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" {{ $attributes->class(['form-control', 'is-invalid' => $hasError]) }}>
    @endif
    @if ($help)<div class="form-text">{{ $help }}</div>@endif
    @error($name, $bag)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
