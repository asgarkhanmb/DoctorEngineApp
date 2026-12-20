@extends('layouts.app', ['title' => 'Hesab ayarları'])
@php
    $success = session('ProfileSuccess');
    $error = session('ProfileError');
    $initial = trim((string)$u->FullName) === '' ? '?' : mb_strtoupper(mb_substr(trim($u->FullName), 0, 1));
    $hasImage = !empty($u->ProfileImage);
    $vals = ['Info_FullName' => $u->FullName, 'Info_UserName' => $u->UserName];
    $errs = session('errors');
    $serverTab = '';
    if ($errs) {
        $keys = implode(',', $errs->keys());
        $serverTab = str_contains($keys, 'Email_') ? 'email' : (str_contains($keys, 'Password_') ? 'password' : (str_contains($keys, 'Info_') ? 'profile' : ''));
    }
@endphp

@section('css')
    <link rel="stylesheet" href="{{ av('/css/profile.css') }}" />
@endsection

@section('content')
@include('partials.page-header', ['h' => 'Hesab ayarları', 'sub' => 'Profil məlumatlarınızı, email ünvanınızı və şifrənizi idarə edin.'])

<div class="container py-5">
    <div class="ds" data-server-tab="{{ $serverTab }}">

        <!-- ================= SOL MENYU ================= -->
        <aside class="ds-side">
            <div class="ds-user">
                @if ($hasImage)
                    <img class="ds-avatar" src="/uploads/avatars/{{ $u->ProfileImage }}" alt="" />
@else
                    <span class="ds-avatar" aria-hidden="true">{{ $initial }}</span>
@endif
                <div class="ds-user__text">
                    <strong>{{ $u->FullName }}</strong>
                    <small>&#64;{{ $u->UserName }}</small>
                </div>
            </div>

            <nav class="ds-nav" role="tablist" aria-label="{{ t('Ayarlar bölmələri') }}">
                <button type="button" class="ds-nav__item" role="tab" id="tab-profile" data-tab="profile" aria-controls="panel-profile" aria-selected="true">
                    <i class="fa-regular fa-user"></i>
                    <span><b>{{ t('Profil') }}</b><small>{{ t('Şəkil, ad, istifadəçi adı') }}</small></span>
                </button>
                <button type="button" class="ds-nav__item" role="tab" id="tab-email" data-tab="email" aria-controls="panel-email" aria-selected="false">
                    <i class="fa-regular fa-envelope"></i>
                    <span><b>Email</b><small>{{ t('Email ünvanının dəyişdirilməsi') }}</small></span>
                </button>
                <button type="button" class="ds-nav__item" role="tab" id="tab-password" data-tab="password" aria-controls="panel-password" aria-selected="false">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span><b>{{ t('Təhlükəsizlik') }}</b><small>{{ t('Şifrənin dəyişdirilməsi') }}</small></span>
                </button>
            </nav>

            <form action="/Account/Logout" method="post" class="ds-logout">
{{ af() }}
                <button type="submit" class="ds-nav__item is-danger">
                    <i class="fa-solid fa-arrow-right-from-bracket"></i>
                    <span><b>{{ t('Çıxış') }}</b></span>
                </button>
            </form>
        </aside>

        <!-- ================= SAĞ TƏRƏF ================= -->
        <main class="ds-main">

            @if ($success)
                <div class="ds-alert is-ok" role="status">
                    <i class="fa-solid fa-circle-check"></i><span>{{ $success }}</span>
                </div>
@endif
            @if ($error)
                <div class="ds-alert is-error" role="alert">
                    <i class="fa-solid fa-triangle-exclamation"></i><span>{{ $error }}</span>
                </div>
@endif
            <!-- ---------- PROFİL ---------- -->
            <section class="ds-panel" id="panel-profile" role="tabpanel" aria-labelledby="tab-profile">
                <header class="ds-panel__head">
                    <h2>{{ t('Profil') }}</h2>
                    <p>{{ t('Bu məlumatlar çatda və hesabınızda göstərilir.') }}</p>
                </header>

                <!-- Şəkil -->
                <div class="ds-row">
                    <div class="ds-row__label">
                        <h3>{{ t('Profil şəkli') }}</h3>
                        <p>{{ t('JPG, PNG və ya WEBP, maksimum 5 MB.') }}</p>
                    </div>
                    <div class="ds-row__control">
                        <div class="ds-photo">
                            @if ($hasImage)
                                <img class="ds-avatar ds-avatar--lg" src="/uploads/avatars/{{ $u->ProfileImage }}" alt="{{ t('Profil şəkli') }}" />
@else
                                <span class="ds-avatar ds-avatar--lg" aria-hidden="true">{{ $initial }}</span>
@endif
                            <div class="ds-photo__actions">
                                <form action="/Account/UploadAvatar" method="post" enctype="multipart/form-data" id="avatarForm">
{{ af() }}
                                    <label class="ds-btn ds-btn--primary" for="avatarInput">
                                        <i class="fa-solid fa-camera"></i> {{ $hasImage ? t('Şəkli dəyiş') : t('Şəkil yüklə') }}
                                    </label>
                                    <input type="file" name="photo" id="avatarInput" accept=".jpg,.jpeg,.png,.webp" class="visually-hidden" />
                                </form>
                                @if ($hasImage)
                                    <form action="/Account/RemoveAvatar" method="post">
{{ af() }}
                                        <button type="submit" class="ds-btn ds-btn--ghost">
                                            <i class="fa-regular fa-trash-can"></i> {{ t('Sil') }}
                                        </button>
                                    </form>
@endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Ad və istifadəçi adı -->
                <form action="/Account/UpdateProfile" method="post" novalidate>
{{ af() }}
                    <div class="ds-row">
                        <div class="ds-row__label">
                            <h3><label for="Info_FullName">{{ t('Ad Soyad') }}</label></h3>
                            <p>{{ t('Tam adınız.') }}</p>
                        </div>
                        <div class="ds-row__control">
                            <div class="ds-input">
                                <i class="fa-regular fa-id-card"></i>
                                <input id="Info_FullName" name="Info.FullName" value="{{ old('Info_FullName', $vals['Info_FullName'] ?? '') }}" autocomplete="name" />
                            </div>
                            <span class="ds-error">{{ field_error('Info_FullName') }}</span>
                        </div>
                    </div>

                    <div class="ds-row">
                        <div class="ds-row__label">
                            <h3><label for="Info_UserName">{{ t('İstifadəçi adı') }}</label></h3>
                            <p>{{ t('Latın hərfləri, rəqəm və . _ - (3–30 simvol).') }}</p>
                        </div>
                        <div class="ds-row__control">
                            <div class="ds-input">
                                <i class="fa-solid fa-at"></i>
                                <input id="Info_UserName" name="Info.UserName" value="{{ old('Info_UserName', $vals['Info_UserName'] ?? '') }}" autocomplete="username" />
                            </div>
                            <span class="ds-error">{{ field_error('Info_UserName') }}</span>
                        </div>
                    </div>

                    <footer class="ds-panel__foot">
                        <button type="submit" class="ds-btn ds-btn--primary">
                            <i class="fa-solid fa-floppy-disk"></i> {{ t('Yadda saxla') }}
                        </button>
                    </footer>
                </form>
            </section>

            <!-- ---------- EMAIL ---------- -->
            <section class="ds-panel" id="panel-email" role="tabpanel" aria-labelledby="tab-email" hidden>
                <header class="ds-panel__head">
                    <h2>{{ t('Email ünvanı') }}</h2>
                    <p>{{ t('Yeni ünvana təsdiq linki göndəriləcək. Email yalnız linkə klik etdikdən sonra dəyişəcək.') }}</p>
                </header>

                <div class="ds-row">
                    <div class="ds-row__label">
                        <h3>{{ t('Hazırkı email') }}</h3>
                        <p>{{ t('Giriş və bildirişlər üçün.') }}</p>
                    </div>
                    <div class="ds-row__control">
                        <div class="ds-current">
                            <i class="fa-regular fa-envelope"></i>
                            <span>{{ $u->Email }}</span>
                            <em class="ds-badge"><i class="fa-solid fa-check"></i> {{ t('Təsdiqlənib') }}</em>
                        </div>
                    </div>
                </div>

                <form action="/Account/ChangeEmail" method="post" novalidate>
{{ af() }}
                    <div class="ds-row">
                        <div class="ds-row__label">
                            <h3><label for="Email_NewEmail">{{ t('Yeni email') }}</label></h3>
                            <p>{{ t('Təsdiq linki bu ünvana gələcək.') }}</p>
                        </div>
                        <div class="ds-row__control">
                            <div class="ds-input">
                                <i class="fa-regular fa-envelope"></i>
                                <input id="Email_NewEmail" name="Email.NewEmail" type="email" value="{{ old('Email_NewEmail', $vals['Email_NewEmail'] ?? '') }}" autocomplete="email" placeholder="{{ t('yeni@email.com') }}" />
                            </div>
                            <span class="ds-error">{{ field_error('Email_NewEmail') }}</span>
                        </div>
                    </div>

                    <div class="ds-row">
                        <div class="ds-row__label">
                            <h3><label for="Email_CurrentPassword">{{ t('Hazırkı şifrə') }}</label></h3>
                            <p>{{ t('Təhlükəsizlik üçün şifrənizi təsdiqləyin.') }}</p>
                        </div>
                        <div class="ds-row__control">
                            <div class="ds-input ds-input--password">
                                <i class="fa-solid fa-lock"></i>
                                <input id="Email_CurrentPassword" name="Email.CurrentPassword" type="password" autocomplete="current-password" />
                                <button type="button" class="ds-eye" aria-label="{{ t('Şifrəni göstər') }}"><i class="fa-regular fa-eye"></i></button>
                            </div>
                            <span class="ds-error">{{ field_error('Email_CurrentPassword') }}</span>
                        </div>
                    </div>

                    <footer class="ds-panel__foot">
                        <button type="submit" class="ds-btn ds-btn--primary">
                            <i class="fa-regular fa-paper-plane"></i> {{ t('Təsdiq linki göndər') }}
                        </button>
                    </footer>
                </form>
            </section>

            <!-- ---------- ŞİFRƏ ---------- -->
            <section class="ds-panel" id="panel-password" role="tabpanel" aria-labelledby="tab-password" hidden>
                <header class="ds-panel__head">
                    <h2>{{ t('Təhlükəsizlik') }}</h2>
                    <p>{{ t('Güclü şifrə: böyük və kiçik hərf, rəqəm və xüsusi simvol.') }}</p>
                </header>

                <form action="/Account/ChangePassword" method="post" novalidate>
{{ af() }}
                    <div class="ds-row">
                        <div class="ds-row__label">
                            <h3><label for="Password_CurrentPassword">{{ t('Hazırkı şifrə') }}</label></h3>
                            <p>{{ t('İndi istifadə etdiyiniz şifrə.') }}</p>
                        </div>
                        <div class="ds-row__control">
                            <div class="ds-input ds-input--password">
                                <i class="fa-solid fa-lock"></i>
                                <input id="Password_CurrentPassword" name="Password.CurrentPassword" type="password" autocomplete="current-password" />
                                <button type="button" class="ds-eye" aria-label="{{ t('Şifrəni göstər') }}"><i class="fa-regular fa-eye"></i></button>
                            </div>
                            <span class="ds-error">{{ field_error('Password_CurrentPassword') }}</span>
                        </div>
                    </div>

                    <div class="ds-row">
                        <div class="ds-row__label">
                            <h3><label for="Password_NewPassword">{{ t('Yeni şifrə') }}</label></h3>
                            <p>{{ t('Minimum 6 simvol.') }}</p>
                        </div>
                        <div class="ds-row__control">
                            <div class="ds-input ds-input--password">
                                <i class="fa-solid fa-key"></i>
                                <input id="Password_NewPassword" name="Password.NewPassword" type="password" autocomplete="new-password" />
                                <button type="button" class="ds-eye" aria-label="{{ t('Şifrəni göstər') }}"><i class="fa-regular fa-eye"></i></button>
                            </div>
                            <span class="ds-error">{{ field_error('Password_NewPassword') }}</span>
                            <ul class="ds-rules" id="pwRules" aria-label="{{ t('Şifrə tələbləri') }}">
                                <li data-rule="length">{{ t('6+ simvol') }}</li>
                                <li data-rule="upper">A–Z</li>
                                <li data-rule="lower">a–z</li>
                                <li data-rule="digit">0–9</li>
                                <li data-rule="symbol">! @ # $</li>
                            </ul>
                        </div>
                    </div>

                    <div class="ds-row">
                        <div class="ds-row__label">
                            <h3><label for="Password_ConfirmPassword">{{ t('Şifrə təkrarı') }}</label></h3>
                            <p>{{ t('Yeni şifrəni təkrar yazın.') }}</p>
                        </div>
                        <div class="ds-row__control">
                            <div class="ds-input ds-input--password">
                                <i class="fa-solid fa-key"></i>
                                <input id="Password_ConfirmPassword" name="Password.ConfirmPassword" type="password" autocomplete="new-password" />
                                <button type="button" class="ds-eye" aria-label="{{ t('Şifrəni göstər') }}"><i class="fa-regular fa-eye"></i></button>
                            </div>
                            <span class="ds-error">{{ field_error('Password_ConfirmPassword') }}</span>
                        </div>
                    </div>

                    <footer class="ds-panel__foot">
                        <button type="submit" class="ds-btn ds-btn--primary">
                            <i class="fa-solid fa-check"></i> {{ t('Şifrəni yenilə') }}
                        </button>
                    </footer>
                </form>
            </section>

        </main>
    </div>
</div>

@endsection

@section('scripts')
    <script>
        (function () {
            var root = document.querySelector('.ds');
            if (!root) return;
            var tabs = root.querySelectorAll('[data-tab]');
            var valid = ['profile', 'email', 'password'];

            function show(name, updateHash) {
                if (valid.indexOf(name) < 0) name = 'profile';
                tabs.forEach(function (t) {
                    var on = t.getAttribute('data-tab') === name;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-selected', on ? 'true' : 'false');
                    document.getElementById('panel-' + t.getAttribute('data-tab')).hidden = !on;
                });
                if (updateHash && history.replaceState) history.replaceState(null, '', '#' + name);
            }

            tabs.forEach(function (t) {
                t.addEventListener('click', function () { show(t.getAttribute('data-tab'), true); });
            });

            // Xəta olan forma > URL-dəki #bölmə > Profil
            show(root.getAttribute('data-server-tab') || location.hash.replace('#', ''), false);

            // Şifrəni göstər / gizlət
            root.querySelectorAll('.ds-eye').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var input = btn.parentElement.querySelector('input');
                    var hidden = input.type === 'password';
                    input.type = hidden ? 'text' : 'password';
                    btn.querySelector('i').className = hidden ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
                    btn.setAttribute('aria-label', hidden ? deT('Şifrəni gizlət') : deT('Şifrəni göstər'));
                });
            });

            // Şifrə tələbləri canlı yoxlanılır
            var pw = document.getElementById('Password_NewPassword');
            var rules = document.getElementById('pwRules');
            if (pw && rules) {
                var tests = {
                    length: function (v) { return v.length >= 6; },
                    upper: function (v) { return /[A-Z]/.test(v); },
                    lower: function (v) { return /[a-z]/.test(v); },
                    digit: function (v) { return /[0-9]/.test(v); },
                    symbol: function (v) { return /[^A-Za-z0-9]/.test(v); }
                };
                pw.addEventListener('input', function () {
                    rules.querySelectorAll('[data-rule]').forEach(function (li) {
                        li.classList.toggle('is-ok', tests[li.getAttribute('data-rule')](pw.value));
                    });
                });
            }

            // Profil şəkli: seçilən kimi yüklənir
            var input = document.getElementById('avatarInput');
            if (input) {
                input.addEventListener('change', function () {
                    var file = input.files && input.files[0];
                    if (!file) return;
                    if (file.size > 5 * 1024 * 1024) {
                        if (window.deUI) window.deUI.toast(deT('Şəkil ölçüsü maksimum 5 MB ola bilər.'), 'error');
                        input.value = '';
                        return;
                    }
                    document.getElementById('avatarForm').submit();
                });
            }
        })();
    </script>
@endsection
