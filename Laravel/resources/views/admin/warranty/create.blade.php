@extends('admin.layout', ['title' => 'Yeni zəmanət'])

@section('content')
@php
    $items = array_values(array_map(fn ($x) => (object)$x, old('Items', array_map(fn ($o) => (array)$o, $Model->Items ?? []))));
    if (!$items) $items = [(object)['PartName' => '', 'WarrantyMonth' => 6]];
@endphp

@include('admin.partials._page-head', ['h' => ['title' => 'Yeni zəmanət sənədi', 'backUrl' => '/Admin/Warranty']])

<div class="adm-card" style="max-width:900px">
    <form action="/Admin/Warranty/Create" method="post" class="adm-form">
{{ af() }}
        <div class="adm-card__body">
            {{ vsum() }}

            <div class="adm-form-section">
                <h3>Müştəri və avtomobil</h3>
                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="CustomerFullName" class="form-label">Müştəri (ad soyad)</label>
                        <input id="CustomerFullName" name="CustomerFullName" value="{{ old('CustomerFullName', $Model->CustomerFullName ?? '') }}"  class="form-control" />
                        {{ ve('CustomerFullName') }}
                    </div>
                    <div class="col-md-4">
                        <label for="VehicleModel" class="form-label">Avtomobil modeli</label>
                        <input id="VehicleModel" name="VehicleModel" value="{{ old('VehicleModel', $Model->VehicleModel ?? '') }}"  class="form-control" placeholder="Məs: BMW X6 3.0d" />
                        {{ ve('VehicleModel') }}
                    </div>
                    <div class="col-md-3">
                        <label for="VehicleYear" class="form-label">Buraxılış ili</label>
                        <input id="VehicleYear" name="VehicleYear" value="{{ old('VehicleYear', $Model->VehicleYear ?? '') }}"  type="number" min="1950" max="2100" class="form-control" />
                        {{ ve('VehicleYear') }}
                    </div>
                    <!-- Rəqəmsal zəmanət kartı: kart müştərinin "Zəmanətlərim" bölməsinə düşür (saytda və tətbiqdə) -->
                    <div class="col-md-5">
                        <label for="CustomerUserName" class="form-label">Müştərinin istifadəçi adı / email</label>
                        <input id="CustomerUserName" name="CustomerUserName" value="{{ old('CustomerUserName', $Model->CustomerUserName ?? '') }}"  class="form-control" placeholder="Boşdursa — telefonla axtarılır" />
                    </div>
                    <div class="col-md-4">
                        <label for="CustomerPhone" class="form-label">Müştərinin telefonu</label>
                        <input id="CustomerPhone" name="CustomerPhone" value="{{ old('CustomerPhone', $Model->CustomerPhone ?? '') }}"  class="form-control" placeholder="+994 XX XXX XX XX" />
                    </div>
                    <div class="col-md-3">
                        <label for="Vin" class="form-label">VIN</label>
                        <input id="Vin" name="Vin" value="{{ old('Vin', $Model->Vin ?? '') }}"  class="form-control" maxlength="17" />
                    </div>
                </div>
            </div>

            <div class="adm-form-section">
                <h3>Zəmanətli detallar</h3>
                {{ ve('Items') }}
                <div id="items" class="d-grid gap-2">
                    @for ($i = 0; $i < count($items); $i++)
                        <div class="row g-2 align-items-start" data-item>
                            <div class="col-6 col-md-8">
                                <input name="Items[{{ $i }}][PartName]" value="{{ $items[$i]->PartName ?? '' }}" class="form-control" required placeholder="Detal (məs: turbin)" />
                                {{ ve('Items_' . $i . '_PartName') }}
                            </div>
                            <div class="col-4 col-md-3">
                                <div class="input-group">
                                    <input name="Items[{{ $i }}][WarrantyMonth]" value="{{ $items[$i]->WarrantyMonth ?? '' }}" type="number" min="1" max="120" class="form-control" required />
                                    <span class="input-group-text">ay</span>
                                </div>
                                {{ ve('Items_' . $i . '_WarrantyMonth') }}
                            </div>
                            <div class="col-2 col-md-1 text-end">
                                <button type="button" class="adm-act is-danger" data-remove-item aria-label="Sil" title="Sil"><i class="fa-solid fa-xmark"></i></button>
                            </div>
                        </div>
                    @endfor
                </div>
                <button type="button" class="btn btn-light btn-sm mt-2" id="addItem"><i class="fa-solid fa-plus"></i> Detal əlavə et</button>
            </div>

            <div class="adm-form-section">
                <h3>Şərtlər</h3>
                <textarea id="Terms" name="Terms"  class="form-control" rows="5" placeholder="Zəmanətin şərtləri…">{{ old('Terms', $Model->Terms ?? '') }}</textarea>
                {{ ve('Terms') }}
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Yarat</button>
            <a href="/Admin/Warranty" class="btn btn-light">Ləğv et</a>
        </div>
    </form>
</div>

<template id="itemTpl">
    <div class="row g-2 align-items-start" data-item>
        <div class="col-6 col-md-8"><input data-field="PartName" class="form-control" required placeholder="Detal (məs: turbin)" /></div>
        <div class="col-4 col-md-3">
            <div class="input-group"><input data-field="WarrantyMonth" type="number" min="1" max="120" value="6" class="form-control" required /><span class="input-group-text">ay</span></div>
        </div>
        <div class="col-2 col-md-1 text-end"><button type="button" class="adm-act is-danger" data-remove-item aria-label="Sil" title="Sil"><i class="fa-solid fa-xmark"></i></button></div>
    </div>
</template>

@endsection

@section('scripts')
    <script>
        (function () {
            const list = document.getElementById("items");
            const tpl = document.getElementById("itemTpl");

            // Sətirlərin indekslərini ardıcıl saxla (Items[0], Items[1] ...) — model binding üçün vacibdir
            function reindex() {
                list.querySelectorAll("[data-item]").forEach((row, i) => {
                    row.querySelectorAll("input").forEach((input) => {
                        const field = input.dataset.field || input.name.replace(/^Items\[\d+\]\[(\w+)\]$/, "$1");
                        input.dataset.field = field;
                        input.name = "Items[" + i + "][" + field + "]";
                    });
                });
                const rows = list.querySelectorAll("[data-item]");
                rows.forEach((r) => r.querySelector("[data-remove-item]").disabled = rows.length === 1);
            }

            document.getElementById("addItem").addEventListener("click", () => {
                list.appendChild(tpl.content.cloneNode(true));
                reindex();
                list.lastElementChild.querySelector("input").focus();
            });

            list.addEventListener("click", (e) => {
                const btn = e.target.closest("[data-remove-item]");
                if (!btn) return;
                btn.closest("[data-item]").remove();
                reindex();
            });

            reindex();
        })();
    </script>
@endsection
