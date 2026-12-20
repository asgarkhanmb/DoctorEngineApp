{{-- Üstünlük kartının ikonu: hazır ikon (fa:...) və ya yüklənmiş şəkil --}}
@php $faIcon = \App\Support\InformIcons::cls($icon ?? null); @endphp
@if ($faIcon)
    <i class="{{ $faIcon }}" aria-hidden="true"></i>
@elseif (!empty($icon) && !\App\Support\InformIcons::isFa($icon))
    <img src="{{ $icon }}" alt="" loading="lazy" />
@endif
