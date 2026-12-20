/* Rəqəmsal zəmanət kartı (QR / link): /warranty/?c=KOD — detallar, müddətlər, PDF, "Tətbiqdə aç". */
DE.page({
    title: "Zəmanət kartı",
    nav: "Service",
    async render() {
        const code = (DE.qs("c") || "").toUpperCase().replace(/[^A-Z0-9]/g, "");
        if (code.length !== 10) throw new DE.ApiError(404, "Not found");
        const w = await DE.api.get("/api/v1/warranty-cards/" + code);
        const esc = DE.esc, t = (s) => esc(DE.t(s));
        const day = (s) => s ? s.split("-").reverse().join(".") : "";
        const state = w.state === "expired" ? ["is-rejected", t("Bitib")]
            : w.state === "soon" ? ["is-pending", w.daysLeft + " " + t("gün qalıb")]
                : ["is-confirmed", t("Aktiv")];
        const items = (w.items || []).map((i) => `
            <tr><td>${esc(i.partName)}</td><td>${i.months} ${t("ay")}</td>
                <td class="${i.expired ? "de-war__expired" : ""}">${i.expired ? t("Bitib") : day(i.expiresAt)}</td></tr>`).join("");

        document.getElementById("de-main").innerHTML = `
            ${DE.ui.pageHeader("Zəmanət kartı", "Rəqəmsal zəmanət sənədi")}
            <section class="de-war">
                <div class="container">
                    <div class="de-war__card">
                        <div class="de-war__top">
                            <span><i class="fa-solid fa-shield-halved"></i> ${t("Zəmanət kartı")}</span>
                            <span class="bk-pill ${state[0]}">${state[1]}</span>
                        </div>
                        <h2>${esc(w.vehicleModel)} · ${w.vehicleYear}</h2>
                        <div class="de-war__code">${esc(w.code.slice(0, 5))} ${esc(w.code.slice(5))}</div>
                        <div class="de-war__meta"><span>${esc(w.customerFullName)}</span><span>${t("Bitir")}: ${day(w.expiresAt)}</span></div>
                    </div>
                    <div class="de-war__body">
                        <table class="de-war__table"><thead><tr><th>${t("Detal")}</th><th>${t("Zəmanət")}</th><th>${t("Bitir")}</th></tr></thead><tbody>${items}</tbody></table>
                        ${w.vin ? `<p><b>VIN:</b> ${esc(w.vin)}</p>` : ""}
                        <h3>${t("Zəmanət şərtləri")}</h3>
                        <p class="de-war__terms">${esc(w.terms)}</p>
                        <div class="bk-status__actions">
                            <button type="button" class="bk-btn bk-btn--ghost" data-war-pdf><i class="fa-regular fa-file-pdf"></i> ${t("PDF yüklə")}</button>
                            <a class="bk-btn bk-btn--primary" href="doctorengine://warranty/${esc(w.code)}"><i class="fa-solid fa-mobile-screen"></i> ${t("Tətbiqdə aç")}</a>
                        </div>
                        <p class="de-reel__hint">${t("Tətbiqdə kartı hesabınıza əlavə edin — müddəti bitməyə yaxın xatırlatma alacaqsınız.")}</p>
                    </div>
                </div>
            </section>`;

        document.querySelector("[data-war-pdf]").addEventListener("click", async () => {
            try {
                const f = await DE.api.file(DE.apiUrl + "/api/v1/warranty-cards/" + code + "/pdf");
                const a = document.createElement("a");
                a.href = URL.createObjectURL(f.blob);
                a.download = f.name || ("zemanet_" + code + ".pdf");
                a.click();
                setTimeout(() => URL.revokeObjectURL(a.href), 4000);
            } catch (e) { DE.toast(e.message || DE.t("Xəta baş verdi."), "error"); }
        });
    }
});
