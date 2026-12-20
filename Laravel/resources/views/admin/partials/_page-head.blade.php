{{-- $h: title, sub, primaryText, primaryUrl, primaryIcon, backUrl, backText --}}
<div class="adm-page-head">
    <div>
        @if (!empty($h['backUrl']))
            <a href="{{ $h['backUrl'] }}" class="adm-back"><i class="fa-solid fa-arrow-left"></i> {{ $h['backText'] ?? 'Siyahıya qayıt' }}</a>
        @endif
        <h1>{{ $h['title'] }}</h1>
        @if (!empty($h['sub']))
            <p>{{ $h['sub'] }}</p>
        @endif
    </div>
    @if (!empty($h['primaryUrl']))
        <div class="adm-page-head__actions">
            <a href="{{ $h['primaryUrl'] }}" class="btn btn-primary"><i class="{{ $h['primaryIcon'] ?? 'fa-solid fa-plus' }}"></i> {{ $h['primaryText'] }}</a>
        </div>
    @endif
</div>
