@extends('layouts.auth', ['title' => 'Yeni şifrə'])
@section('content')
<div class="auth-head">
    <div class="auth-head__icon"><i class="fa-solid fa-shield-halved"></i></div>
    <h1>{{ t('Yeni şifrə təyin edin') }}</h1>
    <p>{{ t('Hesabınız üçün yeni, güclü şifrə yaradın.') }}</p>
</div>

<form action="/Account/ResetPassword" method="post" class="auth-form" novalidate data-loading-text="{{ t('Yadda saxlanılır…') }}">
    {{ af() }}
    {{ vsum() }}
    <input type="hidden" id="Email" name="Email" value="{{ old('Email', $email ?? '') }}" />
    <input type="hidden" id="Token" name="Token" value="{{ old('Token', $token ?? '') }}" />

    <div class="auth-field">
        <label for="Password">{{ t('Yeni şifrə') }}</label>
        <div class="auth-input auth-input--password">
            <i class="fa-solid fa-lock"></i>
            <input id="Password" name="Password" type="password" autocomplete="new-password" autofocus placeholder="{{ t('Yeni şifrə') }}" />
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
        {{ t('Şifrəni yenilə') }} <i class="fa-solid fa-check"></i>
    </button>
</form>

<div class="auth-switch">
    <a href="/Account/Login"><i class="fa-solid fa-arrow-left"></i> {{ t('Girişə qayıt') }}</a>
</div>
@endsection
