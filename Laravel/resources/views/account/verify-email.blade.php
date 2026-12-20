@extends('layouts.auth', ['title' => 'Emaili təsdiqləyin'])
@section('content')
<div class="auth-head">
    <div class="auth-head__icon"><i class="fa-regular fa-envelope-open"></i></div>
    <h1>{{ t('Emailinizi yoxlayın') }}</h1>
    <p>{{ t('Qeydiyyat uğurla tamamlandı! Email ünvanınıza təsdiq linki göndərdik.') }}</p>
</div>

<div class="auth-form">
    <div class="auth-alert auth-alert--ok" role="status">
        <i class="fa-solid fa-circle-check"></i>
        <span>{{ lh('Məktubdakı {0} linkinə klik edin, sonra hesabınıza daxil ola bilərsiniz.', '<strong>“' . e(t('Təsdiqlə')) . '”</strong>') }}</span>
    </div>
    <small class="auth-hint">
        <i class="fa-regular fa-lightbulb"></i>
        {{ t('Məktubu görmürsünüz? “Spam” və ya “Promotions” qovluğunu yoxlayın.') }}
    </small>
    <a href="/Account/Login" class="auth-btn">{{ t('Daxil ol') }} <i class="fa-solid fa-arrow-right"></i></a>
    <a href="/" class="auth-btn auth-btn--ghost">{{ t('Ana səhifəyə qayıt') }}</a>
</div>
@endsection
