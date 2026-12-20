{{-- Error page (404, 403, 500 ...). No layout: header/footer read the DB, this page must open when the DB is down. --}}
<!DOCTYPE html>
<html lang="{{ \App\Support\L::lang() }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex" />
    <meta name="theme-color" content="#0B2154" />
    <title>{{ $code }} — {{ $title }} | {{ $siteName }}</title>
    <link rel="icon" href="/favicon.ico?v=3" sizes="48x48" /><link rel="apple-touch-icon" href="/img/icons/icon-180.png?v=3" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@600;700;800&family=Ubuntu:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="{{ av('/css/error.css') }}" />
</head>
<body class="err-page">

    <header class="err-top">
        <a href="/" class="err-brand">
            <span class="err-brand__icon"><i class="fa-solid fa-gears" aria-hidden="true"></i></span>
            <span>{{ $siteName }}</span>
        </a>
    </header>

    <main class="err-main">
        <section class="err-card" aria-labelledby="errTitle">
            <div class="err-code" aria-hidden="true">
                <span>{{ substr((string)$code, 0, 1) }}</span><span class="err-code__mid"><i class="{{ $icon }}"></i></span><span>{{ substr((string)$code, -1) }}</span>
            </div>

            <h1 id="errTitle">{{ $title }}</h1>
            <p class="err-text">{{ $message }}</p>

            <div class="err-actions">
                @if ($loginUrl)
                    <a href="{{ $loginUrl }}" class="err-btn err-btn--primary"><i class="fa-solid fa-right-to-bracket"></i> {{ t('Daxil ol') }}</a>
                @endif
                @if ($canRetry)
                    <button type="button" class="err-btn err-btn--primary" onclick="location.reload()"><i class="fa-solid fa-rotate-right"></i> {{ t('Yenidən cəhd et') }}</button>
                @endif
                <a href="/" class="err-btn {{ $canRetry || $loginUrl ? 'err-btn--light' : 'err-btn--primary' }}"><i class="fa-solid fa-house"></i> {{ t('Ana səhifə') }}</a>
                <button type="button" class="err-btn err-btn--light" data-back hidden><i class="fa-solid fa-arrow-left"></i> {{ t('Geri qayıt') }}</button>
            </div>

            @if ($code === 404)
                <nav class="err-links" aria-label="{{ t('Faydalı keçidlər') }}">
                    <span>{{ t('Bəlkə bunlar lazımdır:') }}</span>
                    <a href="/Service"><i class="fa-solid fa-screwdriver-wrench"></i> {{ t('Xidmətlər') }}</a>
                    <a href="/Reservation"><i class="fa-regular fa-calendar-check"></i> {{ t('Rezervasiya') }}</a>
                    <a href="/Contact"><i class="fa-regular fa-comments"></i> {{ t('Əlaqə') }}</a>
                </nav>
            @endif

            @if ($code >= 500 && $requestId)
                <p class="err-ref">
                    {{ t('Problem davam edərsə, bizə bu kodu bildirin:') }}
                    <button type="button" class="err-ref__code" data-copy="{{ $requestId }}" title="{{ t('Kopyala') }}">
                        <code>{{ $requestId }}</code> <i class="fa-regular fa-copy" aria-hidden="true"></i>
                    </button>
                </p>
            @endif
        </section>
    </main>

    <script>
        (function () {
            var back = document.querySelector("[data-back]");
            try {
                if (back && history.length > 1 && document.referrer && new URL(document.referrer).origin === location.origin) {
                    back.hidden = false;
                    back.addEventListener("click", function () { history.back(); });
                }
            } catch (e) { }

            var copy = document.querySelector("[data-copy]");
            if (copy && navigator.clipboard) {
                copy.addEventListener("click", function () {
                    navigator.clipboard.writeText(copy.getAttribute("data-copy")).then(function () {
                        copy.classList.add("is-copied");
                        setTimeout(function () { copy.classList.remove("is-copied"); }, 1600);
                    });
                });
            }
        })();
    </script>
</body>
</html>
