@php
    // $selectedPreset, $existingIcon, $required
    $presets = \App\Http\Controllers\Admin\CategoryController::PRESETS;
    $hasExisting = !blank($existingIcon ?? null);
    $existingUrl = $hasExisting ? '/uploads/categories/' . $existingIcon : null;
    $selected = \App\Http\Controllers\Admin\CategoryController::validPreset($selectedPreset ?? null) ? $selectedPreset : null;
    $previewUrl = $selected !== null ? '/img/category-icons/' . $selected . '.png' : $existingUrl;
    $errors2 = array_values(array_unique(array_filter([field_error('PresetIcon'), field_error('IconFile')])));
@endphp

<div class="adm-iconpick" data-icon-picker>
    <div class="d-flex align-items-center gap-3 mb-2">
        <div class="adm-upload__preview is-contain" id="iconPreview" data-empty-icon
             style="{{ $previewUrl === null ? '' : "background-image:url('" . $previewUrl . "')" }}">@if ($previewUrl === null) <i class="fa-regular fa-image"></i> @endif</div>
        <div>
            <div class="form-label mb-0">İkon {{ $required ? '*' : '' }}</div>
            <div class="form-text mt-0">Hazır ikonlardan birini seçin və ya aşağıdan öz ikonunuzu yükləyin.</div>
        </div>
    </div>

    <div class="adm-iconpick__grid" role="radiogroup" aria-label="Hazır ikonlar">
        @if ($hasExisting)
            <label class="adm-iconpick__opt" title="Hazırkı ikonu saxla">
                <input type="radio" name="PresetIcon" value="" data-src="{{ $existingUrl }}" @checked($selected === null) />
                <span class="adm-iconpick__tile"><img src="{{ $existingUrl }}" alt="" /></span>
                <span class="adm-iconpick__label">Hazırkı</span>
            </label>
        @endif
        @foreach ($presets as $key => $label)
            @php $src = '/img/category-icons/' . $key . '.png'; @endphp
            <label class="adm-iconpick__opt" title="{{ $label }}">
                <input type="radio" name="PresetIcon" value="{{ $key }}" data-src="{{ $src }}" @checked($selected === $key) />
                <span class="adm-iconpick__tile"><img src="{{ $src }}" alt="" loading="lazy" /></span>
                <span class="adm-iconpick__label">{{ $label }}</span>
            </label>
        @endforeach
    </div>

    <div class="adm-iconpick__upload">
        <label for="IconFile" class="form-label mb-1">və ya öz ikonunuzu yükləyin</label>
        <input id="IconFile" name="IconFile" type="file" class="form-control" accept="image/png,image/webp,image/jpeg" data-preview="#iconPreview" />
        <div class="form-text">Kiçik, kvadrat, şəffaf fonlu PNG. Fayl seçsəniz hazır ikon nəzərə alınmır.</div>
    </div>

    @foreach ($errors2 as $e)
        <span class="field-validation-error">{{ $e }}</span>
    @endforeach
</div>
