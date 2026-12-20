@extends('layouts.app', ['title' => 'Ana Səhifə'])

@section('css')
    <link rel="stylesheet" href="{{ av('/css/services.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/about.css') }}" />
    <link rel="stylesheet" href="{{ av('/css/de-features.css') }}" />
@endsection

@section('scripts')
    <script src="{{ av('/js/services.js') }}"></script>
    <script src="{{ av('/js/features/home-reviews.js') }}"></script>
@endsection

@section('content')
<main>

    @include('components.slider')

    @include('partials.service-marquee', ['categories' => $categories])

    @include('partials.inform-cards', ['informs' => $informs])

    @if ($about)
        <div class="sv ab ab-home">
            @include('partials.about-hero', ['aboutTitle' => $about->Title, 'aboutDescription' => $about->Description, 'videoPath' => $about->VideoPath, 'informs' => $informs, 'isHome' => true])
        </div>
    @endif

    <section class="sv sv-home">
        <div class="container">
            <div class="sv-home__head wow fadeInUp" data-wow-delay="0.1s">
                <div>
                    <span class="sv-eyebrow">{{ t('Xidmətlərimiz') }}</span>
                    <h2>{{ t('Xidmətlərimizi araşdırın') }}</h2>
                    <p>{{ t('Videolara baxın, işin necə görüldüyünü görün və uyğun xidməti bir kliklə rezervasiya edin.') }}</p>
                </div>
                <a href="/Service" class="sv-btn sv-btn--ghost">
                    {{ t('Bütün xidmətlər') }} <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            {{-- only the 3 newest services here (newest first); all of them on the Services page --}}
            @include('partials.service-grid', ['categories' => array_slice(array_reverse($categories), 0, 3), 'reserveIds' => $reserveIds, 'limit' => 3])
        </div>
    </section>

    @include('partials.booking-form', ['services' => $services, 'serviceId' => 0])

    <div class="sv ab ab-home-team">
        @include('partials.team-section', ['team' => $technicians])
    </div>

    <div data-de-reviews></div>
</main>
@endsection
