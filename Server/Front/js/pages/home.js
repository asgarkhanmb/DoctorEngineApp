/* Ana səhifə: slayder, xidmət lenti, üstünlüklər, haqqımızda, son 3 xidmət, rezervasiya, ustalar */

// Müştəri rəyləri (admin təsdiqləyəndən sonra görünür — tətbiqdən yazılır)
async function renderReviews() {
    const box = document.querySelector("[data-de-reviews]");
    if (!box) return;
    const page = await DE.api.cached("/api/v1/reviews?take=6", 120);
    if (!page || !page.count) return;
    const esc = DE.esc, t = (s) => esc(DE.t(s));
    const stars = (n) => "★".repeat(n) + "☆".repeat(5 - n);
    box.innerHTML = `
        <section class="de-reviews">
            <div class="container">
                <div class="de-reviews__head wow fadeInUp" data-wow-delay="0.1s">
                    <div>
                        <span class="sv-eyebrow">${t("Rəylər")}</span>
                        <h2>${t("Müştərilərimiz nə deyir")}</h2>
                    </div>
                    <div class="de-reviews__score"><b>${page.average.toFixed(1)}</b><span class="de-reviews__stars">${stars(Math.round(page.average))}</span><small>${page.count} ${t("rəy")}</small></div>
                </div>
                <div class="de-reviews__grid">
                    ${page.items.map((r) => `
                        <article class="de-reviews__card wow fadeInUp" data-wow-delay="0.15s">
                            <div class="de-reviews__top">
                                <span class="de-reviews__avatar">${r.avatarUrl ? `<img src="${esc(DE.upload(r.avatarUrl))}" alt="">` : esc((r.name || "?")[0])}</span>
                                <div><b>${esc(r.name)}</b><small>${esc(r.serviceName || "")}</small></div>
                                <span class="de-reviews__stars">${stars(r.rating)}</span>
                            </div>
                            ${r.text ? `<p>${esc(r.text)}</p>` : ""}
                            ${r.adminReply ? `<div class="de-reviews__reply"><b>DoctorEngine:</b> ${esc(r.adminReply)}</div>` : ""}
                        </article>`).join("")}
                </div>
            </div>
        </section>`;
    DE.i18n.translate(box);
}
DE.page({
    title: "Ana Səhifə",
    nav: "Home",
    scripts: ["/js/services.js", "/js/booking.js"],
    async render(home) {
        const options = await DE.api.cached("/api/v1/reservations/options", 60);
        const ui = DE.ui, t = (s) => DE.esc(DE.t(s));
        const latest = (home.categories || []).slice().sort((a, b) => b.id - a.id).slice(0, 3);
        document.getElementById("de-main").innerHTML = `
            ${ui.slider(home.slides)}
            ${ui.marquee(home.categories)}
            ${ui.informCards(home.informs)}
            ${home.about ? `<div class="sv ab ab-home">${ui.aboutHero(home.about, home.informs, home.contact, true)}</div>` : ""}
            <section class="sv sv-home">
                <div class="container">
                    <div class="sv-home__head wow fadeInUp" data-wow-delay="0.1s">
                        <div>
                            <span class="sv-eyebrow">${t("Xidmətlərimiz")}</span>
                            <h2>${t("Xidmətlərimizi araşdırın")}</h2>
                            <p>${t("Videolara baxın, işin necə görüldüyünü görün və uyğun xidməti bir kliklə rezervasiya edin.")}</p>
                        </div>
                        <a href="/Service" class="sv-btn sv-btn--ghost">${t("Bütün xidmətlər")} <i class="fa-solid fa-arrow-right"></i></a>
                    </div>
                    ${ui.serviceGrid(latest, { limit: 3 })}
                </div>
            </section>
            ${ui.bookingForm(options, home.contact, 0)}
            <div class="sv ab ab-home-team">${ui.team(home.technicians)}</div>
            <div data-de-reviews></div>`;
        renderReviews().catch((e) => console.warn(e));
    }
});
