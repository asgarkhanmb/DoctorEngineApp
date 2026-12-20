{{-- "About" block: video left, text right, ticks, buttons, phone and address. Home and About pages (services.css + about.css, inside .sv.ab) --}}
@php
    $contact = contact();
    $phone = $contact->Phone ?? null;
    $telHref = trim((string)$phone) === '' ? null : 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
    $informs = collect($informs ?? []);
    $isHome = $isHome ?? false;
@endphp

<section class="container ab-hero">
    @if (!empty($videoPath))
        <div class="ab-hero__media wow fadeInUp" data-wow-delay="0.1s">
            @include('partials.video-frame', ['src' => '/' . ltrim(preg_replace('#^~/#', '', $videoPath), '/')])
        </div>
    @endif

    <div class="ab-hero__text wow fadeInUp" data-wow-delay="0.2s">
        <span class="sv-eyebrow">{{ t('Haqqımızda') }}</span>
        <h2>{{ t($aboutTitle ?? '') }}</h2>
        @if (trim((string)($aboutDescription ?? '')) !== '')
            <p class="ab-lead">{{ t($aboutDescription) }}</p>
        @endif

        @if ($informs->count())
            <ul class="ab-ticks">
                @foreach ($informs as $inf)
                    <li><i class="fa-solid fa-check"></i> {{ t($inf->Title) }}</li>
                @endforeach
            </ul>
        @endif

        <div class="ab-hero__actions">
            <a href="/Reservation" class="sv-btn sv-btn--primary sv-btn--lg">
                {{ t('Rezervasiya et') }} <i class="fa-solid fa-arrow-right"></i>
            </a>
            @if ($isHome)
                <a href="/About" class="sv-btn sv-btn--ghost sv-btn--lg">{{ t('Daha ətraflı') }}</a>
            @else
                <a href="/Service" class="sv-btn sv-btn--ghost sv-btn--lg">{{ t('Xidmətlərimiz') }}</a>
            @endif
        </div>

        @if ($contact && ($telHref || trim((string)$contact->Address) !== ''))
            <ul class="ab-contact">
                @if ($telHref)
                    <li>
                        <span class="ab-contact__icon"><i class="fa-solid fa-phone"></i></span>
                        <span><small>{{ t('Zəng edin') }}</small><a href="{{ $telHref }}">{{ $phone }}</a></span>
                    </li>
                @endif
                @if (trim((string)$contact->Address) !== '')
                    <li>
                        <span class="ab-contact__icon"><i class="fa-solid fa-location-dot"></i></span>
                        <span><small>{{ t('Ünvan') }}</small><a href="/Contact">{{ t($contact->Address) }}</a></span>
                    </li>
                @endif
            </ul>
        @endif
    </div>
</section>
