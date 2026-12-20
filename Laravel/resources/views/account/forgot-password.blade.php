@extends('layouts.auth', ['title' => 'Şifrəni unutmusunuz'])
@section('content')
<div class="auth-head">
    <div class="auth-head__icon"><i class="fa-solid fa-key"></i></div>
    <h1>{{ t('Şifrəni unutmusunuz?') }}</h1>
    <p>{{ t('Qeydiyyatdan keçdiyiniz email ünvanını yazın — şifrəni yeniləmək üçün link göndərəcəyik.') }}</p>
</div>

<form action="/Account/ForgotPassword" method="post" class="auth-form" novalidate data-loading-text="{{ t('Göndərilir…') }}">
    {{ af() }}
    {{ vsum() }}
    <div class="auth-field">
        <label for="Email">Email</label>
        <div class="auth-input">
            <i class="fa-regular fa-envelope"></i>
            <input id="Email" name="Email" value="{{ old('Email') }}" type="email" autocomplete="off" autofocus placeholder="{{ t('ad@numune.az') }}" />
        </div>
        {{ ve('Email') }}
    </div>
    <button type="submit" class="auth-btn">
        {{ t('Link göndər') }} <i class="fa-regular fa-paper-plane"></i>
    </button>
</form>

<div class="auth-switch">
    <a href="/Account/Login"><i class="fa-solid fa-arrow-left"></i> {{ t('Girişə qayıt') }}</a>
</div>
@endsection
