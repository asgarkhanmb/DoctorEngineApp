@php
    $c = contact();
    $site = site();
    $whatsappLink = !empty($c->WhatsApp ?? null) ? 'https://wa.me/' . str_replace(['+', ' '], '', $c->WhatsApp) . '?text=Salam' : null;
    $phoneHref = empty($c->Phone ?? null) ? null : 'tel:' . str_replace(' ', '', $c->Phone);
    // "Services" page categories — the 5 newest
    $footerServices = \Illuminate\Support\Facades\DB::table('ServiceCategories')->orderByDesc('Id')->limit(5)->get(['Id', 'Name']);
    $serviceTotal = \Illuminate\Support\Facades\DB::table('ServiceCategories')->count();
@endphp

<footer>
    <div class="container-fluid text-light footer pt-5">
        <div class="container py-5">
            <div class="row g-5">

                <div class="col-xl-3 col-md-6">
                    <a href="/" class="de-footer-brand">
                        <span class="de-footer-brand__icon">@include('partials.brand-icon', ['site' => $site])</span> {{ $site->SiteName }}
                    </a>
                    <p class="mb-0">
                        {{ t('footer.about') }}
                    </p>

                    <div class="de-social">
                        @if (!empty($c->YouTube ?? null))
                            <a href="{{ $c->YouTube }}" target="_blank" rel="noopener" class="yt" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                        @endif
                        @if (!empty($c->Facebook ?? null))
                            <a href="{{ $c->Facebook }}" target="_blank" rel="noopener" class="fb" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        @endif
                        @if (!empty($c->TikTok ?? null))
                            <a href="{{ $c->TikTok }}" target="_blank" rel="noopener" class="tt" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                        @endif
                        @if ($whatsappLink)
                            <a href="{{ $whatsappLink }}" target="_blank" rel="noopener" class="wa" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                        @endif
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <h4 class="text-light mb-4">{{ t('nav.contact') }}</h4>

                    @if (!empty($c->Address ?? null))
                        <p class="mb-3 d-flex"><i class="fa fa-map-marker-alt me-3 mt-1"></i><span>{{ t($c->Address) }}</span></p>
                    @endif
                    @if ($phoneHref)
                        <p class="mb-3 d-flex"><i class="fa fa-phone-alt me-3 mt-1"></i><a class="text-reset" href="{{ $phoneHref }}">{{ $c->Phone }}</a></p>
                    @endif
                    @if (!empty($c->Email ?? null))
                        <p class="mb-3 d-flex"><i class="fa fa-envelope me-3 mt-1"></i><a class="text-reset text-break" href="mailto:{{ $c->Email }}">{{ $c->Email }}</a></p>
                    @endif
                </div>

                <div class="col-xl-3 col-md-6">
                    <h4 class="text-light mb-4">{{ t('footer.hours') }}</h4>
                    <div class="de-hours">
                        <div data-de-days="weekdays"><span>{{ t('topbar.weekdays') }}</span><strong>{{ $c->Weekdays ?? '' }}</strong></div>
                        <div data-de-days="weekend"><span>{{ t('topbar.weekend') }}</span><strong>{{ $c->Weekend ?? '' }}</strong></div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <h4 class="text-light mb-4">{{ t('nav.services') }}</h4>

                    @if ($footerServices->count() > 0)
                        <ul class="de-footer-services">
                            @foreach ($footerServices as $service)
                                <li>
                                    <a class="btn btn-link" href="/Service#cat-{{ $service->Id }}" title="{{ t($service->Name) }}">{{ t($service->Name) }}</a>
                                </li>
                            @endforeach
                        </ul>
                        @if ($serviceTotal > $footerServices->count())
                            <a class="de-footer-more" href="/Service">{{ t('footer.allServices') }} <i class="fa-solid fa-arrow-right"></i></a>
                        @endif
                    @else
                        <p class="mb-0">{{ t('footer.noServices') }}</p>
                    @endif
                </div>

            </div>
        </div>

        <div class="container">
            <div class="copyright">
                <span>© {{ date('Y') }} {{ $site->SiteName }} — {{ t('footer.rights') }}</span>
                <span>
                    Developed by
                    <a href="https://www.linkedin.com/in/asgarkhanb/"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="de-dev-link">
                        Asgarkhan Bayramov
                    </a>
                </span>
            </div>
        </div>
    </div>
</footer>
