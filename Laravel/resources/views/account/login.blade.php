@extends('layouts.auth', ['title' => 'Daxil ol'])
@php $returnUrl = (string)request()->query('ReturnUrl', request()->query('returnUrl', '')); @endphp
@section('content')
<div class="auth-head">
    <div class="auth-head__icon"><i class="fa-solid fa-right-to-bracket"></i></div>
    <h1>{{ t('Xoş gəlmisiniz') }}</h1>
    <p>{{ t('Hesabınıza daxil olun və usta ilə əlaqədə qalın.') }}</p>
</div>

<form action="/Account/Login{{ $returnUrl !== '' ? '?returnUrl=' . rawurlencode($returnUrl) : '' }}" method="post"
      class="auth-form" novalidate data-loading-text="{{ t('Daxil olunur…') }}">
    {{ af() }}
    @if (session('SuccessMessage'))
        <div class="auth-alert auth-alert--ok" role="status">
            <i class="fa-solid fa-circle-check"></i>
            <span>{{ session('SuccessMessage') }}</span>
        </div>
    @endif

    {{ vsum() }}

    <div class="auth-field">
        <label for="EmailOrUsername">{{ t('Email və ya istifadəçi adı') }}</label>
        <div class="auth-input">
            <i class="fa-regular fa-user"></i>
            <input id="EmailOrUsername" name="EmailOrUsername" value="{{ old('EmailOrUsername') }}" autocomplete="off" autofocus placeholder="{{ t('ad@numune.az') }}" />
        </div>
        {{ ve('EmailOrUsername') }}
    </div>

    <div class="auth-field">
        <label for="Password">{{ t('Şifrə') }}</label>
        <div class="auth-input auth-input--password">
            <i class="fa-solid fa-lock"></i>
            <input id="Password" name="Password" type="password" autocomplete="current-password" placeholder="••••••••" />
            <button type="button" class="auth-eye" data-toggle-password="Password" aria-label="{{ t('Şifrəni göstər') }}" aria-pressed="false">
                <i class="fa-regular fa-eye"></i>
            </button>
        </div>
        {{ ve('Password') }}
        <small class="auth-caps" data-caps-for="Password"><i class="fa-solid fa-triangle-exclamation"></i> {{ t('Caps Lock açıqdır') }}</small>
    </div>

    <div class="auth-options">
        <label class="auth-check">
            <input id="RememberMe" name="RememberMe" type="checkbox" value="true" @checked(old('RememberMe')) />
            {{ t('Məni xatırla') }}
        </label>
        <a href="/Account/ForgotPassword">{{ t('Şifrəni unutmusunuz?') }}</a>
    </div>

    <button type="submit" class="auth-btn">
        {{ t('Daxil ol') }} <i class="fa-solid fa-arrow-right"></i>
    </button>
</form>

<div class="auth-switch">
    {{ t('Hesabınız yoxdur?') }} <a href="/Account/Register">{{ t('Qeydiyyatdan keçin') }}</a>
</div>
@endsection
