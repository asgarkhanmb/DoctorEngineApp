{{-- Scrolling service strip under the slider (real categories). Each opens the service's tab. --}}
@php $items = collect($categories ?? [])->filter(fn ($c) => trim((string)$c->Name) !== '')->values(); @endphp
@if ($items->count())
    @php
        // the strip has to flow without gaps: repeat the list to at least 8 items, then 2 copies
        $repeated = [];
        while (count($repeated) < 8) foreach ($items as $c) $repeated[] = $c;
    @endphp
    <section class="de-marquee" aria-label="{{ t('Xidmətlərimiz') }}">
        <div class="de-marquee__track">
            @for ($copy = 0; $copy < 2; $copy++)
                <ul class="de-marquee__group" aria-hidden="{{ $copy === 1 ? 'true' : 'false' }}">
                    @foreach ($repeated as $c)
                        <li>
                            <a href="/Service#cat-{{ $c->Id }}" tabindex="{{ $copy === 1 ? '-1' : '0' }}">
                                @if (!empty($c->Icon))
                                    <img src="/uploads/categories/{{ $c->Icon }}" alt="" width="26" height="26" loading="lazy" />
                                @else
                                    <i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i>
                                @endif
                                <span>{{ t($c->Name) }}</span>
                            </a>
                        </li>
                        <li class="de-marquee__sep" aria-hidden="true"><i class="fa-solid fa-gear"></i></li>
                    @endforeach
                </ul>
            @endfor
        </div>
    </section>
@endif
