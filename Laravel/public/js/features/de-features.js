/* =====================================================================
   DoctorEngine — Kabinet (/My#...): mobil tətbiqdəki funksiyalar saytda.
   EYNİ FAYL iki saytda işləyir (dəyişəndə hər ikisini yeniləyin):
     Server/Front/js/features/de-features.js         (JS sayt — API ilə, DE.api)
     Mvc/DoctorEngineApp/wwwroot/js/features/de-features.js  (MVC — öz /api/v1 endpointləri, cookie + CSRF)
   Sayt DEF.init({...}) ilə adapteri verir, sonra DEF.start(container).

   Marşrutlar (hash):
     #garage  #vehicle/1  #vehicle-edit[/1]  #record/1[/5]
     #repairs  #repair/12  #track/{32hex}  #admin/repair/12
     #warranties  #warranty/{KOD}
     #reviews  #review-new[/12]  #admin/reviews
     #notifications
     #reels  #reel/5  #tag/{teq}  #saved  #admin/reel-new
     #scan
   Mətnlər azərbaycanca yazılır və saytın tərcümə funksiyası (DE.t / deT) ilə tərcümə olunur.
   ===================================================================== */
(function () {
    "use strict";
    const DEF = window.DEF = window.DEF || {};
    let C = null;          // adapter: { api, abs, t, user(), isAdmin(), loginUrl, home() }
    let root = null;      // səhifənin məzmunu (sağ tərəf)
    let side = null;      // sol menyu
    let cleanup = [];      // səhifədən çıxanda (video, SignalR)

    // ================= KÖMƏKÇİLƏR =================

    const esc = (s) => String(s == null ? "" : s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;" }[c]));
    function t(s) {
        const args = Array.prototype.slice.call(arguments, 1);
        let r = (C && C.t) ? C.t(s) : s;
        if (typeof r !== "string") r = s;
        return r.replace(/\{(\d+)\}/g, (m, i) => (args[+i] === undefined ? m : args[+i]));
    }
    const T = function () { return esc(t.apply(null, arguments)); };
    const abs = (u) => (u ? (C.abs ? C.abs(u) : u) : u);
    const user = () => (C.user ? C.user() : null);
    const isAdmin = () => !!(C.isAdmin && C.isAdmin());
    const go = (hash) => { location.hash = hash; };
    const day = (iso) => (iso ? String(iso).slice(0, 10).split("-").reverse().join(".") : "");
    const when = (iso) => { const d = new Date(iso); return isNaN(d) ? "" : d.toLocaleDateString("az-AZ") + " · " + d.toTimeString().slice(0, 5); };
    const km = (n) => String(n || 0).replace(/\B(?=(\d{3})+(?!\d))/g, " ") + " km";
    const stars = (n) => "★".repeat(n) + "☆".repeat(5 - n);
    function ago(iso) {
        // Server vaxtı Bakı vaxtıdır (UTC+4)
        const d = new Date(String(iso).replace(/Z?$/, "+04:00"));
        const s = (Date.now() - d.getTime()) / 1000;
        if (s < 60) return t("indicə");
        if (s < 3600) return t("{0} dəq", Math.floor(s / 60));
        if (s < 86400) return t("{0} saat", Math.floor(s / 3600));
        if (s < 604800) return t("{0} gün", Math.floor(s / 86400));
        return d.toLocaleDateString("az-AZ");
    }
    function toast(msg, type) {
        let box = document.querySelector(".def-toast");
        if (!box) { box = document.createElement("div"); box.className = "def-toast"; document.body.appendChild(box); }
        box.textContent = msg;
        box.className = "def-toast is-show " + (type === "error" ? "is-error" : "");
        clearTimeout(box._t);
        box._t = setTimeout(() => box.classList.remove("is-show"), 3200);
    }
    const fail = (e) => toast((e && e.message) || t("Xəta baş verdi. Yenidən cəhd edin."), "error");
    async function run(btn, fn) {
        if (btn) btn.disabled = true;
        try { return await fn(); } catch (e) { fail(e); } finally { if (btn) btn.disabled = false; }
    }
    function header(title, sub, icon, action) {
        return `<div class="def-head">
            <a class="def-back" href="javascript:history.back()" aria-label="${T("Geri")}"><i class="fa-solid fa-arrow-left"></i></a>
            <span class="def-head__icon"><i class="${icon}"></i></span>
            <div class="def-head__text"><h1>${esc(title)}</h1>${sub ? `<p>${esc(sub)}</p>` : ""}</div>
            ${action || ""}
        </div>`;
    }
    const empty = (icon, text, extra) => `<div class="def-empty"><span><i class="${icon}"></i></span><p>${text}</p>${extra || ""}</div>`;
    function needLogin(icon, text) {
        return empty(icon, text, `<a class="def-btn def-btn--primary" href="${esc(C.loginUrl + encodeURIComponent(location.pathname + location.hash))}">${T("Daxil ol")}</a>`);
    }
    // Menyu artıq səhifələrin içində deyil — sol tərəfdəki yan paneldə (sidebar()) bir dəfə çəkilir.
    // Köhnə çağırışlar (nav() + ...) toxunulmadan qalsın deyə boş qaytarır.
    function nav() { return ""; }

    // Alt səhifə → menyudakı bölmə (aktiv işarələmək üçün)
    const SECTION_OF = { vehicle: "garage", "vehicle-edit": "garage", record: "garage", repair: "repairs", track: "repairs",
        warranty: "warranties", tag: "reels", reel: "reels", "review-new": "reviews" };
    function activeSection() {
        const h = (location.hash || "#garage").slice(1);
        if (h.startsWith("admin/repair")) return "repairs";
        if (h.startsWith("admin/")) return h.split("/").slice(0, 2).join("/");
        const first = h.split("/")[0];
        return SECTION_OF[first] || first;
    }
    function sidebar() {
        const u = user();
        const groups = [
            [T("Kəşf et"), [
                ["reels", "fa-solid fa-clapperboard", "Videolar"], ["saved", "fa-regular fa-bookmark", "Saxlanılanlar"],
                ["reviews", "fa-regular fa-star", "Rəylər"], ["scan", "fa-solid fa-qrcode", "QR skan"]]],
            [T("Kabinetim"), [
                ["garage", "fa-solid fa-car", "Mənim avtomobilim"], ["repairs", "fa-solid fa-screwdriver-wrench", "Təmirlərim"],
                ["warranties", "fa-solid fa-shield-halved", "Zəmanətlərim"], ["notifications", "fa-regular fa-bell", "Bildirişlər"]]]
        ];
        if (isAdmin()) groups.push([T("Usta paneli"), [
            ["admin/reviews", "fa-solid fa-user-shield", "Rəyləri yoxla"], ["admin/reel-new", "fa-solid fa-circle-plus", "Video əlavə et"]]]);
        const cur = activeSection();
        return `
            <div class="def-side__user">
                <span class="def-avatar">${u && u.avatarUrl ? `<img src="${esc(abs(u.avatarUrl))}" alt="">` : esc(((u && (u.fullName || u.userName)) || "D")[0])}</span>
                <div><b>${esc(u ? (u.fullName || u.userName) : t("Qonaq"))}</b><small>${u ? (isAdmin() ? T("Usta") : T("Müştəri")) : T("Hesaba daxil olmamısınız")}</small></div>
            </div>
            ${groups.map(([title, items]) => `<div class="def-side__group">
                <span class="def-side__title">${title}</span>
                ${items.map((i) => `<a href="#${i[0]}" class="${cur === i[0] ? "is-active" : ""}" ${cur === i[0] ? 'aria-current="page"' : ""}>
                    <i class="${i[1]}"></i><span>${T(i[2])}</span>${i[0] === "notifications" ? `<em class="def-side__badge" data-unread hidden></em>` : ""}</a>`).join("")}
            </div>`).join("")}
            ${u ? "" : `<a class="def-btn def-btn--primary def-side__login" href="${esc(C.loginUrl + encodeURIComponent(location.pathname + location.hash))}"><i class="fa-solid fa-right-to-bracket"></i> ${T("Daxil ol")}</a>`}`;
    }
    function paintSidebar() {
        if (!side) return;
        side.innerHTML = sidebar();
        const act = side.querySelector("a.is-active");
        // Telefonda üfüqi siyahıdır — aktiv bölməni görünən yerə gətir
        if (act && window.innerWidth < 992) side.scrollLeft = act.offsetLeft - 16;
        if (user() && C.api) C.api.get("/api/v1/notifications/unread-count").then((r) => {
            const n = typeof r === "number" ? r : (r && (r.count ?? r.unread)) || 0;
            const b = side.querySelector("[data-unread]");
            if (b && n > 0) { b.textContent = n > 99 ? "99+" : n; b.hidden = false; }
        }).catch(() => { });
        if (C.translate) C.translate(side);
    }
    function lightbox(src) {
        const lb = document.createElement("div");
        lb.className = "def-lightbox";
        lb.innerHTML = `<img src="${esc(src)}" alt=""><button type="button" aria-label="${T("Bağla")}"><i class="fa-solid fa-xmark"></i></button>`;
        lb.addEventListener("click", () => lb.remove());
        document.body.appendChild(lb);
    }
    async function loadSignalR() {
        if (window.signalR) return true;
        await new Promise((res) => {
            const s = document.createElement("script");
            s.src = "https://cdnjs.cloudflare.com/ajax/libs/microsoft-signalr/7.0.5/signalr.min.js";
            s.onload = res; s.onerror = res;
            document.head.appendChild(s);
        });
        return !!window.signalR;
    }
    async function homeInfo() { try { return (C.home ? await C.home() : null) || {}; } catch (e) { return {}; } }
    function mapsUrl(home) {
        const m = home.map || {}, u = decodeURIComponent(m.mapUrl || "");
        let r = /!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/.exec(u), lat, lng;
        if (r) { lat = r[1]; lng = r[2]; } else if ((r = /!2d(-?\d+\.\d+)!3d(-?\d+\.\d+)/.exec(u))) { lat = r[2]; lng = r[1]; }
        const dest = lat ? lat + "," + lng : encodeURIComponent(m.address || (home.contact || {}).address || "DoctorEngine");
        return { google: "https://www.google.com/maps/dir/?api=1&destination=" + dest + "&travelmode=driving", waze: lat ? `https://waze.com/ul?ll=${lat},${lng}&navigate=yes` : "https://waze.com/ul?q=" + dest + "&navigate=yes" };
    }
    function waLink(phone, text) {
        let d = String(phone || "").replace(/\D/g, "");
        if (d.startsWith("0")) d = "994" + d.slice(1);
        return d ? "https://wa.me/" + d + (text ? "?text=" + encodeURIComponent(text) : "") : "#";
    }
    function downloadIcs(title, startIso, address, notes) {
        // Bakı vaxtı (UTC+4) → UTC; 1 gün və 1 saat əvvəl xatırlatma
        const s = new Date(String(startIso).replace(/Z?$/, "+04:00")), e = new Date(s.getTime() + 3600000);
        const f = (d) => d.toISOString().replace(/[-:]/g, "").replace(/\.\d+/, "");
        const x = (v) => String(v || "").replace(/[\\;,]/g, (c) => "\\" + c).replace(/\n/g, "\\n");
        const ics = ["BEGIN:VCALENDAR", "VERSION:2.0", "PRODID:-//DoctorEngine//Site//AZ", "BEGIN:VEVENT",
            "UID:" + Date.now() + "@doctorengine.az", "DTSTAMP:" + f(new Date()), "DTSTART:" + f(s), "DTEND:" + f(e),
            "SUMMARY:" + x(title), "LOCATION:" + x(address), "DESCRIPTION:" + x(notes),
            "BEGIN:VALARM", "TRIGGER:-P1D", "ACTION:DISPLAY", "DESCRIPTION:" + x(title), "END:VALARM",
            "BEGIN:VALARM", "TRIGGER:-PT1H", "ACTION:DISPLAY", "DESCRIPTION:" + x(title), "END:VALARM",
            "END:VEVENT", "END:VCALENDAR"].join("\r\n");
        const a = document.createElement("a");
        a.href = URL.createObjectURL(new Blob([ics], { type: "text/calendar" }));
        a.download = "doctorengine-rezervasiya.ics";
        a.click();
        setTimeout(() => URL.revokeObjectURL(a.href), 4000);
    }
    async function share(title, url) {
        try {
            if (navigator.share) { await navigator.share({ title, url }); return; }
            await navigator.clipboard.writeText(url);
            toast(t("Link kopyalandı"));
        } catch (e) { /* ləğv edildi */ }
    }

    // ================= MARŞRUTLAŞDIRMA =================

    const routes = [];
    const route = (re, fn) => routes.push([re, fn]);

    async function render() {
        cleanup.forEach((f) => { try { f(); } catch (e) { /* */ } });
        cleanup = [];
        const h = (location.hash || "#garage").slice(1);
        for (const [re, fn] of routes) {
            const m = re.exec(h);
            if (!m) continue;
            paintSidebar();
            root.innerHTML = `<div class="def-loading"><span></span></div>`;
            try {
                const html = await fn.apply(null, m.slice(1).map(decodeURIComponent));
                if (typeof html === "string") root.innerHTML = html;
                if (fn.after) await fn.after(root, m.slice(1).map(decodeURIComponent));
            } catch (e) {
                console.error(e);
                root.innerHTML = nav() + empty("fa-solid fa-triangle-exclamation", esc(e.status === 404 ? t("Tapılmadı.") : (e.message || t("Xəta baş verdi. Yenidən cəhd edin."))));
            }
            window.scrollTo({ top: 0 });
            if (C.translate) C.translate(root);
            return;
        }
        go("#garage");
    }

    DEF.init = (adapter) => { C = adapter; return DEF; };
    DEF.start = (container) => {
        // Yerləşmə: solda menyu, sağda səhifə (telefonda menyu yuxarıda üfüqi)
        container.innerHTML = `<div class="def-shell"><nav class="def-side" aria-label="${T("Kabinet")}"></nav><div class="def-content"></div></div>`;
        side = container.querySelector(".def-side");
        root = container.querySelector(".def-content");
        window.addEventListener("hashchange", render);
        render();
    };

    // =====================================================================
    //  QARAJ
    // =====================================================================

    function dueText(v) {
        const due = v.dueState === "due";
        return v.dueKind === "service" ? t(due ? "Texniki baxım vaxtı keçib" : "Texniki baxım vaxtı yaxınlaşır")
            : t(due ? "Yağ dəyişmə vaxtı keçib" : "Yağ dəyişmə vaxtı yaxınlaşır");
    }
    const nextOil = (v) => (v.nextOilDate || v.nextOilKm) ? [day(v.nextOilDate), v.nextOilKm ? km(v.nextOilKm) : ""].filter(Boolean).join(" / ") : t("Qeyd yoxdur");
    const oilPct = (v) => (v.nextOilKm && v.mileage && v.oilIntervalKm) ? Math.max(0, Math.min(100, (v.mileage - (v.nextOilKm - v.oilIntervalKm)) / v.oilIntervalKm * 100)) : null;

    route(/^garage$/, async () => {
        if (!user()) return nav() + needLogin("fa-solid fa-car", T("Maşınlarınızı saxlamaq və xatırlatma almaq üçün hesabınıza daxil olun."));
        const list = await C.api.get("/api/v1/garage");
        return nav() + header(t("Mənim avtomobilim"), t("Maşınlar, yürüş və servis tarixçəsi"), "fa-solid fa-car",
            `<a class="def-btn def-btn--primary" href="#vehicle-edit"><i class="fa-solid fa-plus"></i> ${T("Maşın")}</a>`) +
            (list.length ? `<div class="def-grid">${list.map((v) => {
                const p = oilPct(v);
                return `<a class="def-card def-vehicle" href="#vehicle/${v.id}">
                    <div class="def-vehicle__top"><span class="def-tile"><i class="fa-solid fa-car"></i></span>
                        <div><h3>${esc(v.make)} ${esc(v.model)}</h3><p>${[v.year, v.plate].filter(Boolean).map(esc).join(" · ")}</p></div>
                        <i class="fa-solid fa-chevron-right def-muted"></i></div>
                    ${v.dueState !== "ok" ? `<div class="def-alert ${v.dueState === "due" ? "is-due" : "is-soon"}"><i class="fa-solid fa-triangle-exclamation"></i> ${esc(dueText(v))}</div>` : ""}
                    <div class="def-stats">
                        <div><small>${T("Yürüş")}</small><b>${km(v.mileage)}</b></div>
                        <div><small>${T("Növbəti yağ dəyişmə")}</small><b>${esc(nextOil(v))}</b></div>
                        <div><small>${T("Növbəti baxım")}</small><b>${v.nextServiceDate ? day(v.nextServiceDate) : T("Qeyd yoxdur")}</b></div>
                    </div>
                    ${p != null ? `<div class="def-progress"><span style="width:${p}%"></span></div>` : ""}
                </a>`;
            }).join("")}</div>`
                : empty("fa-solid fa-car", T("Maşınınızı əlavə edin — yağ dəyişmə və baxım vaxtı gələndə xatırladaq."),
                    `<a class="def-btn def-btn--primary" href="#vehicle-edit">${T("Maşın əlavə et")}</a>`));
    });

    const kindText = { oil: "Yağ dəyişmə", service: "Texniki baxım", repair: "Təmir", tires: "Təkərlər", other: "Digər" };
    const kindIcon = { oil: "fa-solid fa-oil-can", service: "fa-solid fa-shield-halved", repair: "fa-solid fa-screwdriver-wrench", tires: "fa-solid fa-circle-dot", other: "fa-solid fa-check" };

    const vehicleView = async (id) => {
        const d = await C.api.get("/api/v1/garage/" + id), v = d.vehicle, p = oilPct(v);
        return nav() + header(`${v.make} ${v.model}`, [v.year, v.plate].filter(Boolean).join(" · "), "fa-solid fa-car",
            `<a class="def-btn def-btn--ghost" href="#vehicle-edit/${v.id}"><i class="fa-regular fa-pen-to-square"></i> ${T("Redaktə")}</a>`) +
            (v.dueState !== "ok" ? `<div class="def-alert def-alert--big ${v.dueState === "due" ? "is-due" : "is-soon"}"><span><i class="fa-solid fa-triangle-exclamation"></i> ${esc(dueText(v))}</span><a class="def-btn def-btn--small" href="${esc(C.bookUrl || "/Reservation")}">${T("Rezerv et")}</a></div>` : "") +
            `<div class="def-card def-pad">
                <div class="def-row"><span class="def-tile def-tile--navy"><i class="fa-solid fa-gauge-high"></i></span>
                    <div class="def-grow"><small class="def-muted">${T("Yürüş")}</small><div class="def-big">${km(v.mileage)}</div></div>
                    <button type="button" class="def-btn def-btn--soft" data-mileage>${T("Yenilə")}</button></div>
                <hr>
                <div class="def-stats def-stats--2">
                    <div><small>${T("Növbəti yağ dəyişmə")}</small><b>${esc(nextOil(v))}</b></div>
                    <div><small>${T("Növbəti baxım")}</small><b>${v.nextServiceDate ? day(v.nextServiceDate) : T("Qeyd yoxdur")}</b></div>
                </div>
                ${p != null ? `<div class="def-progress"><span style="width:${p}%"></span></div>` : ""}
                ${v.vin ? `<p class="def-muted"><b>VIN</b> ${esc(v.vin)}</p>` : ""}
                <p class="def-muted def-small">${T("Vaxt çatanda (14 gün / 1000 km qalmış) bildiriş göndərəcəyik.")}</p>
            </div>
            <div class="def-section-head"><h2>${T("Servis tarixçəsi")}</h2><a class="def-btn def-btn--primary def-btn--small" href="#record/${v.id}"><i class="fa-solid fa-plus"></i> ${T("Qeyd")}</a></div>
            ${d.records.length ? d.records.map((r) => `
                <div class="def-card def-record">
                    <span class="def-tile"><i class="${kindIcon[r.kind] || kindIcon.other}"></i></span>
                    <div class="def-grow"><b>${esc(r.title)}</b>
                        <small class="def-muted">${[day(r.date), r.mileage ? km(r.mileage) : "", r.cost != null ? r.cost + " ₼" : ""].filter(Boolean).join(" · ")}</small>
                        ${r.notes ? `<p>${esc(r.notes)}</p>` : ""}
                        ${r.reservationId ? `<a class="def-pill" href="#repair/${r.reservationId}">DoctorEngine</a>` : ""}</div>
                    <div class="def-record__side"><small class="def-muted">${T(kindText[r.kind] || "Digər")}</small>
                        ${r.reservationId ? "" : `<div><a href="#record/${v.id}/${r.id}" title="${T("Redaktə")}"><i class="fa-regular fa-pen-to-square"></i></a>
                        <button type="button" class="def-icon-btn" data-del-record="${r.id}" title="${T("Sil")}"><i class="fa-regular fa-trash-can"></i></button></div>`}</div>
                </div>`).join("") : `<p class="def-muted">${T("Hələ qeyd yoxdur. Son yağ dəyişməni əlavə edin — növbəti vaxtı hesablayaq.")}</p>`}`;
    };
    vehicleView.after = (el, [id]) => {
        el.querySelector("[data-mileage]").addEventListener("click", async (e) => {
            const v = prompt(t("Hazırkı yürüşü (km) yazın"));
            if (v == null) return;
            const n = parseInt(v.replace(/\s/g, ""), 10);
            if (isNaN(n) || n < 0) { toast(t("Yürüşü rəqəmlə yazın."), "error"); return; }
            await run(e.currentTarget, async () => { await C.api.put(`/api/v1/garage/${id}/mileage`, { mileage: n }); render(); });
        });
        el.querySelectorAll("[data-del-record]").forEach((b) => b.addEventListener("click", async () => {
            if (!confirm(t("Qeyd silinsin?"))) return;
            await run(b, async () => { await C.api.del("/api/v1/garage/records/" + b.dataset.delRecord); render(); });
        }));
    };
    route(/^vehicle\/(\d+)$/, vehicleView);

    const MAKES = ["Toyota", "Mercedes-Benz", "BMW", "Hyundai", "Kia", "Lexus", "Chevrolet", "Nissan", "Volkswagen", "Audi", "Ford", "Honda",
        "Mitsubishi", "Land Rover", "Porsche", "Opel", "Mazda", "Subaru", "Renault", "Peugeot", "Skoda", "LADA (VAZ)", "Chery", "Haval", "BYD", "Jeep", "Infiniti", "Volvo", "Tesla"];

    const vehicleEdit = async (id) => {
        if (!user()) return nav() + needLogin("fa-solid fa-car", T("Maşınlarınızı saxlamaq və xatırlatma almaq üçün hesabınıza daxil olun."));
        const v = id ? (await C.api.get("/api/v1/garage/" + id)).vehicle
            : { make: "", model: "", year: new Date().getFullYear(), vin: "", plate: "", mileage: "", oilIntervalKm: 10000, oilIntervalMonths: 12, serviceIntervalMonths: 12 };
        const f = (name, label, val, attrs) => `<label class="def-field"><span>${T(label)}</span><input name="${name}" value="${esc(val == null ? "" : val)}" ${attrs || ""}></label>`;
        return nav() + header(t(id ? "Maşını redaktə et" : "Maşın əlavə et"), t("Marka, model, il, VIN, yürüş"), "fa-solid fa-car") +
            `<form class="def-card def-pad def-form" data-vehicle-form>
                <datalist id="def-makes">${MAKES.map((m) => `<option value="${esc(m)}">`).join("")}</datalist>
                <div class="def-cols">${f("make", "Marka", v.make, 'list="def-makes" required maxlength="60"')}${f("model", "Model", v.model, 'required maxlength="60"')}</div>
                <div class="def-cols">${f("year", "İl", v.year, 'type="number" min="1950" max="2100" required')}${f("plate", "Dövlət nömrəsi", v.plate, 'maxlength="20" placeholder="10-AA-123"')}</div>
                <div class="def-cols">${f("vin", "VIN", v.vin, 'maxlength="17" placeholder="17 simvol"')}${f("mileage", "Yürüş (km)", v.mileage, 'type="number" min="0"')}</div>
                <h3>${T("Xatırlatma intervalları")}</h3>
                <div class="def-cols def-cols--3">${f("oilIntervalKm", "Yağ: hər (km)", v.oilIntervalKm, 'type="number" min="1000"')}${f("oilIntervalMonths", "Yağ: hər (ay)", v.oilIntervalMonths, 'type="number" min="1"')}${f("serviceIntervalMonths", "Baxım: hər (ay)", v.serviceIntervalMonths, 'type="number" min="1"')}</div>
                <div class="def-actions"><button class="def-btn def-btn--primary" type="submit">${T("Yadda saxla")}</button>
                    ${id ? `<button class="def-btn def-btn--danger" type="button" data-delete>${T("Maşını sil")}</button>` : ""}</div>
            </form>`;
    };
    vehicleEdit.after = (el, [id]) => {
        const form = el.querySelector("[data-vehicle-form]");
        if (!form) return;
        form.addEventListener("submit", async (e) => {
            e.preventDefault();
            const d = Object.fromEntries(new FormData(form));
            const n = (x) => (x === "" || x == null ? null : parseInt(x, 10));
            const body = { make: d.make, model: d.model, year: n(d.year), vin: d.vin || null, plate: d.plate || null, mileage: n(d.mileage) || 0,
                oilIntervalKm: n(d.oilIntervalKm), oilIntervalMonths: n(d.oilIntervalMonths), serviceIntervalMonths: n(d.serviceIntervalMonths) };
            await run(form.querySelector("[type=submit]"), async () => {
                const r = id ? await C.api.put("/api/v1/garage/" + id, body) : await C.api.post("/api/v1/garage", body);
                go("#vehicle/" + r.vehicle.id);
            });
        });
        const del = form.querySelector("[data-delete]");
        if (del) del.addEventListener("click", async () => {
            if (!confirm(t("Maşın və onun bütün servis tarixçəsi silinsin?"))) return;
            await run(del, async () => { await C.api.del("/api/v1/garage/" + id); go("#garage"); });
        });
    };
    route(/^vehicle-edit(?:\/(\d+))?$/, vehicleEdit);

    const recordEdit = async (vid, rid) => {
        let r = { kind: "oil", title: t("Yağ dəyişmə"), date: new Date().toISOString().slice(0, 10), mileage: "", cost: "", notes: "" };
        if (rid) r = (await C.api.get("/api/v1/garage/" + vid)).records.find((x) => String(x.id) === rid) || r;
        return nav() + header(t(rid ? "Qeydi redaktə et" : "Servis qeydi"), t("Yağ dəyişmə, baxım, təmir"), "fa-solid fa-screwdriver-wrench") +
            `<form class="def-card def-pad def-form" data-record-form>
                <div class="def-chips">${Object.keys(kindText).map((k) => `<label class="def-chip"><input type="radio" name="kind" value="${k}" ${r.kind === k ? "checked" : ""}><span>${T(kindText[k])}</span></label>`).join("")}</div>
                <label class="def-field"><span>${T("Başlıq")}</span><input name="title" value="${esc(r.title)}" required maxlength="120"></label>
                <div class="def-cols def-cols--3">
                    <label class="def-field"><span>${T("Tarix")}</span><input type="date" name="date" value="${esc(r.date)}" max="${new Date().toISOString().slice(0, 10)}" required></label>
                    <label class="def-field"><span>${T("Yürüş (km)")}</span><input type="number" min="0" name="mileage" value="${esc(r.mileage == null ? "" : r.mileage)}"></label>
                    <label class="def-field"><span>${T("Məbləğ (₼)")}</span><input type="number" min="0" step="0.01" name="cost" value="${esc(r.cost == null ? "" : r.cost)}"></label>
                </div>
                <label class="def-field"><span>${T("Qeyd")}</span><textarea name="notes" rows="3" maxlength="1000" placeholder="${T("Nə edildi, hansı yağ / detal...")}">${esc(r.notes || "")}</textarea></label>
                <p class="def-muted def-small">${T("Yağ dəyişmə və texniki baxım qeydlərindən növbəti vaxt avtomatik hesablanır.")}</p>
                <div class="def-actions"><button class="def-btn def-btn--primary" type="submit">${T("Yadda saxla")}</button></div>
            </form>`;
    };
    recordEdit.after = (el, [vid, rid]) => {
        const form = el.querySelector("[data-record-form]");
        form.querySelectorAll("[name=kind]").forEach((i) => i.addEventListener("change", () => {
            const title = form.elements.title;
            if (!title.value || Object.values(kindText).some((k) => t(k) === title.value)) title.value = t(kindText[i.value]);
        }));
        form.addEventListener("submit", async (e) => {
            e.preventDefault();
            const d = Object.fromEntries(new FormData(form));
            const body = { kind: d.kind, title: d.title, date: d.date, notes: d.notes || null,
                mileage: d.mileage ? parseInt(d.mileage, 10) : null, cost: d.cost ? parseFloat(d.cost) : null };
            await run(form.querySelector("[type=submit]"), async () => {
                if (rid) await C.api.put("/api/v1/garage/records/" + rid, body);
                else await C.api.post(`/api/v1/garage/${vid}/records`, body);
                go("#vehicle/" + vid);
            });
        });
    };
    route(/^record\/(\d+)(?:\/(\d+))?$/, recordEdit);

    // =====================================================================
    //  TƏMİRİN CANLI İZLƏNMƏSİ
    // =====================================================================

    const STAGES = [["Received", "Qəbul", "fa-solid fa-check"], ["Diagnostics", "Diaqnostika", "fa-solid fa-magnifying-glass"],
                    ["InRepair", "Təmirdə", "fa-solid fa-screwdriver-wrench"], ["Ready", "Hazırdır", "fa-solid fa-star"]];
    const stageLabel = (s) => (STAGES.find((x) => x[0] === s) || [, s])[1];
    function stepper(stage, compact) {
        const cur = STAGES.findIndex((s) => s[0] === stage);
        return `<ol class="def-steps ${compact ? "is-compact" : ""}">${STAGES.map((s, i) => `
            <li class="${i <= cur ? "is-done" : ""} ${i === cur ? "is-current" : ""}"><span><i class="${s[2]}"></i></span><em>${T(s[1])}</em></li>`).join("")}</ol>`;
    }
    function badge(r) {
        const [cls, text] = r.stage === "Ready" ? ["is-ok", stageLabel(r.stage)] : r.stage ? ["is-info", stageLabel(r.stage)]
            : r.status === "Confirmed" ? ["is-ok", "Təsdiqləndi"] : r.status === "Rejected" ? ["is-bad", "Rədd edildi"] : ["is-wait", "Gözləyir"];
        return `<span class="def-badge ${cls}">${T(text)}</span>`;
    }
    function savedCodes() {
        try { return JSON.parse(localStorage.getItem("de.reservations") || "[]").filter((c) => /^[0-9a-f]{32}$/i.test(c)); } catch (e) { return []; }
    }
    function history(stages) {
        if (!stages.length) return `<p class="def-muted">${T("Usta mərhələ əlavə edəndə burada görünəcək.")}</p>`;
        return `<div class="def-timeline">${stages.slice().reverse().map((s) => `
            <div class="def-card def-timeline__item">
                <div class="def-row"><b class="def-grow">${T(stageLabel(s.stage))}</b><small class="def-muted">${when(s.createdAt)}</small></div>
                ${s.note ? `<p>${esc(s.note)}</p>` : ""}
                ${s.photos.length ? `<div class="def-photos">${s.photos.map((p) => `<img src="${esc(abs(p))}" alt="" loading="lazy" data-photo>`).join("")}</div>` : ""}
            </div>`).join("")}</div>`;
    }

    route(/^repairs$/, async () => {
        const list = user() ? await C.api.get("/api/v1/reservations/mine") : [];
        // Girişsiz edilmiş (brauzerdə saxlanmış kodlar)
        for (const code of savedCodes().filter((c) => !list.some((r) => r.code === c)).slice(0, 10)) {
            try { list.push(await C.api.get("/api/v1/reservations/track/" + code)); } catch (e) { /* silinib */ }
        }
        list.sort((a, b) => (a.start < b.start ? 1 : -1));
        return nav() + header(t("Təmirlərim"), t("Rezervasiyalar və təmirin gedişi"), "fa-solid fa-screwdriver-wrench",
            `<a class="def-btn def-btn--primary" href="${esc(C.bookUrl || "/Reservation")}"><i class="fa-solid fa-plus"></i> ${T("Rezervasiya")}</a>`) +
            (list.length ? list.map((r) => `
                <a class="def-card def-pad def-repair" href="${r.id && user() ? "#repair/" + r.id : "#track/" + r.code}">
                    <div class="def-row"><div class="def-grow"><h3>${esc(r.service)}</h3><p class="def-muted">${esc(r.date)} · ${esc(r.time)}${r.vehicleName ? " · " + esc(r.vehicleName) : ""}</p></div>${badge(r)}</div>
                    ${r.status !== "Rejected" ? stepper(r.stage, true) : `<p class="def-bad">${esc(r.reason || "")}</p>`}
                    ${r.canReview ? `<div class="def-alert is-soon"><i class="fa-regular fa-star"></i> ${T("Təmir necə oldu? Qiymətləndirin")}</div>` : ""}
                </a>`).join("")
                : empty("fa-solid fa-screwdriver-wrench", T("Hələ rezervasiyanız yoxdur."), `<a class="def-btn def-btn--primary" href="${esc(C.bookUrl || "/Reservation")}">${T("Rezervasiya")}</a>`));
    });

    const repairView = async (id, code) => {
        const r = id ? await C.api.get("/api/v1/reservations/mine/" + id) : await C.api.get("/api/v1/reservations/track/" + code);
        const home = await homeInfo(), maps = mapsUrl(home), c = home.contact || {};
        const upcoming = r.status !== "Rejected" && !r.stage && new Date(r.start.replace(/Z?$/, "+04:00")) > new Date();
        return nav() + header(t("Təmirin gedişi"), r.service, "fa-solid fa-screwdriver-wrench",
            `<button type="button" class="def-btn def-btn--ghost" data-share="${esc(r.code)}"><i class="fa-solid fa-share-nodes"></i> ${T("Paylaş")}</button>`) +
            `<div class="def-card def-pad">
                <div class="def-row"><div class="def-grow"><h2>${esc(r.service)}</h2><p class="def-muted">${esc(r.date)} · ${esc(r.time)}${r.vehicleName ? " · " + esc(r.vehicleName) : ""}</p></div>${badge(r)}</div>
                ${r.status !== "Rejected" ? stepper(r.stage) : `<p class="def-bad">${esc(r.reason || "")}</p>`}
                <p class="def-live"><span></span> ${T("Canlı — usta mərhələni dəyişən kimi yenilənir")}</p>
            </div>
            ${r.canReview ? `<a class="def-cta" href="#review-new/${r.id}"><div><b>${T("Avtomobiliniz hazırdır!")}</b><span>${T("Təmir necə oldu? Qiymətləndirin")}</span></div><em>★★★★★</em></a>` : ""}
            ${r.reviewRating ? `<p class="def-center def-muted">${T("Sizin qiymətiniz:")} <span class="def-stars">${stars(r.reviewRating)}</span></p>` : ""}
            <div class="def-quick">
                ${upcoming ? `<button type="button" data-ics><i class="fa-regular fa-calendar-plus"></i><span>${T("Təqvimə əlavə et")}</span></button>` : ""}
                <a href="${esc(maps.google)}" target="_blank" rel="noopener"><i class="fa-solid fa-location-arrow"></i><span>${T("Yol göstər")}</span></a>
                <a href="${esc(maps.waze)}" target="_blank" rel="noopener"><i class="fa-brands fa-waze"></i><span>Waze</span></a>
                ${c.phone ? `<a href="tel:${esc(String(c.phone).replace(/[^\d+]/g, ""))}"><i class="fa-solid fa-phone"></i><span>${T("Zəng et")}</span></a>` : ""}
                <a href="${esc(waLink((home.whatsApp || {}).phoneNumber || c.whatsApp || c.phone, t("Salam! {0} ({1} {2}) rezervasiyam barədə yazıram.", r.service, r.date, r.time)))}" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i><span>WhatsApp</span></a>
            </div>
            <h2 class="def-h2">${T("Ustanın qeydləri")}</h2>
            ${history(r.stages)}`;
    };
    repairView.after = async (el, args) => {
        const code = el.querySelector("[data-share]").dataset.share;
        el.querySelector("[data-share]").addEventListener("click", () => share(t("Təmirin gedişi"), (C.siteUrl || location.origin) + "/track/?c=" + code));
        el.querySelectorAll("[data-photo]").forEach((i) => i.addEventListener("click", () => lightbox(i.src)));
        const ics = el.querySelector("[data-ics]");
        if (ics) ics.addEventListener("click", async () => {
            const r = args[0] ? await C.api.get("/api/v1/reservations/mine/" + args[0]) : await C.api.get("/api/v1/reservations/track/" + code);
            const home = await homeInfo();
            downloadIcs("DoctorEngine — " + r.service, r.start, (home.map || {}).address || (home.contact || {}).address, t("İzləmə kodu: {0}", r.code));
        });
        // Canlı: usta mərhələni dəyişən kimi
        if (await loadSignalR()) {
            try {
                const hub = new signalR.HubConnectionBuilder().withUrl((C.hubBase || "") + "/reservationHub").withAutomaticReconnect().build();
                const refresh = () => { if (document.body.contains(el)) render(); };
                hub.on("StageChanged", refresh);
                hub.on("StatusChanged", refresh);
                await hub.start();
                await hub.invoke("Track", [code]);
                cleanup.push(() => hub.stop());
            } catch (e) { console.warn(e); }
        }
    };
    route(/^repair\/(\d+)$/, (id) => repairView(id, null));
    route(/^track\/([0-9a-fA-F]{32})$/, (code) => repairView(null, code.toLowerCase()));
    routes[routes.length - 1][1].after = repairView.after;
    routes[routes.length - 2][1].after = repairView.after;

    // ---------- Usta: mərhələ, qeyd, şəkillər ----------
    const adminRepair = async (id) => {
        if (!isAdmin()) return nav() + empty("fa-solid fa-lock", T("Bu bölmə yalnız ustalar üçündür."));
        const d = await C.api.get("/api/v1/admin/reservations/" + id), r = d.reservation;
        const next = STAGES[Math.min(STAGES.findIndex((s) => s[0] === d.stage) + 1, STAGES.length - 1)][0];
        return nav() + header(t("Təmir mərhələsi"), `${r.fullName} · ${r.phone}`, "fa-solid fa-screwdriver-wrench") +
            `<div class="def-card def-pad">
                <h3>${esc(r.serviceName)} · ${esc(day(r.dateTime))} ${esc(String(r.dateTime).slice(11, 16))}</h3>
                ${d.vehicleName ? `<p class="def-muted">${esc(d.vehicleName)}</p>` : ""}
                ${r.note ? `<p class="def-muted">${esc(r.note)}</p>` : ""}
                ${stepper(d.stage)}
                <div class="def-row def-gap"><a class="def-btn def-btn--soft def-btn--small" href="tel:${esc(r.phone)}"><i class="fa-solid fa-phone"></i> ${T("Zəng et")}</a>
                    <a class="def-btn def-btn--soft def-btn--small" target="_blank" rel="noopener" href="${esc(waLink(r.whatsApp || r.phone))}"><i class="fa-brands fa-whatsapp"></i> WhatsApp</a></div>
            </div>
            <form class="def-card def-pad def-form" data-stage-form>
                <h3>${T("Yeni mərhələ")}</h3>
                <div class="def-chips">${STAGES.map((s) => `<label class="def-chip"><input type="radio" name="stage" value="${s[0]}" ${s[0] === next ? "checked" : ""}><span>${T(s[1])}</span></label>`).join("")}</div>
                <label class="def-field"><span>${T("Qeyd (müştəri görür)")}</span><textarea name="note" rows="3" maxlength="1000" placeholder="${T("Məs. Mühərrik yağı və filtr dəyişdirildi")}"></textarea></label>
                <label class="def-field"><span>${T("Şəkillər (maks. 8)")}</span><input type="file" name="photos" accept="image/jpeg,image/png,image/webp" multiple></label>
                <p class="def-muted def-small">${d.userName ? T("Müştəriyə (@{0}) bildiriş gedəcək.", d.userName) : T("Rezervasiya girişsiz edilib — müştəri statusu izləmə kodu ilə görür.")}</p>
                <div class="def-actions"><button class="def-btn def-btn--primary" type="submit">${T("Yadda saxla və bildir")}</button></div>
            </form>
            <h2 class="def-h2">${T("Ustanın qeydləri")}</h2>
            ${history(d.stages)}`;
    };
    adminRepair.after = (el, [id]) => {
        el.querySelectorAll("[data-photo]").forEach((i) => i.addEventListener("click", () => lightbox(i.src)));
        const form = el.querySelector("[data-stage-form]");
        if (!form) return;
        form.addEventListener("submit", async (e) => {
            e.preventDefault();
            const fd = new FormData();
            fd.append("stage", form.elements.stage.value);
            fd.append("note", form.elements.note.value);
            const files = Array.from(form.elements.photos.files || []).slice(0, 8);
            files.forEach((f) => fd.append("photos", f));
            await run(form.querySelector("[type=submit]"), async () => {
                await C.api.form(`/api/v1/admin/reservations/${id}/stage`, fd);
                toast(t("Mərhələ yeniləndi: {0}", t(stageLabel(form.elements.stage.value))));
                render();
            });
        });
    };
    route(/^admin\/repair\/(\d+)$/, adminRepair);

    // Davamı aşağıda: zəmanət, rəylər, bildirişlər, QR, videolar
    DEF._internal = { route, routes, render, nav, header, empty, needLogin, esc, t, T, abs, user, isAdmin, go, day, when, ago, stars, toast, fail, run, lightbox, share, homeInfo, mapsUrl, waLink, loadSignalR, get C() { return C; }, addCleanup: (f) => cleanup.push(f) };
})();

/* ---------- Hissə 2: zəmanət, rəylər, bildirişlər, QR skan ---------- */
(function () {
    "use strict";
    const I = window.DEF._internal;
    const { route, render, nav, header, empty, needLogin, esc, t, T, abs, user, isAdmin, go, day, ago, stars, toast, run, share, homeInfo } = I;
    const C = () => I.C;

    // =====================================================================
    //  RƏQƏMSAL ZƏMANƏT KARTI
    // =====================================================================

    function warState(w) {
        return w.state === "expired" ? ["is-bad", t("Bitib")] : w.state === "soon" ? ["is-wait", t("{0} gün qalıb", w.daysLeft)] : ["is-ok", t("Aktiv · {0} gün", w.daysLeft)];
    }
    const spaced = (c) => (c && c.length === 10 ? c.slice(0, 5) + " " + c.slice(5) : c);

    /** Servisin xəritəsi — toxunanda Waze / Google Maps / Yandex ... seçimi (js/nav-chooser.js) */
    async function visitCard() {
        const home = await homeInfo(), m = home.map || {}, c = home.contact || {};
        const address = m.address || c.address || "";
        if (!m.mapUrl && !address) return "";
        return `<div class="def-card def-pad def-visit">
                <div class="def-row"><h3 class="def-grow"><i class="fa-solid fa-location-dot"></i> ${T("Servisə gəlin")}</h3></div>
                ${address ? `<p class="def-muted def-small">${esc(address)}</p>` : ""}
                ${m.mapUrl
                    ? `<div class="def-visit__map" data-de-nav data-map-url="${esc(m.mapUrl)}" data-address="${esc(address)}"><iframe src="${esc(m.mapUrl)}" loading="lazy" tabindex="-1" referrerpolicy="no-referrer-when-downgrade" title="${T("Xəritə")}"></iframe></div>`
                    : `<button type="button" class="def-btn def-btn--primary" data-nav-open><i class="fa-solid fa-location-arrow"></i> ${T("Yol göstər")}</button>`}
            </div>`;
    }
    function bindVisit(el) {
        if (!window.deNav) return;
        window.deNav.scan(el);
        const b = el.querySelector("[data-nav-open]");
        if (b) b.addEventListener("click", async () => {
            const home = await homeInfo();
            window.deNav.open({ mapUrl: (home.map || {}).mapUrl, address: (home.map || {}).address || (home.contact || {}).address });
        });
    }

    const warranties = async () => {
        if (!user()) return nav() + needLogin("fa-solid fa-shield-halved", T("Zəmanət kartlarınızı görmək üçün hesabınıza daxil olun."));
        const list = await C().api.get("/api/v1/warranty-cards/mine");
        return nav() + header(t("Zəmanətlərim"), t("Rəqəmsal zəmanət kartları"), "fa-solid fa-shield-halved",
            `<button type="button" class="def-btn def-btn--primary" data-add-code><i class="fa-solid fa-plus"></i> ${T("Kodla əlavə et")}</button>`) +
            (list.length ? `<div class="def-grid">${list.map((w) => {
                const [cls, text] = warState(w);
                return `<a class="def-war" href="#warranty/${esc(w.code)}">
                    <div class="def-row"><span class="def-grow"><i class="fa-solid fa-shield-halved"></i> ${T("Zəmanət kartı")}</span><span class="def-badge ${cls}">${esc(text)}</span></div>
                    <h3>${esc(w.vehicleModel)} · ${w.vehicleYear}</h3>
                    <div class="def-war__code">${esc(spaced(w.code))}</div>
                    <div class="def-row"><span class="def-grow">${esc(w.customerFullName)}</span><span>${T("Bitir: {0}", day(w.expiresAt))}</span></div>
                </a>`;
            }).join("")}</div>`
                : empty("fa-solid fa-shield-halved", T("Hələ zəmanət kartınız yoxdur. Sənəddəki QR kodu skan edin və ya kodu yazın."))) +
            await visitCard();
    };
    warranties.after = (el) => {
        bindVisit(el);
        const b = el.querySelector("[data-add-code]");
        if (b) b.addEventListener("click", async () => {
            const code = prompt(t("Zəmanət sənədindəki 10 simvollu kodu yazın"));
            if (!code) return;
            await run(b, async () => {
                const w = await C().api.post("/api/v1/warranty-cards/claim", { code: code.trim() });
                go("#warranty/" + w.code);
            });
        });
    };
    route(/^warranties$/, warranties);

    const warranty = async (code) => {
        const w = await C().api.get("/api/v1/warranty-cards/" + encodeURIComponent(code));
        const [cls, text] = warState(w);
        return nav() + header(t("Zəmanət kartı"), `${w.vehicleModel} · ${w.vehicleYear}`, "fa-solid fa-shield-halved") +
            `<div class="def-war def-war--big">
                <div class="def-row"><div class="def-grow"><h3>${esc(w.vehicleModel)} · ${w.vehicleYear}</h3><span>${esc(w.customerFullName)}</span></div><span class="def-badge ${cls}">${esc(text)}</span></div>
                <div class="def-qr"><img src="${esc(abs("/api/v1/warranty-cards/" + w.code + "/qr"))}" alt="QR"></div>
                <div class="def-war__code def-center" data-copy title="${T("Kopyala")}">${esc(spaced(w.code))}</div>
                <p class="def-center def-small">${T("Servisdə bu QR kodu göstərin")}</p>
                <div class="def-row"><span class="def-grow">${T("Verilib: {0}", day(w.issuedAt))}</span><b>${T("Bitir: {0}", day(w.expiresAt))}</b></div>
            </div>
            ${!w.mine ? `<div class="def-actions def-center"><button type="button" class="def-btn def-btn--primary" data-claim>${T("Hesabıma əlavə et")}</button></div>` : ""}
            <div class="def-card def-pad">
                <h3>${T("Detallar")}</h3>
                <table class="def-table"><thead><tr><th>${T("Detal")}</th><th>${T("Zəmanət")}</th><th>${T("Bitir")}</th></tr></thead><tbody>
                ${w.items.map((i) => `<tr><td>${esc(i.partName)}</td><td>${T("{0} ay", i.months)}</td><td class="${i.expired ? "def-bad" : i.daysLeft <= 30 ? "def-warn" : "def-ok"}">${i.expired ? T("Bitib") : day(i.expiresAt)}</td></tr>`).join("")}
                </tbody></table>
                ${w.vin ? `<p class="def-muted"><b>VIN</b> ${esc(w.vin)}</p>` : ""}
                <h3>${T("Zəmanət şərtləri")}</h3><p class="def-pre">${esc(w.terms)}</p>
                <p class="def-muted def-small">${T("Zəmanət bitməyə 30 və 7 gün qalmış xatırlatma göndərəcəyik.")}</p>
                <div class="def-actions"><button type="button" class="def-btn def-btn--navy" data-pdf><i class="fa-regular fa-file-pdf"></i> ${T("PDF yüklə")}</button></div>
            </div>` + await visitCard();
    };
    warranty.after = (el, [code]) => {
        bindVisit(el);
        const c = el.querySelector("[data-copy]");
        c.addEventListener("click", async () => { try { await navigator.clipboard.writeText(code); toast(t("Kopyalandı")); } catch (e) { /* */ } });
        const claim = el.querySelector("[data-claim]");
        if (claim) claim.addEventListener("click", async () => {
            if (!user()) { location.href = C().loginUrl + encodeURIComponent(location.pathname + location.hash); return; }
            await run(claim, async () => { await C().api.post("/api/v1/warranty-cards/claim", { code }); toast(t("Zəmanət kartı hesabınıza əlavə olundu.")); render(); });
        });
        el.querySelector("[data-pdf]").addEventListener("click", (e) => run(e.currentTarget, async () => {
            const f = await C().api.file("/api/v1/warranty-cards/" + encodeURIComponent(code) + "/pdf");
            const a = document.createElement("a");
            a.href = URL.createObjectURL(f.blob);
            a.download = f.name && f.name !== "fayl" ? f.name : "zemanet_" + code + ".pdf";
            a.click();
            setTimeout(() => URL.revokeObjectURL(a.href), 4000);
        }));
    };
    route(/^warranty\/([A-Za-z0-9]{10})$/, warranty);

    // =====================================================================
    //  RƏYLƏR
    // =====================================================================

    function reviewCard(r, admin) {
        return `<div class="def-card def-pad def-review">
            <div class="def-row"><span class="def-avatar">${r.avatarUrl ? `<img src="${esc(abs(r.avatarUrl))}" alt="">` : esc((r.name || "?")[0])}</span>
                <div class="def-grow"><b>${esc(r.name)}</b><small class="def-muted">${[r.serviceName, ago(r.createdAt)].filter(Boolean).map(esc).join(" · ")}</small></div>
                <span class="def-stars">${stars(r.rating)}</span></div>
            ${r.text ? `<p>${esc(r.text)}</p>` : ""}
            ${r.adminReply ? `<div class="def-reply"><b>${T("DoctorEngine cavabı")}</b><p>${esc(r.adminReply)}</p></div>` : ""}
            ${r.status === "Pending" && !admin ? `<span class="def-badge is-wait">${T("Yoxlanılır")}</span>` : ""}
            ${admin ? `<div class="def-row def-gap">
                <button type="button" class="def-btn def-btn--small def-btn--ok" data-approve="${r.id}">${T("Təsdiqlə")}</button>
                <button type="button" class="def-btn def-btn--small def-btn--soft" data-reject="${r.id}">${T("Rədd et")}</button>
                <button type="button" class="def-btn def-btn--small def-btn--danger" data-delete="${r.id}">${T("Sil")}</button></div>` : ""}
        </div>`;
    }

    route(/^reviews$/, async () => {
        const page = await C().api.get("/api/v1/reviews?take=50");
        const mine = user() ? (await C().api.get("/api/v1/reviews/mine")).filter((r) => r.status !== "Approved") : [];
        const max = Math.max(1, page.count);
        return nav() + header(t("Rəylər"), t("Müştərilərimizin fikirləri"), "fa-regular fa-star",
            `<a class="def-btn def-btn--primary" href="#review-new"><i class="fa-regular fa-pen-to-square"></i> ${T("Rəy yaz")}</a>`) +
            `<div class="def-card def-pad def-rating">
                <div class="def-rating__score"><b>${page.average.toFixed(1)}</b><span class="def-stars">${stars(Math.round(page.average))}</span><small>${T("{0} rəy", page.count)}</small></div>
                <div class="def-rating__bars">${[5, 4, 3, 2, 1].map((s) => `<div><span>${s}★</span><i><em style="width:${page.distribution[s - 1] / max * 100}%"></em></i><span>${page.distribution[s - 1]}</span></div>`).join("")}</div>
            </div>
            ${mine.length ? `<h2 class="def-h2">${T("Yoxlanılır")}</h2>${mine.map((r) => reviewCard(r)).join("")}` : ""}
            ${page.items.length ? page.items.map((r) => reviewCard(r)).join("") : `<p class="def-muted def-center">${T("Hələ rəy yoxdur.")}</p>`}`;
    });

    const reviewNew = async (resId) => {
        if (!user()) return nav() + needLogin("fa-regular fa-star", T("Rəy yazmaq üçün hesabınıza daxil olun."));
        let service = "";
        if (resId) { try { service = (await C().api.get("/api/v1/reservations/mine/" + resId)).service; } catch (e) { /* */ } }
        return nav() + header(t("Rəy yaz"), service, "fa-regular fa-star") +
            `<form class="def-card def-pad def-form def-center" data-review-form>
                <h3>${T("Xidmətimizi necə qiymətləndirirsiniz?")}</h3>
                <div class="def-star-input">${[1, 2, 3, 4, 5].map((n) => `<button type="button" data-star="${n}" class="is-on">★</button>`).join("")}</div>
                <p class="def-rate-label" data-rate-label>${T("Əla!")}</p>
                <label class="def-field"><textarea name="text" rows="4" maxlength="1000" placeholder="${T("Təəssüratınızı yazın (istəyə görə)")}"></textarea></label>
                <p class="def-muted def-small">${T("Rəy yoxlanıldıqdan sonra tətbiqdə və saytda dərc olunacaq.")}</p>
                <div class="def-actions def-center"><button class="def-btn def-btn--primary" type="submit">${T("Göndər")}</button></div>
            </form>`;
    };
    reviewNew.after = (el, [resId]) => {
        const form = el.querySelector("[data-review-form]");
        if (!form) return;
        const labels = ["Çox pis", "Pis", "Normal", "Yaxşı", "Əla!"];
        let rating = 5;
        form.querySelectorAll("[data-star]").forEach((b) => b.addEventListener("click", () => {
            rating = +b.dataset.star;
            form.querySelectorAll("[data-star]").forEach((x) => x.classList.toggle("is-on", +x.dataset.star <= rating));
            form.querySelector("[data-rate-label]").textContent = t(labels[rating - 1]);
        }));
        form.addEventListener("submit", async (e) => {
            e.preventDefault();
            await run(form.querySelector("[type=submit]"), async () => {
                await C().api.post("/api/v1/reviews", { reservationId: resId ? +resId : null, rating, text: form.elements.text.value.trim() || null });
                toast(t("Rəyiniz qəbul edildi və yoxlanıldıqdan sonra dərc olunacaq."));
                go("#reviews");
            });
        });
    };
    route(/^review-new(?:\/(\d+))?$/, reviewNew);

    const adminReviews = async (status) => {
        if (!isAdmin()) return nav() + empty("fa-solid fa-lock", T("Bu bölmə yalnız ustalar üçündür."));
        status = status || "Pending";
        const list = await C().api.get("/api/v1/reviews/admin?status=" + status);
        const tabs = [["Pending", "Yoxlanılır"], ["Approved", "Dərc olunub"], ["Rejected", "Rədd edilib"]];
        return nav() + header(t("Rəylər"), t("Təsdiqlə, cavab yaz"), "fa-solid fa-user-shield") +
            `<div class="def-tabs">${tabs.map((x) => `<a href="#admin/reviews/${x[0]}" class="${x[0] === status ? "is-active" : ""}">${T(x[1])}</a>`).join("")}</div>` +
            (list.length ? list.map((r) => reviewCard(r, true)).join("") : `<p class="def-muted def-center">${T("Siyahı boşdur.")}</p>`);
    };
    adminReviews.after = (el) => {
        el.querySelectorAll("[data-approve]").forEach((b) => b.addEventListener("click", async () => {
            const reply = prompt(t("Cavab (istəyə görə) — rəyin altında görünəcək"), "");
            if (reply === null) return;
            await run(b, async () => { await C().api.post(`/api/v1/reviews/${b.dataset.approve}/approve`, { reply }); render(); });
        }));
        el.querySelectorAll("[data-reject]").forEach((b) => b.addEventListener("click", () =>
            run(b, async () => { await C().api.post(`/api/v1/reviews/${b.dataset.reject}/reject`); render(); })));
        el.querySelectorAll("[data-delete]").forEach((b) => b.addEventListener("click", async () => {
            if (!confirm(t("Rəy silinsin?"))) return;
            await run(b, async () => { await C().api.del("/api/v1/reviews/" + b.dataset.delete); render(); });
        }));
    };
    route(/^admin\/reviews(?:\/(\w+))?$/, adminReviews);

    // =====================================================================
    //  BİLDİRİŞLƏR
    // =====================================================================

    const NOTIF = {
        reel_like: ["videonuzu bəyəndi", "fa-solid fa-heart"], reel_comment: ["videonuza rəy yazdı", "fa-regular fa-comment"],
        comment_reply: ["rəyinizə cavab verdi", "fa-regular fa-comment"], comment_like: ["rəyinizi bəyəndi", "fa-solid fa-heart"],
        repair_stage: ["Təmir: {0}", "fa-solid fa-screwdriver-wrench"], reservation_reminder: ["Sabah rezervasiyanız var", "fa-regular fa-calendar"],
        vehicle_due: ["", "fa-regular fa-clock"], warranty_expiring: ["Zəmanətin bitməsinə az qalıb", "fa-solid fa-shield-halved"],
        review_request: ["Təmir necə oldu? Qiymətləndirin", "fa-regular fa-star"], review_approved: ["Rəyiniz dərc olundu", "fa-regular fa-star"],
        review_new: ["yeni rəy yazdı", "fa-regular fa-star"]
    };
    const STAGE_AZ = { Received: "Qəbul", Diagnostics: "Diaqnostika", InRepair: "Təmirdə", Ready: "Hazırdır" };
    function notifText(n) {
        if (n.type === "vehicle_due") return t(n.refCode === "oil" ? "yağ dəyişmə vaxtı çatır" : "texniki baxım vaxtı çatır");
        if (n.type === "repair_stage") return t("Təmir: {0}", t(STAGE_AZ[n.refCode] || n.refCode || ""));
        return t((NOTIF[n.type] || [""])[0]);
    }
    function notifHref(n) {
        switch (n.type) {
            case "reel_like": return "#reel/" + n.reelId;
            case "reel_comment": case "comment_reply": case "comment_like": return "#reel/" + n.reelId + "/comments";
            case "repair_stage": case "reservation_reminder": return "#repair/" + n.refId;
            case "vehicle_due": return "#vehicle/" + n.refId;
            case "warranty_expiring": return "#warranty/" + n.refCode;
            case "review_request": return "#review-new/" + n.refId;
            case "review_approved": return "#reviews";
            case "review_new": return "#admin/reviews";
            default: return "#notifications";
        }
    }

    route(/^notifications$/, async () => {
        if (!user()) return nav() + needLogin("fa-regular fa-bell", T("Bildirişləri görmək üçün hesabınıza daxil olun."));
        const page = await C().api.get("/api/v1/notifications?take=50");
        return nav() + header(t("Bildirişlər"), page.unread ? t("{0} oxunmamış", page.unread) : "", "fa-regular fa-bell",
            page.items.length ? `<div class="def-row def-gap"><button type="button" class="def-btn def-btn--ghost def-btn--small" data-read-all><i class="fa-solid fa-check-double"></i> ${T("Hamısını oxundu et")}</button>
                <button type="button" class="def-btn def-btn--ghost def-btn--small" data-delete-all><i class="fa-regular fa-trash-can"></i></button></div>` : "") +
            (page.items.length ? `<div class="def-card def-list">${page.items.map((n) => `
                <div class="def-notif ${n.isRead ? "" : "is-unread"}">
                    <a href="${notifHref(n)}" data-open="${n.id}" class="def-row def-grow">
                        <span class="def-avatar">${n.actorAvatarUrl ? `<img src="${esc(abs(n.actorAvatarUrl))}" alt="">` : esc((n.actorName || "D")[0])}<i class="${(NOTIF[n.type] || ["", "fa-regular fa-bell"])[1]}"></i></span>
                        <span class="def-grow"><b>${esc(n.actorName)}</b> ${esc(notifText(n))}${n.snippet ? `: <span class="def-muted">${esc(n.snippet)}</span>` : ""} <small class="def-muted">${ago(n.createdAt)}</small></span>
                    </a>
                    <button type="button" class="def-icon-btn" data-del="${n.id}" title="${T("Sil")}"><i class="fa-regular fa-trash-can"></i></button>
                </div>`).join("")}</div>`
                : empty("fa-regular fa-bell", T("Hələ bildiriş yoxdur.")));
    });
    routes_after(/^notifications$/, (el) => {
        el.querySelectorAll("[data-open]").forEach((a) => a.addEventListener("click", () => { C().api.post(`/api/v1/notifications/${a.dataset.open}/read?read=true`).catch(() => { }); }));
        el.querySelectorAll("[data-del]").forEach((b) => b.addEventListener("click", () => run(b, async () => { await C().api.del("/api/v1/notifications/" + b.dataset.del); render(); })));
        const all = el.querySelector("[data-read-all]");
        if (all) all.addEventListener("click", () => run(all, async () => { await C().api.post("/api/v1/notifications/read-all"); render(); }));
        const del = el.querySelector("[data-delete-all]");
        if (del) del.addEventListener("click", async () => {
            if (!confirm(t("Bütün bildirişlər silinsin?"))) return;
            await run(del, async () => { await C().api.del("/api/v1/notifications"); render(); });
        });
    });
    function routes_after(re, fn) {
        const r = I.routes.find((x) => String(x[0]) === String(re));
        if (r) r[1].after = fn;
    }

    // =====================================================================
    //  QR SKAN (kamera: BarcodeDetector; yoxdursa — kodu yazmaq)
    // =====================================================================

    async function openCode(text) {
        const s = String(text || "").trim();
        let m;
        if (/^[0-9a-f]{32}$/i.test(s)) return openTrack(s.toLowerCase());
        const compact = s.replace(/[-\s]/g, "");
        if (/^[A-HJ-NP-Za-hj-np-z2-9]{10}$/.test(compact)) { go("#warranty/" + compact.toUpperCase()); return true; }
        try {
            const u = new URL(s);
            if (u.protocol === "doctorengine:") { const p = (u.host + u.pathname).replace(/^\/+/, ""); go("#" + p); return true; }
            const first = u.pathname.split("/").filter(Boolean)[0] || "";
            if (first === "reel" && (m = u.searchParams.get("id"))) { go("#reel/" + m); return true; }
            if (first === "track" && (m = u.searchParams.get("c"))) return openTrack(m.toLowerCase());
            if (first === "warranty" && (m = u.searchParams.get("c"))) { go("#warranty/" + m.toUpperCase()); return true; }
        } catch (e) { /* link deyil */ }
        return false;
    }
    async function openTrack(code) {
        if (isAdmin()) {
            try { const r = await C().api.get("/api/v1/admin/scan?code=" + code); go("#admin/repair/" + r.id); return true; } catch (e) { /* */ }
        }
        go("#track/" + code);
        return true;
    }

    route(/^scan$/, async () => nav() + header(t("QR skan"), t("Rezervasiya və ya zəmanət kodunu oxut"), "fa-solid fa-qrcode") +
        `<div class="def-card def-pad def-center">
            ${"BarcodeDetector" in window ? `<div class="def-scan"><video playsinline muted></video><i></i></div><p class="def-muted def-small" data-scan-hint>${T("Kameranı QR koda tutun")}</p>`
                : `<p class="def-muted">${T("Bu brauzer kamera ilə skan etməyi dəstəkləmir — kodu yazın.")}</p>`}
            <form class="def-form def-row def-gap" data-code-form>
                <input class="def-grow" name="code" placeholder="${T("Kodu və ya linki yazın")}" maxlength="300">
                <button class="def-btn def-btn--primary" type="submit">${T("Aç")}</button>
            </form>
        </div>`);
    routes_after(/^scan$/, async (el) => {
        el.querySelector("[data-code-form]").addEventListener("submit", async (e) => {
            e.preventDefault();
            if (!await openCode(e.target.elements.code.value)) toast(t("Bu kod tanınmadı."), "error");
        });
        const video = el.querySelector(".def-scan video");
        if (!video) return;
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } });
            video.srcObject = stream;
            await video.play();
            const detector = new BarcodeDetector({ formats: ["qr_code"] });
            let alive = true;
            I.addCleanup(() => { alive = false; stream.getTracks().forEach((tr) => tr.stop()); });
            const tick = async () => {
                if (!alive) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes.length && await openCode(codes[0].rawValue)) return;
                } catch (e) { /* kadr hazır deyil */ }
                setTimeout(tick, 300);
            };
            tick();
        } catch (e) {
            el.querySelector("[data-scan-hint]").textContent = t("Kameraya icazə verilmədi — kodu yazın.");
        }
    });

    window.DEF.openCode = openCode;
})();

/* ---------- Hissə 3: Videolar (Reels) — lent, bəyən, rəylər, saxla, heşteq, paylaş, admin ---------- */
(function () {
    "use strict";
    const I = window.DEF._internal;
    const { route, render, nav, header, empty, esc, t, T, abs, user, isAdmin, go, ago, toast, run, share } = I;
    const C = () => I.C;
    const STICKERS = [["fire", "🔥"], ["love", "😍"], ["clap", "👏"], ["laugh", "😂"], ["wow", "😮"], ["cry", "😢"], ["heart", "❤️"], ["like", "👍"], ["hundred", "💯"], ["car", "🚗"], ["wrench", "🔧"], ["race", "🏁"]];
    const sticker = (c) => (STICKERS.find((s) => s[0] === c) || [, ""])[1];
    const compact = (n) => (n >= 1e6 ? (n / 1e6).toFixed(1) + "M" : n >= 1e3 ? (n / 1e3).toFixed(n >= 1e4 ? 0 : 1) + "K" : String(n));
    // Səs standart olaraq açıqdır; yalnız istifadəçi özü söndürübsə səssiz başlayır
    let muted = (() => { try { return localStorage.getItem("de.reels.muted") === "1"; } catch (e) { return false; } })();
    // Brauzer səsli avtomatik oynatmanı bloklayanda video müvəqqəti səssiz oynayır — ilk toxunuşda səs açılır
    let soundBlocked = false;
    const paintMute = () => document.querySelectorAll("[data-act=mute] i").forEach((i) => { i.className = "fa-solid " + (muted || soundBlocked ? "fa-volume-xmark" : "fa-volume-high"); });
    const applySound = () => { document.querySelectorAll(".def-reel video").forEach((v) => { v.muted = muted || soundBlocked; }); paintMute(); };
    let unlockArmed = false, unlockedAt = 0;
    // Səsi açan toxunuşun özü (pointerup → click) videonu dayandırmasın / səsi yenidən söndürməsin
    const justUnlocked = () => Date.now() - unlockedAt < 700;
    function unlockSound() {
        if (soundBlocked) unlockedAt = Date.now();
        soundBlocked = false; unlockArmed = false;
        ["pointerup", "touchend", "keydown", "click"].forEach((e) => document.removeEventListener(e, unlockSound, true));
        applySound();
    }
    function armUnlock() {
        if (unlockArmed) return;
        unlockArmed = true;
        ["pointerup", "touchend", "keydown", "click"].forEach((e) => document.addEventListener(e, unlockSound, true));
        I.addCleanup(() => { if (unlockArmed) { unlockArmed = false; ["pointerup", "touchend", "keydown", "click"].forEach((e) => document.removeEventListener(e, unlockSound, true)); } });
    }

    function askLogin() {
        if (confirm(t("Bəyənmək, rəy yazmaq və yadda saxlamaq üçün hesabınıza daxil olun. Daxil olmaq istəyirsiniz?")))
            location.href = C().loginUrl + encodeURIComponent(location.pathname + location.hash);
    }
    const caption = (s) => esc(s || "").replace(/#([\p{L}\p{N}_]+)/gu, (m, tag) => `<a href="#tag/${encodeURIComponent(tag.toLowerCase())}" class="def-tag">#${tag}</a>`);
    const shareUrl = (r) => r.shareUrl || (C().siteUrl || location.origin) + "/reel/?id=" + r.id;

    function reelItem(r) {
        // Masaüstündə düymələr videonun yanında (TikTok veb kimi), telefonda videonun üstündə
        return `<section class="def-reel" data-reel="${r.id}">
            <div class="def-reel__box is-paused">
                <video src="${esc(abs(r.videoUrl))}#t=0.1" playsinline loop preload="metadata" ${muted ? "muted" : ""}></video>
                <div class="def-reel__shade"></div>
                <span class="def-reel__playing" aria-hidden="true"><i class="fa-solid fa-play"></i></span>
                <button type="button" class="def-reel__mute" data-act="mute" title="${T("Səs")}" aria-label="${T("Səs")}"><i class="fa-solid ${muted ? "fa-volume-xmark" : "fa-volume-high"}"></i></button>
                <div class="def-reel__info">
                    <div class="def-reel__author"><span class="def-avatar def-avatar--sm">${r.authorAvatarUrl ? `<img src="${esc(abs(r.authorAvatarUrl))}" alt="">` : esc((r.author || "D")[0])}</span>
                        <b>${esc(r.author)}</b><small>${ago(r.createdAt)}</small></div>
                    ${r.caption ? `<p class="def-reel__caption">${caption(r.caption)}</p>` : ""}
                    <small class="def-reel__views"><i class="fa-regular fa-eye"></i> ${T("{0} baxış", compact(r.views))}</small>
                </div>
                <div class="def-reel__progress"><span></span></div>
                <div class="def-reel__heart"><i class="fa-solid fa-heart"></i></div>
            </div>
            <div class="def-reel__side">
                <button type="button" data-act="like" class="${r.liked ? "is-on" : ""}" aria-label="${T("Bəyən")}"><i class="fa-${r.liked ? "solid" : "regular"} fa-heart"></i><span>${compact(r.likes)}</span></button>
                <button type="button" data-act="comments" aria-label="${T("Rəylər")}"><i class="fa-regular fa-comment"></i><span>${compact(r.comments)}</span></button>
                <button type="button" data-act="save" class="${r.saved ? "is-on" : ""}" aria-label="${T("Yadda saxla")}"><i class="fa-${r.saved ? "solid" : "regular"} fa-bookmark"></i></button>
                <button type="button" data-act="share" aria-label="${T("Paylaş")}"><i class="fa-regular fa-paper-plane"></i></button>
                ${r.canDelete ? `<button type="button" data-act="edit" class="def-reel__edit" title="${T("Redaktə et")}" aria-label="${T("Redaktə et")}"><i class="fa-solid fa-pen"></i></button>
                <button type="button" data-act="delete" class="def-reel__del" title="${T("Sil")}" aria-label="${T("Sil")}"><i class="fa-regular fa-trash-can"></i></button>` : ""}
            </div>
        </section>`;
    }

    // ---------- Lent ----------
    function feedPage(opts) {
        const page = async (arg, extra) => {
            const tag = opts.tag ? arg : null;
            const url = opts.saved ? "/api/v1/reels/saved" : "/api/v1/reels?take=8" + (tag ? "&tag=" + encodeURIComponent(tag) : "");
            if (opts.saved && !user()) { askLogin(); return nav() + empty("fa-regular fa-bookmark", T("Hesabınıza daxil olun.")); }
            let items, hasMore = false;
            if (opts.single) {
                items = [await C().api.get("/api/v1/reels/" + arg)];
            } else {
                const p = await C().api.get(url);
                items = p.items; hasMore = p.hasMore;
            }
            const title = opts.saved ? t("Saxlanılanlar") : tag ? "#" + tag : t("Videolar");
            const sub = opts.saved ? t("Yadda saxladığınız videolar") : t("DoctorEngine ustalarının işindən");
            // Yığcam başlıq: video ekrana tam sığsın deyə böyük göy blok yoxdur
            const head = nav() + `<div class="def-rhead">
                <span class="def-head__icon"><i class="fa-solid ${opts.saved ? "fa-bookmark" : "fa-clapperboard"}"></i></span>
                <div class="def-rhead__text"><h1>${esc(title)}</h1><p>${esc(sub)}</p></div>
                <div class="def-rhead__tools">
                    ${isAdmin() ? `<a class="def-rbtn def-rbtn--primary" href="#admin/reel-new"><i class="fa-solid fa-plus"></i><span>${T("Video")}</span></a>` : ""}
                </div>
            </div>
            ${opts.saved ? "" : `<div class="def-rtags ${tag ? "has-tags" : ""}" data-tags>
                <a href="#reels" class="${!tag && !opts.single ? "is-on" : ""}">${T("Hamısı")}</a>
                ${tag ? `<a href="#tag/${encodeURIComponent(tag)}" class="is-on">#${esc(tag)}</a>` : ""}
            </div>`}`;
            if (!items.length) return head + empty(opts.saved ? "fa-regular fa-bookmark" : "fa-solid fa-clapperboard",
                opts.saved ? T("Videonun yanındakı işarəyə toxunub yadda saxlayın.") : T("Hələ video yoxdur."));
            feedState.items = items; feedState.hasMore = hasMore; feedState.url = url; feedState.single = !!opts.single;
            feedState.openComments = extra === "comments"; feedState.tag = tag;
            return head + `<div class="def-rstage">
                <div class="def-rtop">
                    <button type="button" class="def-rtop__back" data-back aria-label="${T("Geri")}"><i class="fa-solid fa-arrow-left"></i></button>
                    <b class="def-rtop__title">${esc(title)}</b>
                    ${isAdmin() ? `<a class="def-rtop__add" href="#admin/reel-new" aria-label="${T("Video əlavə et")}"><i class="fa-solid fa-plus"></i></a>` : ""}
                </div>
                <div class="def-reels" data-feed>${items.map(reelItem).join("")}${hasMore ? `<div class="def-reels__more" data-more></div>` : ""}</div>
                <div class="def-rnav" aria-label="${T("Videolar")}">
                    <button type="button" data-step="-1" aria-label="${T("Əvvəlki video")}"><i class="fa-solid fa-chevron-up"></i></button>
                    <button type="button" data-step="1" aria-label="${T("Növbəti video")}"><i class="fa-solid fa-chevron-down"></i></button>
                </div>
            </div>`;
        };
        page.after = feedAfter;
        return page;
    }
    const feedState = { items: [], hasMore: false, url: "", loading: false };

    async function feedAfter(el) {
        // Heşteqlər — çiplər (populyarlığa görə)
        const tagBox = el.querySelector("[data-tags]");
        if (tagBox) C().api.get("/api/v1/reels/tags").then((tags) => {
            if ((tags || []).length) tagBox.classList.add("has-tags");
            (tags || []).filter((x) => x.tag !== feedState.tag).slice(0, 20).forEach((x) => tagBox.insertAdjacentHTML("beforeend",
                `<a href="#tag/${encodeURIComponent(x.tag)}">#${esc(x.tag)} <small>${compact(x.count)}</small></a>`));
        }).catch(() => { });
        const feed = el.querySelector("[data-feed]");
        if (!feed) return;

        // Lent ekranın qalan hissəsinə sığır (yapışqan menyu nəzərə alınır)
        // Video səhifəni sürüşdürmədən tam görünsün: ekranın qalan hissəsindən bir az kiçik, ən çox 720px
        const phone = window.matchMedia("(max-width: 767px)");
        const fit = () => {
            if (phone.matches) {
                // Telefon: video bütün ekranı tutur (ünvan zolağı gizlənəndə də)
                const vh = window.visualViewport ? window.visualViewport.height : window.innerHeight;
                feed.parentElement.style.setProperty("--def-reel-h", Math.floor(vh) + "px");
                return;
            }
            const top = feed.getBoundingClientRect().top + window.scrollY;
            const free = window.innerHeight - top - 36;
            const h = Math.max(320, Math.min(free, 720));
            feed.parentElement.style.setProperty("--def-reel-h", Math.floor(h) + "px");
        };
        // Telefonda üzən WhatsApp/çat düymələri videonun düymələrini örtməsin
        document.body.classList.add("def-reels-on");
        I.addCleanup(() => document.body.classList.remove("def-reels-on"));
        if (window.visualViewport) { visualViewport.addEventListener("resize", fit); I.addCleanup(() => visualViewport.removeEventListener("resize", fit)); }
        el.querySelector("[data-back]")?.addEventListener("click", () => {
            // Kabinetin içindən gəlibsə — geri, birbaşa linklə açılıbsa — ana səhifəyə
            if (history.length > 1) history.back(); else location.href = "/";
        });
        // Şriftlər/heşteqlər yüklənəndə yuxarıdakı blokların hündürlüyü dəyişir — yenidən ölç
        fit(); requestAnimationFrame(fit); setTimeout(fit, 400);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(fit);
        if (tagBox && window.ResizeObserver) { const ro = new ResizeObserver(fit); ro.observe(tagBox); I.addCleanup(() => ro.disconnect()); }
        window.addEventListener("resize", fit);
        I.addCleanup(() => window.removeEventListener("resize", fit));

        // Yuxarı/aşağı düymələr və klaviatura oxları
        const step = (d) => feed.scrollBy({ top: d * feed.clientHeight, behavior: "smooth" });
        el.querySelectorAll("[data-step]").forEach((b) => b.addEventListener("click", () => step(+b.dataset.step)));
        const onKey = (e) => {
            if (e.target.closest("input, textarea, [contenteditable]") || document.querySelector(".def-drawer")) return;
            if (e.key === "ArrowDown" || e.key === "PageDown") { e.preventDefault(); step(1); }
            else if (e.key === "ArrowUp" || e.key === "PageUp") { e.preventDefault(); step(-1); }
            else if (e.key === "m" || e.key === "M") { const s = current(); if (s) action(s, "mute"); }
            else if (e.key === " ") { const v = current()?.querySelector("video"); if (v) { e.preventDefault(); v.paused ? v.play() : v.pause(); } }
        };
        const current = () => [...feed.querySelectorAll("[data-reel]")].find((s) => Math.abs(s.offsetTop - feed.scrollTop) < feed.clientHeight / 2);
        const syncNav = () => {
            const last = feed.scrollTop + feed.clientHeight >= feed.scrollHeight - 4;
            const up = el.querySelector("[data-step='-1']"), down = el.querySelector("[data-step='1']");
            if (up) up.disabled = feed.scrollTop < 4;
            if (down) down.disabled = last && !feedState.hasMore;
        };
        feed.addEventListener("scroll", syncNav, { passive: true });
        syncNav();
        document.addEventListener("keydown", onKey);
        I.addCleanup(() => document.removeEventListener("keydown", onKey));

        // Ekrandakı video oynayır, digərləri dayanır; baxış bir dəfə sayılır
        const viewed = new Set();
        const io = new IntersectionObserver((entries) => entries.forEach((en) => {
            const v = en.target.querySelector("video");
            if (en.isIntersecting && en.intersectionRatio > 0.6) {
                v.muted = muted || soundBlocked;
                v.play().catch(() => {
                    if (v.muted) return;
                    // Səsli oynatmaya icazə yoxdur: səssiz oynat, ilk toxunuşda səsi aç
                    soundBlocked = true; v.muted = true; paintMute(); armUnlock();
                    v.play().catch(() => { });
                });
                const id = en.target.dataset.reel;
                if (!viewed.has(id)) { viewed.add(id); setTimeout(() => C().api.post(`/api/v1/reels/${id}/view`).catch(() => { }), 3000); }
            } else v.pause();
        }), { threshold: [0, 0.6, 1] });
        const watch = (sec) => {
            io.observe(sec);
            const v = sec.querySelector("video"), box = sec.querySelector(".def-reel__box"), bar = sec.querySelector(".def-reel__progress span");
            const shape = () => {
                if (!v.videoWidth || !box.clientHeight) return;
                const vr = v.videoWidth / v.videoHeight, br = box.clientWidth / box.clientHeight;
                box.classList.toggle("is-contain", Math.abs(vr - br) / br > 0.25);
            };
            v.addEventListener("loadedmetadata", shape);
            if (v.readyState >= 1) shape();
            window.addEventListener("resize", shape);
            I.addCleanup(() => window.removeEventListener("resize", shape));
            v.addEventListener("play", () => box.classList.remove("is-paused"));
            v.addEventListener("pause", () => box.classList.add("is-paused"));
            v.addEventListener("timeupdate", () => { if (v.duration) bar.style.transform = `scaleX(${v.currentTime / v.duration})`; });
            // Proqres zolağına basıb irəli/geri çəkmək
            sec.querySelector(".def-reel__progress").addEventListener("click", (e) => {
                const r = e.currentTarget.getBoundingClientRect();
                if (v.duration) v.currentTime = ((e.clientX - r.left) / r.width) * v.duration;
            });
            v.addEventListener("click", (e) => {
                const v = e.currentTarget;
                if ((soundBlocked || justUnlocked()) && !v.paused) { if (soundBlocked) unlockSound(); return; } // ilk toxunuş yalnız səsi açır
                v.paused ? v.play() : v.pause();
            });
            sec.querySelector("video").addEventListener("dblclick", () => like(sec, true));
            sec.querySelectorAll("[data-act]").forEach((b) => b.addEventListener("click", () => action(sec, b.dataset.act, b)));
        };
        feed.querySelectorAll("[data-reel]").forEach(watch);
        I.addCleanup(() => { io.disconnect(); feed.querySelectorAll("video").forEach((v) => v.pause()); });

        // Sonsuz lent
        const more = feed.querySelector("[data-more]");
        if (more) {
            const mo = new IntersectionObserver(async (en) => {
                if (!en[0].isIntersecting || feedState.loading || !feedState.hasMore) return;
                feedState.loading = true;
                try {
                    const last = feedState.items[feedState.items.length - 1].id;
                    const p = await C().api.get(feedState.url + (feedState.url.includes("?") ? "&" : "?") + "before=" + last);
                    feedState.items.push(...p.items);
                    feedState.hasMore = p.hasMore;
                    p.items.forEach((r) => { more.insertAdjacentHTML("beforebegin", reelItem(r)); watch(more.previousElementSibling); });
                    if (!p.hasMore) { mo.disconnect(); more.remove(); }
                } catch (e) { /* növbəti dəfə */ } finally { feedState.loading = false; }
            }, { rootMargin: "600px" });
            mo.observe(more);
            I.addCleanup(() => mo.disconnect());
        }
        if (feedState.openComments && feedState.items[0]) openComments(feed.querySelector("[data-reel]"));
    }

    const reelOf = (sec) => feedState.items.find((r) => String(r.id) === sec.dataset.reel);

    async function like(sec, onlyLike) {
        const r = reelOf(sec);
        if (!user()) { askLogin(); return; }
        const want = onlyLike ? true : !r.liked;
        if (onlyLike) { const h = sec.querySelector(".def-reel__heart"); h.classList.remove("is-pop"); void h.offsetWidth; h.classList.add("is-pop"); }
        if (r.liked === want) return;
        r.liked = want; r.likes += want ? 1 : -1; paint(sec, r);
        try { const res = await C().api.post(`/api/v1/reels/${r.id}/like?like=${want}`); r.liked = res.liked; r.likes = res.likes; paint(sec, r); }
        catch (e) { r.liked = !want; r.likes += want ? -1 : 1; paint(sec, r); I.fail(e); }
    }
    function paint(sec, r) {
        const l = sec.querySelector("[data-act=like]");
        l.classList.toggle("is-on", r.liked);
        l.innerHTML = `<i class="fa-${r.liked ? "solid" : "regular"} fa-heart"></i><span>${compact(r.likes)}</span>`;
        sec.querySelector("[data-act=comments] span").textContent = compact(r.comments);
        const s = sec.querySelector("[data-act=save]");
        s.classList.toggle("is-on", r.saved);
        s.innerHTML = `<i class="fa-${r.saved ? "solid" : "regular"} fa-bookmark"></i>`;
    }

    async function action(sec, act, btn) {
        const r = reelOf(sec);
        if (act === "mute") {
            if (soundBlocked || justUnlocked()) { muted = false; unlockSound(); }  // brauzer səssiz başlatmışdı — düymə səsi açır
            else muted = !muted;
            try { localStorage.setItem("de.reels.muted", muted ? "1" : "0"); } catch (e) { /* */ }
            applySound();
        } else if (act === "like") like(sec);
        else if (act === "save") {
            if (!user()) { askLogin(); return; }
            r.saved = !r.saved; paint(sec, r);
            try { r.saved = (await C().api.post(`/api/v1/reels/${r.id}/save?save=${r.saved}`)).saved; paint(sec, r); toast(r.saved ? t("Yadda saxlanıldı") : t("Saxlanılanlardan çıxarıldı")); }
            catch (e) { r.saved = !r.saved; paint(sec, r); I.fail(e); }
        } else if (act === "share") share(r.caption || "DoctorEngine", shareUrl(r));
        else if (act === "comments") openComments(sec);
        else if (act === "edit") openEdit(sec, r);
        else if (act === "delete") {
            if (!confirm(t("Video silinsin?"))) return;
            await run(btn, async () => {
                await C().api.del("/api/v1/reels/" + r.id);
                feedState.items = feedState.items.filter((x) => x !== r);
                sec.remove(); toast(t("Video silindi"));
                if (!feedState.items.length) render();
            });
        }
    }

    // ---------- Açıqlamanı redaktə (pəncərə) ----------
    function openEdit(sec, r) {
        document.querySelector(".def-drawer")?.remove();
        const d = document.createElement("div");
        d.className = "def-drawer def-drawer--edit";
        d.innerHTML = `<div class="def-drawer__panel">
            <div class="def-row def-drawer__head"><b class="def-grow"><i class="fa-solid fa-pen"></i> ${T("Videonu redaktə et")}</b><button type="button" class="def-icon-btn" data-close><i class="fa-solid fa-xmark"></i></button></div>
            <form class="def-form def-pad" data-edit>
                <label class="def-field"><span>${T("Açıqlama")}</span>
                <textarea name="caption" rows="5" maxlength="2000" placeholder="${T("Videonu təsvir edin. #heşteq əlavə edə bilərsiniz")}">${esc(r.caption || "")}</textarea></label>
                <div class="def-row def-gap def-edit__actions">
                    <button type="button" class="def-btn" data-close>${T("Ləğv et")}</button>
                    <button type="submit" class="def-btn def-btn--primary"><i class="fa-solid fa-check"></i> ${T("Yadda saxla")}</button>
                </div>
            </form>
        </div>`;
        document.body.appendChild(d);
        requestAnimationFrame(() => d.classList.add("is-open"));
        const close = () => { d.classList.remove("is-open"); setTimeout(() => d.remove(), 250); };
        d.addEventListener("click", (e) => { if (e.target === d) close(); });
        d.querySelectorAll("[data-close]").forEach((b) => b.addEventListener("click", close));
        I.addCleanup(() => d.remove());
        const form = d.querySelector("[data-edit]"), ta = form.caption;
        setTimeout(() => { ta.focus(); ta.setSelectionRange(ta.value.length, ta.value.length); }, 260);
        form.addEventListener("submit", async (e) => {
            e.preventDefault();
            await run(form.querySelector("[type=submit]"), async () => {
                Object.assign(r, await C().api.put("/api/v1/reels/" + r.id, { caption: ta.value.trim() }));
                // Yalnız bu videonun mətnini yenilə — lent yerindən tərpənməsin, video dayanmasın
                const info = sec.querySelector(".def-reel__info"), old = info.querySelector(".def-reel__caption");
                if (r.caption) {
                    if (old) old.innerHTML = caption(r.caption);
                    else info.querySelector(".def-reel__author").insertAdjacentHTML("afterend", `<p class="def-reel__caption">${caption(r.caption)}</p>`);
                } else old?.remove();
                close(); toast(t("Yadda saxlanıldı"));
            });
        });
    }

    // ---------- Rəylər paneli ----------
    async function openComments(sec) {
        const r = reelOf(sec);
        document.querySelector(".def-drawer")?.remove();
        const d = document.createElement("div");
        d.className = "def-drawer";
        d.innerHTML = `<div class="def-drawer__panel">
            <div class="def-row def-drawer__head"><b class="def-grow">${T("Rəylər")} <span data-total></span></b><button type="button" class="def-icon-btn" data-close><i class="fa-solid fa-xmark"></i></button></div>
            <div class="def-drawer__list" data-list><div class="def-loading"><span></span></div></div>
            ${user() ? `<div class="def-stickers">${STICKERS.map((s) => `<button type="button" data-sticker="${s[0]}">${s[1]}</button>`).join("")}</div>
            <div class="def-replying" data-replying hidden></div>
            <form class="def-row def-gap def-drawer__form" data-form><input name="text" maxlength="1000" placeholder="${T("Rəy yazın…")}" autocomplete="off"><button class="def-btn def-btn--primary def-btn--small" type="submit">${T("Paylaş")}</button></form>`
            : `<div class="def-center def-pad"><button type="button" class="def-btn def-btn--primary" data-login>${T("Rəy yazmaq üçün daxil olun")}</button></div>`}
        </div>`;
        document.body.appendChild(d);
        requestAnimationFrame(() => d.classList.add("is-open"));
        const close = () => { d.classList.remove("is-open"); setTimeout(() => d.remove(), 250); };
        d.addEventListener("click", (e) => { if (e.target === d) close(); });
        d.querySelector("[data-close]").addEventListener("click", close);
        I.addCleanup(() => d.remove());
        d.querySelector("[data-login]")?.addEventListener("click", askLogin);

        let replyTo = null;
        const list = d.querySelector("[data-list]");
        const comment = (c, isReply) => `<div class="def-comment ${isReply ? "is-reply" : ""}" data-cid="${c.id}">
            <span class="def-avatar def-avatar--sm">${c.avatarUrl ? `<img src="${esc(abs(c.avatarUrl))}" alt="">` : esc((c.fullName || "?")[0])}</span>
            <div class="def-grow">
                <div><b>${esc(c.fullName)}</b> <small class="def-muted">${ago(c.createdAt)}${c.edited ? " · " + T("redaktə edilib") : ""}</small></div>
                ${c.sticker ? `<div class="def-comment__sticker">${sticker(c.sticker)}</div>` : `<p>${c.replyToName ? `<span class="def-tag">@${esc(c.replyToName)}</span> ` : ""}${esc(c.text)}</p>`}
                <div class="def-comment__tools">
                    <button type="button" data-reply="${c.id}" data-name="${esc(c.fullName)}">${T("Cavab ver")}</button>
                    ${c.canEdit ? `<button type="button" data-edit="${c.id}">${T("Redaktə")}</button>` : ""}
                    ${c.canDelete ? `<button type="button" data-cdel="${c.id}">${T("Sil")}</button>` : ""}
                </div>
            </div>
            <button type="button" class="def-comment__like ${c.liked ? "is-on" : ""}" data-clike="${c.id}"><i class="fa-${c.liked ? "solid" : "regular"} fa-heart"></i><span>${c.likes || ""}</span></button>
        </div>${(c.replies || []).map((x) => comment(x, true)).join("")}`;

        let all = [];
        async function load() {
            const p = await C().api.get(`/api/v1/reels/${r.id}/comments?take=100`);
            all = p.items;
            r.comments = p.total; paint(sec, r);
            d.querySelector("[data-total]").textContent = p.total ? "(" + p.total + ")" : "";
            list.innerHTML = all.length ? all.map((c) => comment(c)).join("") : `<p class="def-muted def-center">${T("Hələ rəy yoxdur. İlk siz yazın!")}</p>`;
            bind();
        }
        const find = (id) => { for (const c of all) { if (c.id == id) return c; const x = (c.replies || []).find((y) => y.id == id); if (x) return x; } return null; };
        function bind() {
            list.querySelectorAll("[data-reply]").forEach((b) => b.addEventListener("click", () => {
                if (!user()) { askLogin(); return; }
                replyTo = +b.dataset.reply;
                const rp = d.querySelector("[data-replying]");
                rp.hidden = false;
                rp.innerHTML = `${T("{0} adlı istifadəçiyə cavab", esc(b.dataset.name))} <button type="button"><i class="fa-solid fa-xmark"></i></button>`;
                rp.querySelector("button").onclick = () => { replyTo = null; rp.hidden = true; };
                d.querySelector("[data-form] input").focus();
            }));
            list.querySelectorAll("[data-clike]").forEach((b) => b.addEventListener("click", async () => {
                if (!user()) { askLogin(); return; }
                const c = find(b.dataset.clike), want = !c.liked;
                try { const res = await C().api.post(`/api/v1/reels/comments/${c.id}/like?like=${want}`); c.liked = res.liked; c.likes = res.likes;
                    b.classList.toggle("is-on", c.liked); b.innerHTML = `<i class="fa-${c.liked ? "solid" : "regular"} fa-heart"></i><span>${c.likes || ""}</span>`; } catch (e) { I.fail(e); }
            }));
            list.querySelectorAll("[data-edit]").forEach((b) => b.addEventListener("click", async () => {
                const c = find(b.dataset.edit), text = prompt(t("Rəyi redaktə et"), c.text);
                if (text == null || !text.trim()) return;
                await run(b, async () => { await C().api.put("/api/v1/reels/comments/" + c.id, { text }); await load(); });
            }));
            list.querySelectorAll("[data-cdel]").forEach((b) => b.addEventListener("click", async () => {
                if (!confirm(t("Rəy silinsin?"))) return;
                await run(b, async () => { await C().api.del("/api/v1/reels/comments/" + b.dataset.cdel); await load(); });
            }));
        }
        async function send(text, stickerCode) {
            await C().api.post(`/api/v1/reels/${r.id}/comments`, { text: text || null, parentId: replyTo, sticker: stickerCode || null });
            replyTo = null;
            const rp = d.querySelector("[data-replying]"); if (rp) rp.hidden = true;
            await load();
        }
        const form = d.querySelector("[data-form]");
        if (form) {
            form.addEventListener("submit", async (e) => {
                e.preventDefault();
                const text = form.elements.text.value.trim();
                if (!text) return;
                await run(form.querySelector("[type=submit]"), async () => { await send(text); form.reset(); });
            });
            d.querySelectorAll("[data-sticker]").forEach((b) => b.addEventListener("click", () => run(b, () => send(null, b.dataset.sticker))));
        }
        try { await load(); } catch (e) { list.innerHTML = `<p class="def-bad">${esc(e.message)}</p>`; }
    }

    route(/^reels$/, feedPage({}));
    route(/^tag\/([^/]+)$/, feedPage({ tag: true }));
    route(/^saved$/, feedPage({ saved: true }));
    route(/^reel\/(\d+)(?:\/(comments))?$/, feedPage({ single: true }));

    // ---------- Admin: yeni video ----------
    const reelNew = async () => {
        if (!isAdmin()) return nav() + empty("fa-solid fa-lock", T("Bu bölmə yalnız ustalar üçündür."));
        return nav() + header(t("Yeni video"), t("Video paylaş (maks. 500 MB)"), "fa-solid fa-clapperboard") +
            `<form class="def-card def-pad def-form" data-reel-form>
                <label class="def-field"><span>${T("Video faylı (mp4, mov, webm)")}</span><input type="file" name="file" accept="video/mp4,video/quicktime,video/webm" required></label>
                <video class="def-preview" playsinline controls hidden></video>
                <label class="def-field"><span>${T("Açıqlama")}</span><textarea name="caption" rows="3" maxlength="2200" placeholder="${T("Məs. Mühərrik təmiri #mühərrik #yağ")}"></textarea></label>
                <div class="def-progress" hidden><span></span></div>
                <div class="def-actions"><button class="def-btn def-btn--primary" type="submit">${T("Paylaş")}</button></div>
            </form>`;
    };
    reelNew.after = (el) => {
        const form = el.querySelector("[data-reel-form]");
        if (!form) return;
        const preview = form.querySelector(".def-preview");
        form.elements.file.addEventListener("change", () => {
            const f = form.elements.file.files[0];
            if (f) { preview.src = URL.createObjectURL(f); preview.hidden = false; }
        });
        form.addEventListener("submit", async (e) => {
            e.preventDefault();
            const fd = new FormData();
            fd.append("file", form.elements.file.files[0]);
            fd.append("caption", form.elements.caption.value);
            const bar = form.querySelector(".def-progress");
            bar.hidden = false;
            await run(form.querySelector("[type=submit]"), async () => {
                const r = await (C().api.upload
                    ? C().api.upload("/api/v1/reels", fd, (p) => { bar.firstElementChild.style.width = Math.round(p * 100) + "%"; })
                    : C().api.form("/api/v1/reels", fd));
                toast(t("Video paylaşıldı"));
                go("#reel/" + r.id);
            });
            bar.hidden = true;
        });
    };
    route(/^admin\/reel-new$/, reelNew);
})();
