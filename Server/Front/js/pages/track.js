/* Təmirin canlı izlənməsi (QR / link): /track/?c={32 hex}
   Qəbul → Diaqnostika → Təmirdə → Hazırdır, ustanın qeydləri və şəkilləri. Usta mərhələni dəyişən kimi yenilənir (SignalR). */
DE.page({
    title: "Təmirin gedişi",
    nav: "Reservation",
    async render() {
        const code = (DE.qs("c") || DE.qs("id") || "").toLowerCase();
        if (!/^[0-9a-f]{32}$/.test(code)) throw new DE.ApiError(404, "Not found");
        const main = document.getElementById("de-main");
        const esc = DE.esc, t = (s) => esc(DE.t(s));
        const stages = [["Received", "Qəbul", "fa-solid fa-check"], ["Diagnostics", "Diaqnostika", "fa-solid fa-magnifying-glass"],
                        ["InRepair", "Təmirdə", "fa-solid fa-screwdriver-wrench"], ["Ready", "Hazırdır", "fa-solid fa-star"]];

        async function draw() {
            const r = await DE.api.get("/api/v1/reservations/track/" + code);
            const cur = stages.findIndex((s) => s[0] === r.stage);
            const label = (s) => (stages.find((x) => x[0] === s) || [, s])[1];
            const badge = r.stage ? t(label(r.stage))
                : r.status === "Confirmed" ? t("Təsdiqləndi") : r.status === "Rejected" ? t("Rədd edildi") : t("Gözləyir");
            const steps = stages.map((s, i) => `
                <li class="de-track__step ${i <= cur ? "is-done" : ""} ${i === cur ? "is-current" : ""}">
                    <span class="de-track__dot"><i class="${s[2]}"></i></span>
                    <span class="de-track__label">${t(s[1])}</span>
                </li>`).join("");
            const history = (r.stages || []).slice().reverse().map((s) => `
                <div class="de-track__entry">
                    <div class="de-track__entry-head"><b>${t(label(s.stage))}</b><span>${esc(new Date(s.createdAt).toLocaleString("az-AZ", { dateStyle: "short", timeStyle: "short" }))}</span></div>
                    ${s.note ? `<p>${esc(s.note)}</p>` : ""}
                    ${(s.photos || []).length ? `<div class="de-track__photos">${s.photos.map((p) => `<a href="${esc(DE.upload(p))}" target="_blank" rel="noopener"><img src="${esc(DE.upload(p))}" alt="" loading="lazy"></a>`).join("")}</div>` : ""}
                </div>`).join("");

            main.innerHTML = `
                ${DE.ui.pageHeader("Təmirin gedişi", "Usta mərhələni dəyişən kimi burada görünür.")}
                <section class="de-track">
                    <div class="container">
                        <div class="de-track__card">
                            <div class="de-track__head">
                                <div><h2>${esc(r.service)}</h2><p>${esc(r.date)} · ${esc(r.time)}${r.vehicleName ? " · " + esc(r.vehicleName) : ""}</p></div>
                                <span class="bk-pill ${r.stage === "Ready" || r.status === "Confirmed" ? "is-confirmed" : r.status === "Rejected" ? "is-rejected" : "is-pending"}">${badge}</span>
                            </div>
                            ${r.status === "Rejected" ? `<p class="de-track__reason">${esc(r.reason || "")}</p>` : `<ol class="de-track__steps">${steps}</ol>`}
                            <div class="bk-live"><span class="bk-live__dot" aria-hidden="true"></span><span>${t("Canlı: status real vaxtda yenilənir")}</span></div>
                            <div class="bk-status__actions">
                                <a class="bk-btn bk-btn--primary" href="doctorengine://track/${code}"><i class="fa-solid fa-mobile-screen"></i> ${t("Tətbiqdə aç")}</a>
                                <a href="/Contact#chat" class="bk-btn bk-btn--ghost"><i class="fa-regular fa-comments"></i> ${t("Usta ilə çat")}</a>
                            </div>
                        </div>
                        ${history ? `<h3 class="de-track__title">${t("Ustanın qeydləri")}</h3><div class="de-track__history">${history}</div>` : ""}
                    </div>
                </section>`;
            DE.i18n.translate(main);
        }

        await draw();

        // Canlı yeniləmə: /reservationHub → Track(kod) → StageChanged / StatusChanged
        try {
            if (!window.signalR) await DE.loadScript("https://cdnjs.cloudflare.com/ajax/libs/microsoft-signalr/7.0.5/signalr.min.js");
            if (window.signalR) {
                const hub = new signalR.HubConnectionBuilder().withUrl("/reservationHub").withAutomaticReconnect().build();
                hub.on("StageChanged", () => draw().catch(() => { }));
                hub.on("StatusChanged", () => draw().catch(() => { }));
                await hub.start();
                await hub.invoke("Track", [code]);
            }
        } catch (e) { console.warn(e); }
    }
});
