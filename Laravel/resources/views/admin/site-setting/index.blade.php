@extends('admin.layout', ['title' => 'Sayt ayarları'])

@section('content')
@php $logoUrl = blank($Model->ExistingLogo) ? null : '/uploads/site/' . $Model->ExistingLogo; @endphp

@include('admin.partials._page-head', ['h' => ['title' => 'Sayt ayarları', 'sub' => 'Saytın adı və loqosu — header, footer, giriş səhifələri, brauzer tabı və admin panelində göstərilir.']])

<div class="row g-4">
    <div class="col-xl-7">
        <div class="adm-card">
            <form action="/Admin/SiteSetting" method="post" enctype="multipart/form-data" class="adm-form" novalidate>
{{ af() }}
                <div class="adm-card__body">
                    {{ vsum() }}

                    <div class="adm-form-section">
                        <h3>Ad</h3>
                        <label for="SiteName" class="form-label">Saytın adı</label>
                        <input id="SiteName" name="SiteName" value="{{ old('SiteName', $Model->SiteName ?? '') }}"  class="form-control" maxlength="60" id="siteName" placeholder="DoctorEngine.Az" />
                        <div class="form-text">Header-də, footer-də və brauzer tabında görünür.</div>
                        {{ ve('SiteName') }}
                    </div>

                    <div class="adm-form-section">
                        <h3>Loqo şəkli <small class="text-muted text-lowercase">(ixtiyari)</small></h3>
                        <div class="adm-upload">
                            <div class="adm-upload__preview is-contain" id="logoThumb" style="{{ $logoUrl != null ? 'background-image:url(\'' . $logoUrl . '\')' : '' }}">
                                @if ($logoUrl == null) <i class="fa-regular fa-image"></i> @endif
                            </div>
                            <div class="adm-upload__body">
                                <input id="LogoFile" name="LogoFile"  type="file" class="form-control" accept="image/png,image/webp,image/jpeg" id="logoFile" />
                                <div class="form-text">Şəffaf fonlu PNG tövsiyə olunur (hündürlük ən azı 96 px). Şəkil seçilsə, aşağıdakı ikonun yerinə göstərilir.</div>
                                {{ ve('LogoFile') }}
                                @if ($logoUrl != null)
                                    <label class="form-check mt-2 mb-0">
                                        <input id="RemoveLogo" name="RemoveLogo" value="true" {{ old('RemoveLogo', $Model->RemoveLogo ?? '') ? "checked" : "" }}  type="checkbox" class="form-check-input" id="removeLogo" />
                                        <span class="form-check-label">Loqo şəklini sil, ikondan istifadə et</span>
                                    </label>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="adm-form-section">
                        <h3>İkon</h3>
                        <p class="form-text mt-0 mb-2" id="iconHint" @if ($logoUrl == null) hidden @endif>Loqo şəkli olduğu üçün ikon göstərilmir. İkondan istifadə üçün şəkli silin.</p>
                        <div class="adm-icon-grid {{ $logoUrl != null ? 'is-disabled' : '' }}" id="iconGrid" role="radiogroup" aria-label="İkon">
                            @foreach (\App\Support\Site::ICONS as $css => $label)
                                <label class="adm-icon-opt" title="{{ $label }}">
                                    <input type="radio" name="LogoIcon" value="{{ $css }}" @checked($css == old('LogoIcon', $Model->LogoIcon)) />
                                    <span><i class="{{ $css }}" aria-hidden="true"></i>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        {{ ve('LogoIcon') }}
                    </div>
                </div>
                <div class="adm-form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
                    <button type="button" class="btn btn-light ms-auto" id="resetDefaults" title="DoctorEngine.Az + maşın ikonu">
                        <i class="fa-solid fa-rotate-left"></i> Standarta qaytar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="adm-card adm-card__body" style="position:sticky;top:84px">
            <h6 class="text-muted mb-3">Header-də belə görünəcək:</h6>
            <div class="adm-brand-preview">
                <div class="adm-brand-preview__brand">
                    <span class="adm-brand-preview__icon {{ $logoUrl != null ? 'has-image' : '' }}" id="pvIcon">
                        @if ($logoUrl != null)
                            <img src="{{ $logoUrl }}" alt="" />
                        @else
                            <i class="{{ $Model->LogoIcon }}"></i>
                        @endif
                    </span>
                    <span id="pvName">{{ $Model->SiteName }}</span>
                </div>
                <div class="adm-brand-preview__nav"><span>Ana səhifə</span><span>Xidmətlər</span></div>
            </div>
            <p class="form-text mt-3 mb-0"><i class="fa-solid fa-circle-info me-1"></i> Dəyişiklik yadda saxlanan kimi bütün səhifələrdə görünür.</p>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
        (function () {
            const nameInput = document.getElementById("siteName");
            const pvName = document.getElementById("pvName");
            const pvIcon = document.getElementById("pvIcon");
            const grid = document.getElementById("iconGrid");
            const hint = document.getElementById("iconHint");
            const fileInput = document.getElementById("logoFile");
            const thumb = document.getElementById("logoThumb");
            const removeLogo = document.getElementById("removeLogo");
            const existingLogo = @json($logoUrl);
            let newLogoUrl = null;

            function currentIcon() {
                const checked = grid.querySelector("input:checked");
                return checked ? checked.value : "fa-solid fa-car";
            }

            // Önizləməni yenilə: şəkil (yeni / mövcud) və ya ikon
            function render() {
                pvName.textContent = nameInput.value.trim() || "Sayt adı";
                const logo = newLogoUrl || (existingLogo && !(removeLogo && removeLogo.checked) ? existingLogo : null);
                pvIcon.replaceChildren();
                pvIcon.classList.toggle("has-image", !!logo);
                if (logo) {
                    const img = document.createElement("img");
                    img.src = logo;
                    img.alt = "";
                    pvIcon.appendChild(img);
                } else {
                    const i = document.createElement("i");
                    i.className = currentIcon();
                    pvIcon.appendChild(i);
                }
                grid.classList.toggle("is-disabled", !!logo);
                if (hint) hint.hidden = !logo;
            }

            nameInput.addEventListener("input", render);
            grid.addEventListener("change", render);
            if (removeLogo) removeLogo.addEventListener("change", render);

            fileInput.addEventListener("change", () => {
                const f = fileInput.files[0];
                if (newLogoUrl) URL.revokeObjectURL(newLogoUrl);
                newLogoUrl = f ? URL.createObjectURL(f) : null;
                thumb.replaceChildren();
                thumb.style.backgroundImage = newLogoUrl ? "url('" + newLogoUrl + "')" : (existingLogo ? "url('" + existingLogo + "')" : "");
                if (newLogoUrl && removeLogo) removeLogo.checked = false;
                render();
            });

            document.getElementById("resetDefaults").addEventListener("click", () => {
                nameInput.value = "DoctorEngine.Az";
                const car = grid.querySelector('input[value="fa-solid fa-car"]');
                if (car) car.checked = true;
                fileInput.value = "";
                if (newLogoUrl) { URL.revokeObjectURL(newLogoUrl); newLogoUrl = null; }
                if (removeLogo) removeLogo.checked = true;
                render();
            });
        })();
    </script>
@endsection
