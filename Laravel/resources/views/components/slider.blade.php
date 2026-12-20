@php
    $interval = 6000; // ms — same as the progress line in CSS (--de-hero-interval)
    $slides = \Illuminate\Support\Facades\DB::table('Sliders')->where('SoftDeleted', 0)->orderBy('Id')->get();
    $multiple = $slides->count() > 1;
@endphp

<section class="de-hero" aria-roledescription="carousel" aria-label="{{ t('Əsas slayder') }}" style="--de-hero-interval:{{ $interval }}ms">

    @if ($slides->isEmpty())
        <div class="de-hero__slide is-static">
            <img class="de-hero__bg" src="/assets/img/bmwserv.jpg" alt="" fetchpriority="high" />
            <div class="de-hero__overlay"></div>
            <div class="container de-hero__content">
                <div class="de-hero__text">
                    <span class="de-hero__badge">{{ t('Avto xidmətlər') }}</span>
                    <h1 class="de-hero__title">{{ t('Dizel və benzin mühərriklərinin peşəkar təmiri') }}</h1>
                    <div class="de-hero__actions">
                        <a href="/Reservation" class="btn btn-primary de-hero__cta">{{ t('Rezervasiya') }} <i class="fa fa-arrow-right ms-2"></i></a>
                        <a href="/Contact#chat" class="btn de-hero__ghost"><i class="fa-regular fa-comments me-2"></i> {{ t('Usta ilə yazış') }}</a>
                    </div>
                </div>
            </div>
        </div>
    @else
        <div id="header-carousel" class="carousel slide carousel-fade"
             data-bs-ride="{{ $multiple ? 'carousel' : 'false' }}"
             data-bs-interval="{{ $interval }}"
             data-bs-pause="hover"
             data-bs-touch="true">

            @if ($multiple)
                <div class="carousel-indicators de-hero__dots">
                    @foreach ($slides as $i => $s)
                        <button type="button" data-bs-target="#header-carousel" data-bs-slide-to="{{ $i }}"
                                class="{{ $i === 0 ? 'active' : '' }}" @if ($i === 0) aria-current="true" @endif
                                aria-label="{{ t('Slayd {0}', $i + 1) }}"></button>
                    @endforeach
                </div>
            @endif

            <div class="carousel-inner">
                @foreach ($slides as $i => $s)
                    @php $first = $i === 0; @endphp
                    <div class="carousel-item de-hero__slide {{ $first ? 'active' : '' }}" role="group" aria-roledescription="slide" aria-label="{{ $i + 1 }} / {{ $slides->count() }}">

                        <img class="de-hero__bg" src="/uploads/sliders/{{ $s->Image1 }}" alt=""
                             loading="{{ $first ? 'eager' : 'lazy' }}" fetchpriority="{{ $first ? 'high' : 'low' }}" decoding="async" />
                        <div class="de-hero__overlay"></div>

                        <div class="container de-hero__content">
                            <div class="row align-items-center g-4">
                                <div class="col-lg-7">
                                    <div class="de-hero__text">
                                        <span class="de-hero__badge">{{ t($s->Title) }}</span>
                                        @if ($first)
                                            <h1 class="de-hero__title">{{ t($s->Subtitle) }}</h1>
                                        @else
                                            <h2 class="de-hero__title">{{ t($s->Subtitle) }}</h2>
                                        @endif
                                        <div class="de-hero__actions">
                                            <a href="/Reservation" class="btn btn-primary de-hero__cta">
                                                {{ t('Rezervasiya') }} <i class="fa fa-arrow-right ms-2"></i>
                                            </a>
                                            <a href="/Contact#chat" class="btn de-hero__ghost">
                                                <i class="fa-regular fa-comments me-2"></i> {{ t('Usta ilə yazış') }}
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if ($multiple)
                            <div class="de-hero__progress" aria-hidden="true"><span></span></div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($multiple)
                <button class="carousel-control-prev de-hero__nav" type="button" data-bs-target="#header-carousel" data-bs-slide="prev">
                    <span class="de-hero__nav-icon" aria-hidden="true"><i class="fa-solid fa-chevron-left"></i></span>
                    <span class="visually-hidden">{{ t('Əvvəlki') }}</span>
                </button>
                <button class="carousel-control-next de-hero__nav" type="button" data-bs-target="#header-carousel" data-bs-slide="next">
                    <span class="de-hero__nav-icon" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                    <span class="visually-hidden">{{ t('Növbəti') }}</span>
                </button>
            @endif
        </div>
    @endif

    <a href="#de-after-hero" class="de-hero__scroll" aria-label="{{ t('Aşağı sürüşdür') }}"><span></span></a>
</section>
<div id="de-after-hero"></div>
