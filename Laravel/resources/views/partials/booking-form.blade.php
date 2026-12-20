{{-- Live booking block. Steps: service → day → time → contact. Free slots and status update live (js/booking.js).
     Field names keep the "Reservation." prefix the ASP.NET form used. $services, $serviceId --}}
@php
    use App\Services\ReservationService as RS;
    $contactInfo = contact();
    $callPhone = $contactInfo->Phone ?? null;
    $callHref = preg_replace('/[^0-9+]/', '', (string)$callPhone);
    $now = new DateTime(now_az());
    $today = (clone $now)->setTime(0, 0);
    $lang = \App\Support\L::lang();
    $weekDays = match ($lang) {
        'en' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
        'ru' => ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'],
        'tr' => ['Paz', 'Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt'],
        default => ['B.', 'B.e.', 'Ç.a.', 'Ç.', 'C.a.', 'C.', 'Ş.'],
    };
    $months = match ($lang) {
        'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        'ru' => ['янв', 'февр', 'мар', 'апр', 'мая', 'июн', 'июл', 'авг', 'сент', 'окт', 'нояб', 'дек'],
        'tr' => ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'],
        default => ['Yan', 'Fev', 'Mar', 'Apr', 'May', 'İyn', 'İyl', 'Avq', 'Sen', 'Okt', 'Noy', 'Dek'],
    };
    // today's last slot has passed → the first selected day is tomorrow
    $lastSlotToday = (clone $today)->modify('+' . RS::CLOSING_HOUR . ' hours')->modify('-' . RS::SLOT_MINUTES . ' minutes');
    $firstDay = $now >= $lastSlotToday ? (clone $today)->modify('+1 day') : $today;
    $days = [];
    for ($i = 0; $i <= RS::MAX_DAYS_AHEAD; $i++) $days[] = (clone $today)->modify("+$i day");
    $services = collect($services ?? []);
    // nothing chosen → the first service, so the hours show at once
    $selectedService = ($serviceId ?? 0) > 0 ? $serviceId : ($services->first()->Id ?? 0);
    $tomorrow = (clone $today)->modify('+1 day');
@endphp

<link rel="stylesheet" href="{{ av('/css/booking.css') }}" />

<section class="bk" id="booking"
         data-bk
         data-slots-url="/Reservation/Slots"
         data-lookup-url="/Reservation/Lookup"
         data-status-url="/Reservation/Status/__code__">
    <div class="container">
        <div class="bk-shell">

            <aside class="bk-info wow fadeInUp" data-wow-delay="0.1s">
                <span class="bk-eyebrow">{{ t('Onlayn rezervasiya') }}</span>
                <h2>{{ t('Növbəni indi götürün') }}</h2>
                <p>{{ t('Xidməti, günü və boş saatı seçin — rezervasiyanızın statusunu səhifədən çıxmadan canlı izləyin.') }}</p>

                <div class="bk-live" title="{{ t('Saatlar real vaxtda yenilənir') }}">
                    <span class="bk-live__dot" aria-hidden="true"></span>
                    <span data-bk-live-text>{{ t('Canlı: boş saatlar real vaxtda yenilənir') }}</span>
                </div>

                <ul class="bk-perks">
                    <li><i class="fa-regular fa-clock"></i><span><b>{{ t('İş saatları') }}</b>10:00 – 20:00</span></li>
                    <li><i class="fa-brands fa-whatsapp"></i><span><b>{{ t('Təsdiq') }}</b>{{ t('WhatsApp ilə göndərilir') }}</span></li>
                    <li><i class="fa-regular fa-calendar"></i><span><b>{{ t('Öncədən') }}</b>{{ t('10 günə qədər rezerv') }}</span></li>
                </ul>

                @if (trim((string)$callPhone) !== '')
                    <a class="bk-call" href="tel:{{ $callHref }}">
                        <span class="bk-call__icon"><i class="fa-solid fa-phone"></i></span>
                        <span><small>{{ t('Zənglə də rezerv edə bilərsiniz') }}</small><b>{{ $callPhone }}</b></span>
                    </a>
                @endif

                <div class="bk-mine" data-bk-mine hidden>
                    <h3><i class="fa-regular fa-bookmark"></i> {{ t('Rezervasiyalarım') }}</h3>
                    <ul data-bk-mine-list></ul>
                </div>
            </aside>

            <div class="bk-card wow fadeInUp" data-wow-delay="0.2s">

                <form id="reservationForm" action="/Reservation/CreateReservation" method="post" novalidate data-bk-form>
                    {{ af() }}

                    <fieldset class="bk-step">
                        <legend><span class="bk-step__num">1</span> {{ t('Xidmət seçin') }}</legend>
                        <div class="bk-chips" data-bk-services>
                            @foreach ($services as $s)
                                <label class="bk-chip">
                                    <input type="radio" name="Reservation.ServiceId" value="{{ $s->Id }}" @if ($s->Id == $selectedService) checked @endif required />
                                    <span><i class="fa-solid fa-screwdriver-wrench"></i> {{ t($s->Name) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="bk-step">
                        <legend><span class="bk-step__num">2</span> {{ t('Gün seçin') }}</legend>
                        <div class="bk-days" data-bk-days>
                            @foreach ($days as $d)
                                @php
                                    $label = $d == $today ? t('Bu gün') : ($d == $tomorrow ? t('Sabah') : $weekDays[(int)$d->format('w')]);
                                @endphp
                                <label class="bk-day">
                                    <input type="radio" name="bkDay" value="{{ $d->format('Y-m-d') }}" @if ($d == $firstDay) checked @endif />
                                    <span>
                                        <small>{{ $label }}</small>
                                        <b>{{ $d->format('j') }}</b>
                                        <small>{{ $months[(int)$d->format('n') - 1] }}</small>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <fieldset class="bk-step">
                        <legend><span class="bk-step__num">3</span> {{ t('Saat seçin') }}</legend>
                        <div class="bk-slots" data-bk-slots aria-live="polite">
                            <p class="bk-slots__hint"><i class="fa-regular fa-hand-pointer"></i> {{ t('Boş saatları görmək üçün xidmət seçin.') }}</p>
                        </div>
                        <div class="bk-legend" aria-hidden="true">
                            <span><i class="is-free"></i> {{ t('Boş') }}</span>
                            <span><i class="is-busy"></i> {{ t('Tutulub') }}</span>
                            <span><i class="is-selected"></i> {{ t('Seçdiyiniz') }}</span>
                        </div>
                        <div class="bk-notice" data-bk-notice hidden role="alert"></div>
                    </fieldset>

                    <fieldset class="bk-step">
                        <legend><span class="bk-step__num">4</span> {{ t('Əlaqə məlumatları') }}</legend>
                        <div class="bk-fields">
                            <div class="bk-field">
                                <label for="Reservation_FullName">{{ t('Ad Soyad') }}</label>
                                <div class="bk-input"><i class="fa-regular fa-user"></i><input id="Reservation_FullName" name="Reservation.FullName" type="text" maxlength="100" autocomplete="name" required placeholder="{{ t('Adınız və soyadınız') }}" /></div>
                            </div>
                            <div class="bk-field">
                                <label for="phoneInput">{{ t('Telefon') }}</label>
                                <div class="bk-input"><i class="fa-solid fa-phone"></i><input name="Reservation.Phone" id="phoneInput" type="tel" autocomplete="tel" required placeholder="+994 XX XXX XX XX" /></div>
                            </div>
                            <div class="bk-field bk-field--full">
                                <label class="bk-check" for="sameAsPhone">
                                    <input type="checkbox" id="sameAsPhone" />
                                    <span>{{ t('WhatsApp nömrəsi telefonla eyni olsun') }}</span>
                                </label>
                                <div class="bk-input"><i class="fa-brands fa-whatsapp"></i><input name="Reservation.WhatsApp" id="whatsappInput" type="tel" required placeholder="WhatsApp: +994 XX XXX XX XX" /></div>
                            </div>
                            <div class="bk-field bk-field--full">
                                <label for="Reservation_Note">{{ t('Qeyd') }} <small>{{ t('(ixtiyari)') }}</small></label>
                                <textarea id="Reservation_Note" name="Reservation.Note" maxlength="1000" rows="2" placeholder="{{ t('Məs: avtomobil modeli, ili, mühərrik həcmi') }}"></textarea>
                            </div>
                        </div>
                    </fieldset>

                    <input type="hidden" name="Reservation.DateTime" data-bk-datetime />

                    <div class="bk-submit">
                        <div class="bk-summary" data-bk-summary>
                            <i class="fa-regular fa-calendar-check"></i>
                            <span>{{ t('Xidmət, gün və saat seçin') }}</span>
                        </div>
                        <button type="submit" class="bk-btn bk-btn--primary">
                            {{ t('Rezerv et') }} <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    </div>

                    <div id="reservationMessage" role="status" aria-live="polite"></div>
                </form>

                <div class="bk-done" data-bk-done hidden>
                    <div class="bk-done__icon"><i class="fa-solid fa-check"></i></div>
                    <h3>{{ t('Rezervasiyanız göndərildi!') }}</h3>
                    <p data-bk-done-summary></p>

                    <div data-bk-done-tracker></div>

                    <div class="bk-done__actions">
                        <a href="#" class="bk-btn bk-btn--ghost" data-bk-done-link><i class="fa-solid fa-link"></i> {{ t('İzləmə linki') }}</a>
                        <button type="button" class="bk-btn bk-btn--primary" data-bk-again><i class="fa-solid fa-plus"></i> {{ t('Yeni rezervasiya') }}</button>
                    </div>
                    <small class="bk-done__hint">{{ t('Bu səhifəni bağlasanız da, statusu "Rezervasiyalarım" bölməsindən və ya izləmə linkindən görə bilərsiniz.') }}</small>
                </div>
            </div>

        </div>
    </div>
</section>

<script src="{{ av('/js/booking.js') }}" defer></script>
