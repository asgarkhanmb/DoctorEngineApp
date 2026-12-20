{{-- Site logo: uploaded image, otherwise the chosen icon (Admin → Sayt ayarları) --}}
@if (!empty($site->LogoImage))
<img src="/uploads/site/{{ $site->LogoImage }}" alt="" class="de-brand-logo" />
@else
<i class="{{ $site->LogoIcon }}" aria-hidden="true"></i>
@endif
