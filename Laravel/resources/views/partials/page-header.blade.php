{{-- Inner page heading: @include('partials.page-header', ['h' => 'Başlıq', 'sub' => 'Qısa izah']) --}}
<section class="de-page-header">
    <div class="container">
        <h1>{{ t($h) }}</h1>
        @if (trim($sub ?? '') !== '')
            <p>{{ t($sub) }}</p>
        @endif
        <nav aria-label="breadcrumb">
            <ol class="de-breadcrumb">
                <li><a href="/"><i class="fa-solid fa-house"></i> {{ t('Ana Səhifə') }}</a></li>
                <li class="sep" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></li>
                <li aria-current="page">{{ t($h) }}</li>
            </ol>
        </nav>
    </div>
</section>
