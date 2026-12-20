@extends('layouts.auth', ['title' => 'Qeydiyyat'])
@section('content')
<div class="auth-head">
    <div class="auth-head__icon"><i class="fa-solid fa-user-plus"></i></div>
    <h1>{{ t('Hesab yaradın') }}</h1>
    <p>{{ t('Bir dəqiqəyə qeydiyyatdan keçin — usta ilə yazışın və rezervasiya edin.') }}</p>
</div>

<form action="/Account/Register" method="post" class="auth-form" novalidate data-loading-text="{{ t('Hesab yaradılır…') }}">
    {{ af() }}
    {{ vsum() }}

    <div class="auth-field">
        <label for="FullName">{{ t('Ad Soyad') }}</label>
        <div class="auth-input">
            <i class="fa-regular fa-id-card"></i>
            <input id="FullName" name="FullName" value="{{ old('FullName') }}" autocomplete="off" autofocus placeholder="{{ t('Əli Məmmədov') }}" />
        </div>
        {{ ve('FullName') }}
    </div>

    <div class="auth-row">
        <div class="auth-field">
            <label for="UserName">{{ t('İstifadəçi adı') }}</label>
            <div class="auth-input">
                <i class="fa-solid fa-at"></i>
                <input id="UserName" name="UserName" value="{{ old('UserName') }}" autocomplete="off" autocapitalize="off" spellcheck="false" placeholder="ali.m" />
            </div>
            {{ ve('UserName') }}
        </div>

        <div class="auth-field">
            <label for="Email">Email</label>
            <div class="auth-input">
                <i class="fa-regular fa-envelope"></i>
                <input id="Email" name="Email" value="{{ old('Email') }}" type="email" autocomplete="off" placeholder="{{ t('ad@numune.az') }}" />
            </div>
            {{ ve('Email') }}
        </div>
    </div>

    <div class="auth-field">
        <label for="Password">{{ t('Şifrə') }}</label>
        <div class="auth-input auth-input--password">
            <i class="fa-solid fa-lock"></i>
            <input id="Password" name="Password" type="password" autocomplete="new-password" placeholder="{{ t('Güclü şifrə yaradın') }}" />
            <button type="button" class="auth-eye" data-toggle-password="Password" aria-label="{{ t('Şifrəni göstər') }}" aria-pressed="false">
                <i class="fa-regular fa-eye"></i>
            </button>
        </div>
        {{ ve('Password') }}
        <small class="auth-caps" data-caps-for="Password"><i class="fa-solid fa-triangle-exclamation"></i> {{ t('Caps Lock açıqdır') }}</small>
        @include('account._pwrules')
    </div>

    <div class="auth-field">
        <label for="ConfirmPassword">{{ t('Şifrə təkrarı') }}</label>
        <div class="auth-input auth-input--password">
            <i class="fa-solid fa-lock"></i>
            <input id="ConfirmPassword" name="ConfirmPassword" type="password" autocomplete="new-password" placeholder="{{ t('Şifrəni təkrar yazın') }}" />
            <button type="button" class="auth-eye" data-toggle-password="ConfirmPassword" aria-label="{{ t('Şifrəni göstər') }}" aria-pressed="false">
                <i class="fa-regular fa-eye"></i>
            </button>
        </div>
        {{ ve('ConfirmPassword') }}
        <small class="auth-match" data-match-for="ConfirmPassword" data-match-with="Password"><i></i><span></span></small>
    </div>

    <button type="submit" class="auth-btn">
        {{ t('Qeydiyyatdan keç') }} <i class="fa-solid fa-arrow-right"></i>
    </button>
</form>

<div class="auth-switch">
    {{ t('Artıq hesabınız var?') }} <a href="/Account/Login">{{ t('Daxil olun') }}</a>
</div>
@endsection
