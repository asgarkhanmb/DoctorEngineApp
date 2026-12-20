@extends('layouts.app', ['title' => 'Rezervasiya'])

@section('content')
@include('partials.page-header', ['h' => 'Rezervasiya', 'sub' => 'Mühərrik diaqnostikası və təmiri üçün onlayn növbə götürün — gözləmədən, rahat.'])

@include('partials.inform-cards', ['informs' => $informs])
@include('partials.booking-form', ['services' => $services, 'serviceId' => $serviceId])

@if (!empty($contactPhone->PhoneNumber ?? null))
    @php $tel = str_replace(' ', '', $contactPhone->PhoneNumber); @endphp
    <section class="rs-call">
        <div class="container">
            <div class="rs-call__box wow fadeInUp" data-wow-delay="0.1s">
                <div class="rs-call__text">
                    @if (trim((string)$contactPhone->Subtitle) !== '')
                        <span class="rs-call__eyebrow">{{ t($contactPhone->Subtitle) }}</span>
                    @endif
                    <h2>{{ t($contactPhone->Title) }}</h2>
                    <p>{{ t($contactPhone->Description) }}</p>
                </div>
                <a class="rs-call__btn" href="tel:{{ $tel }}">
                    <span class="rs-call__icon"><i class="fa fa-phone-alt"></i></span>
                    <span class="rs-call__num">
                        <small>{{ t('İndi zəng edin') }}</small>
                        <strong>{{ $contactPhone->PhoneNumber }}</strong>
                    </span>
                    <i class="fa-solid fa-arrow-right rs-call__arrow" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>
@endif
@endsection
