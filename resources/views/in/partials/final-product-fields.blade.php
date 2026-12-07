@php
    $name = fn (string $field) => $prefix === '' ? $field : $prefix.'['.$field.']';
    $value = fn (string $field) => is_scalar($values[$field] ?? null) ? $values[$field] : '';
    $selected = $values['type'] ?? 'file';
    if ($selected instanceof \App\Enums\FinalReportProductType) {
        $selected = $selected->value;
    }
@endphp
<div data-product-fields @if ($currentFile) data-existing-file @endif>
    <label class="form-label d-block">Judul produk
        <input class="form-control" name="{{ $name('title') }}" value="{{ $value('title') }}" maxlength="255" required>
    </label>
    @if ($errorPrefix !== null) @error($errorPrefix.'title')<p class="text-danger small">{{ $message }}</p>@enderror @endif
    <label class="form-label d-block">Deskripsi (opsional)
        <textarea class="form-control" name="{{ $name('description') }}" rows="2" maxlength="5000">{{ $value('description') }}</textarea>
    </label>
    @if ($errorPrefix !== null) @error($errorPrefix.'description')<p class="text-danger small">{{ $message }}</p>@enderror @endif
    <label class="form-label d-block">Jenis produk
        <select data-select2 class="form-select" name="{{ $name('type') }}" data-product-type>
            @foreach (\App\Enums\FinalReportProductType::cases() as $option)
                <option value="{{ $option->value }}" @selected($selected === $option->value)>{{ $option->label() }}</option>
            @endforeach
        </select>
    </label>
    @if ($errorPrefix !== null) @error($errorPrefix.'type')<p class="text-danger small">{{ $message }}</p>@enderror @endif
    <div data-for-product="file">
        <label class="form-label d-block">Berkas produk
            <input type="file" class="form-control" name="{{ $name('file') }}" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.zip,.png,.jpg,.jpeg">
        </label>
        @if ($currentFile)<small>Kosongkan untuk memakai berkas saat ini {{ $currentFile }}.</small>@endif
        @if ($errorPrefix !== null) @error($errorPrefix.'file')<p class="text-danger small">{{ $message }}</p>@enderror @endif
    </div>
    <div data-for-product="link">
        <label class="form-label d-block">URL produk
            <input type="url" class="form-control" name="{{ $name('url') }}" maxlength="2048" value="{{ $value('url') }}">
        </label>
        @if ($errorPrefix !== null) @error($errorPrefix.'url')<p class="text-danger small">{{ $message }}</p>@enderror @endif
    </div>
</div>
