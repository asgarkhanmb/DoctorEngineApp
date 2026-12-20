@extends('admin.layout', ['title' => 'Xəritə'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Xəritə', 'sub' => 'Əlaqə səhifəsində göstərilən Google xəritəsi.']])

<div class="row g-4">
    <div class="col-xl-5">
        <div class="adm-card">
            <form method="post" class="adm-form">
{{ af() }}
                <div class="adm-card__body">
                    <input id="Id" name="Id" value="{{ old('Id', $Model->Id ?? '') }}"  type="hidden" />
                    {{ vsum() }}
                    <div class="mb-3">
                        <label for="Address" class="form-label">Ünvan</label>
                        <input id="Address" name="Address" value="{{ old('Address', $Model->Address ?? '') }}"  class="form-control" placeholder="Bakı, Nərimanov r., …" />
                        {{ ve('Address') }}
                    </div>
                    <div>
                        <label for="MapUrl" class="form-label">Google Maps “embed” linki</label>
                        <textarea id="MapUrl" name="MapUrl"  class="form-control" rows="4" id="mapUrl" placeholder="https://www.google.com/maps/embed?pb=…">{{ old('MapUrl', $Model->MapUrl ?? '') }}</textarea>
                        <div class="form-text">Google Maps → Paylaş → <b>Xəritəni yerləşdir</b> → HTML-i kopyalayın. Bütün iframe kodunu yapışdıra bilərsiniz — link avtomatik çıxarılacaq.</div>
                        {{ ve('MapUrl') }}
                    </div>
                </div>
                <div class="adm-form-actions">
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yadda saxla</button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="adm-card overflow-hidden">
            <div class="adm-card__head"><h2>Önizləmə</h2></div>
            <iframe id="mapPreview" src="{{ $Model?->MapUrl ?? 'about:blank' }}" class="w-100 d-block" style="height:420px;border:0" loading="lazy" title="Xəritə önizləməsi"></iframe>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
        (function () {
            const area = document.getElementById("mapUrl");
            const frame = document.getElementById("mapPreview");
            area.addEventListener("input", function () {
                // Bütün iframe kodu yapışdırılıbsa, yalnız src linkini götür
                const m = area.value.match(/src=["']([^"']+)["']/i);
                if (m) area.value = m[1];
                if (/^https:\/\/[^\s"'<>]+$/.test(area.value.trim())) frame.src = area.value.trim();
            });
        })();
    </script>
@endsection
