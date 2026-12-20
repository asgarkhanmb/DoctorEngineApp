{{-- Service cards + video window. Home and Services pages (services.css + services.js, inside .sv).
     $categories (with ->SubServices), $reserveIds [catId => serviceId], $limit, $showFilter --}}
@php
    // one card per category: its video (the oldest if several); a category without a video is a "soon" card
    $items = collect($categories ?? [])->take(6)->map(fn ($c) => (object)['cat' => $c, 'sub' => $c->SubServices[0] ?? null])->values();
    $shown = isset($limit) && $limit ? $items->take($limit) : $items;
    $reserveIds = $reserveIds ?? [];
    $showFilter = $showFilter ?? false;
@endphp

@if ($items->isEmpty())
    <div class="sv-empty">
        <i class="fa-solid fa-screwdriver-wrench"></i>
        <p>{{ t('Xidmətlər tezliklə əlavə olunacaq.') }}</p>
    </div>
@else
    @if ($showFilter)
        <div class="sv-filter" role="toolbar" aria-label="{{ t('Kateqoriyaya görə süz') }}">
            <button type="button" class="sv-chip is-active" data-filter="all" aria-pressed="true">
                {{ t('Hamısı') }} <span class="sv-chip__count">{{ $items->count() }}</span>
            </button>
            @foreach ($items as $it)
                <button type="button" class="sv-chip" data-filter="cat-{{ $it->cat->Id }}" aria-pressed="false">
                    @if (!empty($it->cat->Icon))
                        <img src="/uploads/categories/{{ $it->cat->Icon }}" alt="" width="20" height="20" />
                    @endif
                    {{ t($it->cat->Name) }}
                    @if (!$it->sub)
                        <span class="sv-chip__count">{{ t('tezliklə') }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    @endif

    <div class="sv-grid">
        @foreach ($shown as $it)
            @php
                $cat = $it->cat; $sub = $it->sub;
                $reserveId = $reserveIds[$cat->Id] ?? 0;
                $reserveUrl = $reserveId > 0 ? '/Reservation?serviceId=' . $reserveId : '/Reservation';
                $catIcon = empty($cat->Icon) ? null : '/uploads/categories/' . $cat->Icon;
                $videoUrl = empty($sub->Video ?? null) ? null : '/uploads/subvideos/' . $sub->Video;
            @endphp
            <article class="sv-card {{ $sub ? '' : 'sv-card--soon' }}" data-cat="cat-{{ $cat->Id }}">
                @if ($videoUrl)
                    <button type="button" class="sv-card__media" data-video="{{ $videoUrl }}" data-title="{{ t($sub->Title) }}" aria-label="{{ t('Videoya bax: {0}', t($sub->Title)) }}">
                        <video src="{{ $videoUrl }}#t=0.5" preload="metadata" muted loop playsinline tabindex="-1" aria-hidden="true"></video>
                        <span class="sv-card__play" aria-hidden="true"><i class="fa-solid fa-play"></i></span>
                        <span class="sv-badge" aria-hidden="true"><i class="fa-solid fa-video"></i> <span data-duration>{{ t('Video') }}</span></span>
                    </button>
                @else
                    <div class="sv-card__soon-media">
                        @if ($catIcon) <img src="{{ $catIcon }}" alt="" /> @else <i class="fa-solid fa-screwdriver-wrench"></i> @endif
                        <span class="sv-badge"><i class="fa-regular fa-clock"></i> {{ t('Video tezliklə') }}</span>
                    </div>
                @endif

                <div class="sv-card__body">
                    <span class="sv-card__cat">
                        @if ($catIcon) <img src="{{ $catIcon }}" alt="" width="18" height="18" /> @endif
                        {{ t($cat->Name) }}
                    </span>

                    @if ($sub)
                        <h3>{{ t($sub->Title) }}</h3>
                        <p>{{ t($sub->Description) }}</p>
                    @else
                        <h3>{{ t($cat->Name) }}</h3>
                        <p>{{ t('Bu xidmət üzrə ətraflı məlumat tezliklə əlavə olunacaq. Sualınız varsa, usta ilə yazışın və ya elə indi rezervasiya edin.') }}</p>
                    @endif

                    <div class="sv-card__actions">
                        <a href="{{ $reserveUrl }}" class="sv-btn sv-btn--primary">{{ t('Rezervasiya et') }} <i class="fa-solid fa-arrow-right"></i></a>
                        @if ($sub)
                            <a href="/Assistant" class="sv-btn sv-btn--ghost"><i class="fa-solid fa-wand-magic-sparkles"></i> {{ t('Sual ver') }}</a>
                        @else
                            <a href="/Contact#chat" class="sv-btn sv-btn--ghost"><i class="fa-regular fa-comments"></i> {{ t('Ustaya yaz') }}</a>
                        @endif
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="modal fade sv-modal" id="svVideoModal" tabindex="-1" aria-labelledby="svVideoTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="sv-modal__head">
                    <h2 class="sv-modal__title" id="svVideoTitle"></h2>
                    <button type="button" class="sv-modal__close" data-bs-dismiss="modal" aria-label="{{ t('Bağla') }}"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <video class="sv-modal__video" controls playsinline></video>
            </div>
        </div>
    </div>
@endif
