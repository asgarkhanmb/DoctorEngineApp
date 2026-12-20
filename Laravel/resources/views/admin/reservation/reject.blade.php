@extends('admin.layout', ['title' => 'Rezervasiyanı rədd et'])

@section('content')
@include('admin.partials._page-head', ['h' => ['title' => 'Rezervasiyanı rədd et', 'sub' => 'Səbəb müştəriyə WhatsApp mesajında göstəriləcək.', 'backUrl' => '/Admin/Reservation']])

<div class="adm-card" style="max-width:640px">
    <form action="/Admin/Reservation/Reject" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            <input type="hidden" name="id" value="{{ $Id }}" />
            {{ vsum() }}
            <label for="reason" class="form-label">İmtina səbəbi</label>
            <textarea id="reason" name="reason" class="form-control" rows="4" maxlength="500" required
                      placeholder="Məs: Seçdiyiniz saatda bütün ustalar məşğuldur. Zəhmət olmasa başqa vaxt seçin.">{{ old('reason') }}</textarea>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-ban"></i> Rədd et</button>
            <a href="/Admin/Reservation" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>
@endsection
