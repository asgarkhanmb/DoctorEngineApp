{{-- Feature cards (Quality service, Expert staff ...) — Home, About, Reservation --}}
@php $informs = collect($informs ?? [])->values(); $n = $informs->count(); @endphp
@if ($n)
    <div class="container-xxl py-5">
        <div class="container">
            <div class="row g-4">
                @foreach ($informs as $i => $item)
                    {{-- on tablets (2 columns) an odd last card takes the full width --}}
                    <div class="col-lg-4 {{ $n % 2 === 1 && $i === $n - 1 ? 'col-md-12' : 'col-md-6' }} wow fadeInUp" data-wow-delay="{{ number_format($i * 0.12 + 0.1, 2, '.', '') }}s">
                        <div class="de-feature">
                            @if (!empty($item->Icon))
                                <div class="de-feature__icon">
                                    @include('partials.inform-icon', ['icon' => $item->Icon])
                                </div>
                            @endif
                            <div>
                                <h5>{{ t($item->Title) }}</h5>
                                <p>{{ t($item->Description) }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
