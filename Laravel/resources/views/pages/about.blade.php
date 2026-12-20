@extends('layouts.app', ['title' => 'Haqqımızda'])
@php
    $phone = $contact->Phone ?? null;
    $telHref = trim((string)$phone) === '' ? null : 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
@endphp

@section('css')
    <link rel="stylesheet" href="{{ av('/css/services.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/about.css') }}" />
@endsection

@section('content')
@include('partials.page-header', ['h' => 'Haqqımızda', 'sub' => 'Mühərrik təmirində təcrübə, müasir avadanlıq və hər müştəriyə fərdi yanaşma.'])

<div class="sv ab">

    @include('partials.about-hero', ['aboutTitle' => $about->Title ?? null, 'aboutDescription' => $about->Description ?? null, 'videoPath' => $about->VideoPath ?? null, 'informs' => $informs])

    @if ($informs->count())
        <section class="ab-why">
            <div class="container">
                <div class="sv-head wow fadeInUp" data-wow-delay="0.1s">
                    <span class="sv-eyebrow">{{ t('Niyə biz?') }}</span>
                    <h2>{{ t('Üstünlüklərimiz') }}</h2>
                    <p>{{ t('Avtomobilinizi etibar edə biləcəyiniz səbəblər.') }}</p>
                </div>

                <div class="ab-why__grid">
                    @foreach ($informs as $i => $inf)
                        @php
                            // the admin writes the description comma separated: "Peşəkar baxım,Etibarlı nəticə" → list
                            $points = array_values(array_filter(array_map('trim', explode(',', t($inf->Description))), fn ($p) => $p !== ''));
                        @endphp
                        <article class="ab-why__card wow fadeInUp" data-wow-delay="{{ number_format($i * 0.1 + 0.1, 1, '.', '') }}s">
                            <div class="ab-why__top">
                                @if (!empty($inf->Icon))
                                    <span class="ab-why__icon">@include('partials.inform-icon', ['icon' => $inf->Icon])</span>
                                @endif
                                <span class="ab-why__num" aria-hidden="true">0{{ $i + 1 }}</span>
                            </div>
                            <h3>{{ t($inf->Title) }}</h3>
                            @if (count($points) > 1)
                                <ul>
                                    @foreach ($points as $p)
                                        <li>{{ $p }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p>{{ t($inf->Description) }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @include('partials.team-section', ['team' => $technicians])

    <section class="container sv-cta-wrap ab-cta-wrap">
        <div class="sv-cta wow fadeInUp" data-wow-delay="0.1s">
            <div>
                <h2>{{ t('Mühərrikinizlə bağlı sualınız var?') }}</h2>
                <p>{{ t('Bizə zəng edin, usta ilə yazışın və ya elə indi rezervasiya edin — vaxtınıza qənaət edin.') }}</p>
            </div>
            <div class="sv-cta__actions">
                <a href="/Reservation" class="sv-btn sv-btn--primary sv-btn--lg">{{ t('Rezervasiya et') }} <i class="fa-solid fa-arrow-right"></i></a>
                @if ($telHref)
                    <a href="{{ $telHref }}" class="sv-btn sv-btn--light sv-btn--lg"><i class="fa-solid fa-phone"></i> {{ t('Zəng et') }}</a>
                @endif
                <a href="/Contact#chat" class="sv-btn sv-btn--light sv-btn--lg"><i class="fa-regular fa-comments"></i> {{ t('Usta ilə çat') }}</a>
            </div>
        </div>
    </section>
</div>
@endsection
