@extends('admin.layout', ['title' => 'WhatsApp düyməsi'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'WhatsApp düyməsini redaktə et', 'backUrl' => '/Admin/WhatsApp', 'backText' => 'Geri']])

<div class="adm-card" style="max-width:640px">
    <form action="/Admin/WhatsApp/Edit" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}" type="hidden"  />
            {{ vsum() }}
            <div class="mb-3">
                <label for="PhoneNumber" class="form-label">WhatsApp nömrəsi</label>
                <input id="PhoneNumber" name="PhoneNumber" value="{{ old('PhoneNumber', $Model->PhoneNumber ?? '') }}"  class="form-control" placeholder="994773051319" />
                <div class="form-text">Ölkə kodu ilə, boşluqsuz (məs: 994501234567).</div>
                {{ ve('PhoneNumber') }}
            </div>
            <div>
                <label for="Message" class="form-label">Hazır mesaj</label>
                <input id="Message" name="Message" value="{{ old('Message', $Model->Message ?? '') }}"  class="form-control" placeholder="Salam, servis haqqında məlumat almaq istəyirəm" />
                {{ ve('Message') }}
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
            <a href="/Admin/WhatsApp" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

@endsection
