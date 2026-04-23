@php
    $field = $label;
    $label_text = ucwords(str_replace('_', ' ', $label));
@endphp

<div class="input-form">
    <label for="{{ $field }}" class="form-label">{{ $label_text }}</label>
    <input type="number" name="{{ $field }}" id="{{ $field }}" class="form-control" value="{{ $data->$field ?? ($value ?? '') }}" required>
</div>
