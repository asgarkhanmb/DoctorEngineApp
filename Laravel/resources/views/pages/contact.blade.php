@extends('layouts.app', ['title' => 'Əlaqə', 'inlineChat' => true])
@php
    $phone = $contact->Phone ?? null;
    $email = $contact->Email ?? null;
@endphp

@section('content')
@include('partials.page-header', ['h' => 'Əlaqə', 'sub' => 'Sualınız var? Usta ilə canlı yazışın, zəng edin və ya mesaj göndərin.'])

<div class="container-xxl py-5" id="chat">
    <div class="container">

        <div class="text-center mb-4 wow fadeInUp" data-wow-delay="0.1s">
            <h6 class="text-primary text-uppercase">{{ t('Canlı Əlaqə') }}</h6>
            <h2 class="mb-3">{{ t('Usta ilə Birbaşa Yazışın') }}</h2>
            <p class="mb-0">{{ t('Probleminizi yazın, şəkil və ya video göndərin — ustalarımız tezliklə cavab verəcək.') }}</p>
        </div>

        @include('partials.chat-widget')

    </div>
</div>

<div class="container-xxl py-5">
    <div class="container">

        <div class="text-center mb-5 wow fadeInUp" data-wow-delay="0.1s">
            <h6 class="text-primary text-uppercase">{{ t('Bizimlə Əlaqə') }}</h6>
            <h1 class="mb-0">{{ t('İstənilən sual üçün əlaqə saxlayın') }}</h1>
        </div>

        <div class="row g-4 mb-4">

            <div class="col-lg-4 wow fadeInUp" data-wow-delay="0.1s">
                <div class="de-contact-card">
                    <span class="de-contact-card__icon"><i class="fa-solid fa-location-dot"></i></span>
                    <div>
                        <h5>{{ t('Ünvan') }}</h5>
                        <p>{{ isset($contact->Address) ? t($contact->Address) : '—' }}</p>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 wow fadeInUp" data-wow-delay="0.2s">
                <div class="de-contact-card">
                    <span class="de-contact-card__icon"><i class="fa-solid fa-phone"></i></span>
                    <div>
                        <h5>{{ t('Telefon') }}</h5>
                        @if (!empty($phone))
                            <a href="tel:{{ str_replace(' ', '', $phone) }}">{{ $phone }}</a>
                        @else
                            <p>—</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4 wow fadeInUp" data-wow-delay="0.3s">
                <div class="de-contact-card">
                    <span class="de-contact-card__icon"><i class="fa-solid fa-envelope"></i></span>
                    <div>
                        <h5>Email</h5>
                        @if (!empty($email))
                            <a href="mailto:{{ $email }}">{{ $email }}</a>
                        @else
                            <p>—</p>
                        @endif
                    </div>
                </div>
            </div>

        </div>

        <div class="row g-4">

            <div class="col-lg-6 wow fadeInUp" data-wow-delay="0.1s">
                @if ($map)
                    {{-- toxunanda Waze / Google Maps / Yandex ... seçimi (public/js/nav-chooser.js) --}}
                    <div class="de-map-nav" data-de-nav data-map-url="{{ $map->MapUrl }}" data-address="{{ t($map->Address) }}">
                        <iframe class="de-map" src="{{ $map->MapUrl }}" title="{{ t('Xəritə: {0}', t($map->Address)) }}"
                                loading="lazy" referrerpolicy="no-referrer-when-downgrade" tabindex="-1"></iframe>
                    </div>
                @endif
            </div>

            <div class="col-lg-6 wow fadeInUp" data-wow-delay="0.2s" id="contact-form">
                <div class="de-form-card">
                    <h4>{{ t('Mesaj göndərin') }}</h4>
                    <p class="lead-sm">{{ t('Formu doldurun, ən qısa zamanda sizinlə əlaqə saxlayacağıq.') }}</p>

                    <form action="/Contact/SendMessage" method="post" novalidate data-de-loading="{{ t('Göndərilir…') }}">
                        {{ af() }}

                        @if (session('SuccessMessage'))
                            <div class="alert alert-success d-flex align-items-center gap-2" role="status">
                                <i class="fa-solid fa-circle-check"></i> {{ session('SuccessMessage') }}
                            </div>
                        @endif

                        @if (summary_errors())
                            <div class="alert alert-danger py-2 mb-3" role="alert"><ul class="mb-0">@foreach (summary_errors() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                        @endif

                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="Message_FullName">{{ t('Ad Soyad') }}</label>
                                <input id="Message_FullName" name="Message.FullName" value="{{ old('Message_FullName') }}" class="form-control" autocomplete="off" placeholder="{{ t('Adınız') }}" />
                                <span class="text-danger">{{ field_error('Message_FullName') }}</span>
                            </div>
                            <div class="col-sm-6">
                                <label for="Message_Email">Email</label>
                                <input id="Message_Email" name="Message.Email" value="{{ old('Message_Email') }}" type="email" class="form-control" autocomplete="off" placeholder="{{ t('ad@numune.az') }}" />
                                <span class="text-danger">{{ field_error('Message_Email') }}</span>
                            </div>
                            <div class="col-12">
                                <label for="Message_Subject">{{ t('Mövzu') }}</label>
                                <input id="Message_Subject" name="Message.Subject" value="{{ old('Message_Subject') }}" class="form-control" placeholder="{{ t('Məs: Mühərrik diaqnostikası') }}" />
                                <span class="text-danger">{{ field_error('Message_Subject') }}</span>
                            </div>
                            <div class="col-12">
                                <label for="Message_Message">{{ t('Mesaj') }}</label>
                                <textarea id="Message_Message" name="Message.Message" class="form-control" rows="4" placeholder="{{ t('Mesajınızı yazın…') }}">{{ old('Message_Message') }}</textarea>
                                <span class="text-danger">{{ field_error('Message_Message') }}</span>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary w-100 py-3">
                                    <i class="fa-regular fa-paper-plane me-2"></i> {{ t('Göndər') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection

@section('scripts')
    <script src="{{ av('/js/nav-chooser.js') }}"></script>
@endsection
