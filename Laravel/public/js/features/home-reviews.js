/* Ana səhifə: təsdiqlənmiş müştəri rəyləri (tətbiqdən və saytın kabinetindən yazılır, admin təsdiqləyir). */
(function () {
    const box = document.querySelector("[data-de-reviews]");
    if (!box) return;
    const T = (s) => (window.deT ? deT(s) : s);
    const esc = (s) => String(s == null ? "" : s).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", "\"": "&quot;", "'": "&#39;" }[c]));
    const stars = (n) => "★".repeat(n) + "☆".repeat(5 - n);
    fetch("/api/v1/reviews?take=6", { headers: { Accept: "application/json" } })
        .then((r) => (r.ok ? r.json() : null))
        .then((page) => {
            if (!page || !page.count) return;
            box.innerHTML = `
            <section class="de-reviews">
                <div class="container">
                    <div class="de-reviews__head">
                        <div><span class="sv-eyebrow">${esc(T("Rəylər"))}</span><h2>${esc(T("Müştərilərimiz nə deyir"))}</h2></div>
                        <a class="de-reviews__score" href="/My#reviews"><b>${page.average.toFixed(1)}</b><span class="de-reviews__stars">${stars(Math.round(page.average))}</span><small>${page.count} ${esc(T("rəy"))}</small></a>
                    </div>
                    <div class="de-reviews__grid">${page.items.map((r) => `
                        <article class="de-reviews__card">
                            <div class="de-reviews__top">
                                <span class="de-reviews__avatar">${r.avatarUrl ? `<img src="${esc(r.avatarUrl)}" alt="">` : esc((r.name || "?")[0])}</span>
                                <div><b>${esc(r.name)}</b><small>${esc(r.serviceName || "")}</small></div>
                                <span class="de-reviews__stars">${stars(r.rating)}</span>
                            </div>
                            ${r.text ? `<p>${esc(r.text)}</p>` : ""}
                            ${r.adminReply ? `<div class="de-reviews__reply"><b>DoctorEngine:</b> ${esc(r.adminReply)}</div>` : ""}
                        </article>`).join("")}</div>
                </div>
            </section>`;
        })
        .catch(() => { });
})();
