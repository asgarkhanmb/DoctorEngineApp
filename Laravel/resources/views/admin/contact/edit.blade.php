@extends('admin.layout', ['title' => 'Əlaqə məlumatları'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Əlaqə məlumatları', 'sub' => 'Footer və Əlaqə səhifəsində göstərilən ünvan, telefon, email, iş saatları və sosial şəbəkələr.']])

<div class="adm-card" style="max-width:900px">
    <form action="/Admin/Contact/Edit" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}" type="hidden"  />
            {{ vsum() }}

            <div class="adm-form-section">
                <h3>Əlaqə</h3>
                <div class="row g-3">
                    <div class="col-12">
                        <label for="Address" class="form-label">Ünvan</label>
                        <input id="Address" name="Address" value="{{ old('Address', $Model->Address ?? '') }}"  class="form-control" placeholder="AZ1000, Bakı, Nərimanov r., …" />
                        {{ ve('Address') }}
                    </div>
                    <div class="col-md-6">
                        <label for="Phone" class="form-label">Telefon</label>
                        <input id="Phone" name="Phone" value="{{ old('Phone', $Model->Phone ?? '') }}"  type="tel" class="form-control" placeholder="+994 77 305 13 19" />
                        {{ ve('Phone') }}
                    </div>
                    <div class="col-md-6">
                        <label for="Email" class="form-label">Email</label>
                        <input id="Email" name="Email" value="{{ old('Email', $Model->Email ?? '') }}"  type="email" class="form-control" placeholder="info&#64;numune.az" />
                        {{ ve('Email') }}
                    </div>
                </div>
            </div>

            <div class="adm-form-section">
                <h3>İş saatları</h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="Weekdays" class="form-label">Bazar ertəsi – Cümə</label>
                        <input id="Weekdays" name="Weekdays" value="{{ old('Weekdays', $Model->Weekdays ?? '') }}"  class="form-control" placeholder="10:00 - 20:00" />
                        {{ ve('Weekdays') }}
                    </div>
                    <div class="col-md-6">
                        <label for="Weekend" class="form-label">Şənbə – Bazar</label>
                        <input id="Weekend" name="Weekend" value="{{ old('Weekend', $Model->Weekend ?? '') }}"  class="form-control" placeholder="11:00 - 18:00" />
                        {{ ve('Weekend') }}
                    </div>
                </div>
            </div>

            <div class="adm-form-section">
                <h3>Sosial şəbəkələr <small class="text-muted text-lowercase">(ixtiyari — boş qalanlar saytda göstərilmir)</small></h3>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="WhatsApp" class="form-label"><i class="fa-brands fa-whatsapp me-1"></i> WhatsApp nömrəsi</label>
                        <input id="WhatsApp" name="WhatsApp" value="{{ old('WhatsApp', $Model->WhatsApp ?? '') }}"  class="form-control" placeholder="+994 77 305 13 19" />
                        {{ ve('WhatsApp') }}
                    </div>
                    <div class="col-md-6">
                        <label for="YouTube" class="form-label"><i class="fa-brands fa-youtube me-1"></i> YouTube</label>
                        <input id="YouTube" name="YouTube" value="{{ old('YouTube', $Model->YouTube ?? '') }}"  type="url" class="form-control" placeholder="https://youtube.com/@…" />
                        {{ ve('YouTube') }}
                    </div>
                    <div class="col-md-6">
                        <label for="Facebook" class="form-label"><i class="fa-brands fa-facebook me-1"></i> Facebook</label>
                        <input id="Facebook" name="Facebook" value="{{ old('Facebook', $Model->Facebook ?? '') }}"  type="url" class="form-control" placeholder="https://facebook.com/…" />
                        {{ ve('Facebook') }}
                    </div>
                    <div class="col-md-6">
                        <label for="TikTok" class="form-label"><i class="fa-brands fa-tiktok me-1"></i> TikTok</label>
                        <input id="TikTok" name="TikTok" value="{{ old('TikTok', $Model->TikTok ?? '') }}"  type="url" class="form-control" placeholder="https://tiktok.com/@…" />
                        {{ ve('TikTok') }}
                    </div>
                </div>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
        </div>
    </form>
</div>

@endsection
