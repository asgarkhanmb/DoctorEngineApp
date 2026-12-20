{{-- İkon: hazır ikonlardan seç və ya öz şəklini yüklə.
     $current — kartın indiki ikonu ("fa:..." və ya "/uploads/inform/x.png"), yeni kartda null --}}
@php
    $selected = old('IconClass', \App\Support\InformIcons::cls($current ?? null) ?? '');
    $currentImg = !empty($current) && !\App\Support\InformIcons::isFa($current) ? $current : null;
    $mode = old('IconMode', $currentImg && $selected === '' ? 'upload' : 'pick');
@endphp

<div class="adm-iconpick mb-3" data-iconpick>
    <label class="form-label">İkon *</label>

    <div class="adm-iconpick__tabs" role="tablist">
        <label class="{{ $mode === 'pick' ? 'is-on' : '' }}"><input type="radio" name="IconMode" value="pick" {{ $mode === 'pick' ? 'checked' : '' }}> <i class="fa-solid fa-icons"></i> Hazır ikonlar</label>
        <label class="{{ $mode === 'upload' ? 'is-on' : '' }}"><input type="radio" name="IconMode" value="upload" {{ $mode === 'upload' ? 'checked' : '' }}> <i class="fa-regular fa-image"></i> Öz şəklim</label>
    </div>

    <div class="adm-iconpick__pane" data-pane="pick" @if ($mode !== 'pick') hidden @endif>
        <div class="adm-iconpick__grid">
            @foreach (\App\Support\InformIcons::LIST as $cls => $label)
                <label class="adm-iconpick__item {{ $selected === $cls ? 'is-on' : '' }}" title="{{ $label }}">
                    <input type="radio" name="IconClass" value="{{ $cls }}" {{ $selected === $cls ? 'checked' : '' }}>
                    <i class="{{ $cls }}" aria-hidden="true"></i>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </div>

    <div class="adm-iconpick__pane" data-pane="upload" @if ($mode !== 'upload') hidden @endif>
        <div class="adm-upload">
            <div class="adm-upload__preview is-contain" id="iconPreview" style="{{ $currentImg ? 'background-image:url(\'' . $currentImg . '\')' : '' }}">@if (!$currentImg) <i class="fa-regular fa-image"></i> @endif</div>
            <div class="adm-upload__body">
                <input id="Icon" name="Icon" type="file" class="form-control" accept="image/png,image/webp,image/jpeg" data-preview="#iconPreview" />
                <div class="form-text">Kvadrat, şəffaf fonlu PNG tövsiyə olunur (məs: 128×128).@if ($currentImg) İndiki şəkli saxlamaq üçün boş buraxın.@endif</div>
            </div>
        </div>
    </div>
    {{ ve('Icon') }}
</div>

<script>
    (function () {
        const box = document.currentScript.previousElementSibling;
        const sync = () => {
            const mode = box.querySelector("[name=IconMode]:checked").value;
            box.querySelectorAll("[data-pane]").forEach((p) => { p.hidden = p.dataset.pane !== mode; });
            box.querySelectorAll(".adm-iconpick__tabs label").forEach((l) => l.classList.toggle("is-on", l.querySelector("input").checked));
            box.querySelectorAll(".adm-iconpick__item").forEach((l) => l.classList.toggle("is-on", l.querySelector("input").checked));
        };
        box.addEventListener("change", sync);
    })();
</script>
