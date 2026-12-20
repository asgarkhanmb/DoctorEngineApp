{{-- "Our specialists": one technician → wide card, several → grid. Home and About (services.css + about.css, inside .sv.ab) --}}
@php $team = collect($team ?? []); @endphp
@if ($team->count())
    <section class="container ab-team">
        <div class="sv-head wow fadeInUp" data-wow-delay="0.1s">
            <span class="sv-eyebrow">{{ t('Komandamız') }}</span>
            <h2>{{ t('Mütəxəssislərimiz') }}</h2>
            <p>{{ t('Mühərrikinizə baxacaq ustalarla tanış olun.') }}</p>
        </div>

        <div class="ab-team__grid {{ $team->count() === 1 ? 'is-single' : '' }}">
            @foreach ($team as $tm)
                @php $hasSocial = !empty($tm->FacebookUrl) || !empty($tm->InstagramUrl) || !empty($tm->TiktokUrl); @endphp
                <article class="ab-member wow fadeInUp" data-wow-delay="0.1s">
                    <div class="ab-member__photo">
                        <img src="/uploads/technicians/{{ $tm->Image }}" alt="{{ $tm->FullName }}" loading="lazy" />
                    </div>
                    <div class="ab-member__body">
                        @if ($team->count() === 1)
                            <span class="ab-member__role">{{ t($tm->Position) }}</span>
                            <h3>{{ $tm->FullName }}</h3>
                            @if (trim((string)$tm->Bio) !== '')
                                <p class="ab-member__note">{{ t($tm->Bio) }}</p>
                            @endif
                            <div class="ab-member__actions">
                                <a href="/Contact#chat" class="sv-btn sv-btn--primary"><i class="fa-regular fa-comments"></i> {{ t('Ustaya yaz') }}</a>
                                <a href="/Reservation" class="sv-btn sv-btn--light">{{ t('Rezervasiya et') }} <i class="fa-solid fa-arrow-right"></i></a>
                            </div>
                        @else
                            <h3>{{ $tm->FullName }}</h3>
                            <span class="ab-member__role">{{ t($tm->Position) }}</span>
                        @endif
                        @if ($hasSocial)
                            <div class="ab-member__social">
                                @if (!empty($tm->FacebookUrl))
                                    <a href="{{ $tm->FacebookUrl }}" target="_blank" rel="noopener" aria-label="{{ $tm->FullName }} — Facebook"><i class="fab fa-facebook-f"></i></a>
                                @endif
                                @if (!empty($tm->InstagramUrl))
                                    <a href="{{ $tm->InstagramUrl }}" target="_blank" rel="noopener" aria-label="{{ $tm->FullName }} — Instagram"><i class="fab fa-instagram"></i></a>
                                @endif
                                @if (!empty($tm->TiktokUrl))
                                    <a href="{{ $tm->TiktokUrl }}" target="_blank" rel="noopener" aria-label="{{ $tm->FullName }} — TikTok"><i class="fab fa-tiktok"></i></a>
                                @endif
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
