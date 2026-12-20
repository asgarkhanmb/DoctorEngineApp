{{-- Video frame. Site: the video keeps its ratio; a vertical (phone) video stands as a card on a branded stage.
     Admin: "compact" (edit) and "thumb" (list preview). @include('partials.video-frame', ['src' => '/uploads/...', 'variant' => '', 'id' => null]) --}}
@php
    $variant = $variant ?? '';
    $thumb = $variant === 'thumb';
    $siteV = $variant === '';
    // #t=0.5 — a frame from the start instead of the first black frame
    $vsrc = str_contains($src, '#') ? $src : $src . '#t=0.5';
@endphp
@if ($siteV)
    <div class="de-video-stage">
        <div class="de-video is-site is-tall">
            <canvas class="de-video__backdrop" aria-hidden="true"></canvas>
            <video class="de-video__player" @if (!empty($id)) id="{{ $id }}" @endif src="{{ $vsrc }}" preload="metadata" playsinline></video>
            <button type="button" class="de-video__play" aria-label="{{ t('Videonu oynat') }}">
                <i class="fa-solid fa-play" aria-hidden="true"></i>
            </button>
        </div>
    </div>
@else
    <div class="de-video is-{{ $variant }}">
        <canvas class="de-video__backdrop" aria-hidden="true"></canvas>
        @if ($thumb)
            <video class="de-video__player" src="{{ $vsrc }}" preload="metadata" muted playsinline tabindex="-1" aria-hidden="true"></video>
        @else
            <video class="de-video__player" @if (!empty($id)) id="{{ $id }}" @endif src="{{ $vsrc }}" controls preload="metadata" playsinline></video>
        @endif
    </div>
@endif
