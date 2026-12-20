@extends('admin.layout', ['title' => 'Ustanı redaktə et'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Ustanı redaktə et', 'backUrl' => '/Admin/Technician']])

<div class="adm-card" style="max-width:820px">
    <form action="/Admin/Technician/Edit" method="post" enctype="multipart/form-data" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" /><input id="ExistingImage" name="ExistingImage" value="{{ old('ExistingImage', $Model->ExistingImage ?? '') }}"  type="hidden" />
            {{ vsum() }}

            <div class="adm-form-section">
                <h3>Əsas məlumat</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="FullName" class="form-label">Ad Soyad</label>
                        <input id="FullName" name="FullName" value="{{ old('FullName', $Model->FullName ?? '') }}"  class="form-control" placeholder="Məs: Elton Əlizadə" />
                        {{ ve('FullName') }}
                    </div>
                    <div class="col-md-6">
                        <label for="Position" class="form-label">Vəzifə</label>
                        <input id="Position" name="Position" value="{{ old('Position', $Model->Position ?? '') }}"  class="form-control" placeholder="Məs: Mühərrik ustası" />
                        {{ ve('Position') }}
                    </div>
                    <div class="col-12">
                        <label for="Bio" class="form-label">Qısa təqdimat <small class="text-muted">(ixtiyari)</small></label>
                        <textarea id="Bio" name="Bio"  class="form-control" rows="3" maxlength="300" placeholder="Məs: İllərin təcrübəsinə malik peşəkar usta — dizel və benzin mühərriklərinin dəqiq diaqnostikası və etibarlı təmiri.">{{ old('Bio', $Model->Bio ?? '') }}</textarea>
                        <small class="text-muted">Haqqımızda səhifəsində ustanın kartında göstərilir. Maksimum 300 simvol.</small>
                        {{ ve('Bio') }}
                    </div>
                </div>
            </div>

            <div class="adm-form-section">
                <h3>Şəkil</h3>
                <div class="adm-upload">
                    <div class="adm-upload__preview" id="photoPreview" style="{{ blank($Model->ExistingImage) ? '' : 'background-image:url(\'/uploads/technicians/' . $Model->ExistingImage . '\')' }}">@if (blank($Model->ExistingImage)) <i class="fa-regular fa-user"></i> @endif</div>
                    <div class="adm-upload__body">
                        <label for="Photo" class="form-label">Foto <small class="text-muted">(dəyişmək üçün yenisini seçin)</small></label>
                        <input id="Photo" name="Photo"  type="file" class="form-control" accept="image/jpeg,image/png,image/webp" data-preview="#photoPreview" />
                        <div class="form-text">Şaquli portret tövsiyə olunur (məs: 600×800).</div>
                        {{ ve('Photo') }}
                    </div>
                </div>
            </div>

            <div class="adm-form-section">
                <h3>Sosial şəbəkələr <small class="text-muted text-lowercase">(ixtiyari)</small></h3>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="FacebookUrl" class="form-label"><i class="fa-brands fa-facebook me-1"></i> Facebook</label>
                        <input id="FacebookUrl" name="FacebookUrl" value="{{ old('FacebookUrl', $Model->FacebookUrl ?? '') }}"  type="url" class="form-control" placeholder="https://facebook.com/…" />
                        {{ ve('FacebookUrl') }}
                    </div>
                    <div class="col-md-4">
                        <label for="InstagramUrl" class="form-label"><i class="fa-brands fa-instagram me-1"></i> Instagram</label>
                        <input id="InstagramUrl" name="InstagramUrl" value="{{ old('InstagramUrl', $Model->InstagramUrl ?? '') }}"  type="url" class="form-control" placeholder="https://instagram.com/…" />
                        {{ ve('InstagramUrl') }}
                    </div>
                    <div class="col-md-4">
                        <label for="TiktokUrl" class="form-label"><i class="fa-brands fa-tiktok me-1"></i> TikTok</label>
                        <input id="TiktokUrl" name="TiktokUrl" value="{{ old('TiktokUrl', $Model->TiktokUrl ?? '') }}"  type="url" class="form-control" placeholder="https://tiktok.com/@…" />
                        {{ ve('TiktokUrl') }}
                    </div>
                </div>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/Technician" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
