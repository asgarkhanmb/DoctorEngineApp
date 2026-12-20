/* Paylaşılan video: /reel/?id=5 — tətbiq quruludursa linki birbaşa tətbiq açır (deep link);
   yoxsa video burada oynayır və "Tətbiqdə aç" düyməsi göstərilir. */
DE.page({
    title: "Video",
    nav: "Service",
    async render() {
        const id = parseInt(DE.qs("id") || "0", 10);
        if (!id) throw new DE.ApiError(404, "Not found");
        const r = await DE.api.get("/api/v1/reels/" + id);
        const esc = DE.esc, t = (s) => esc(DE.t(s));
        const tags = (r.tags || []).map((x) => `<span class="de-reel__tag">#${esc(x)}</span>`).join("");
        const caption = esc(r.caption || "").replace(/#([\p{L}\p{N}_]+)/gu, '<span class="de-reel__tag">#$1</span>');
        document.title = (r.caption ? r.caption.slice(0, 60) + " — " : "") + DE.site.name;

        document.getElementById("de-main").innerHTML = `
            ${DE.ui.pageHeader("Video", "DoctorEngine ustalarının işindən")}
            <section class="de-reel">
                <div class="container">
                    <div class="de-reel__wrap">
                        <div class="de-reel__player">
                            <video src="${esc(DE.upload(r.videoUrl))}" controls playsinline autoplay muted loop preload="metadata"></video>
                        </div>
                        <div class="de-reel__side">
                            <div class="de-reel__author">
                                <span class="de-reel__avatar">${r.authorAvatarUrl ? `<img src="${esc(DE.upload(r.authorAvatarUrl))}" alt="">` : esc((r.author || "D")[0])}</span>
                                <b>${esc(r.author)}</b>
                            </div>
                            ${caption ? `<p class="de-reel__caption">${caption}</p>` : (tags ? `<p>${tags}</p>` : "")}
                            <div class="de-reel__stats">
                                <span><i class="fa-solid fa-heart"></i> ${r.likes}</span>
                                <span><i class="fa-regular fa-comment"></i> ${r.comments}</span>
                                <span><i class="fa-regular fa-eye"></i> ${r.views}</span>
                            </div>
                            <a class="bk-btn bk-btn--primary" href="doctorengine://reel/${r.id}"><i class="fa-solid fa-mobile-screen"></i> ${t("Tətbiqdə aç")}</a>
                            <p class="de-reel__hint">${t("Bəyənmək, rəy yazmaq və yadda saxlamaq üçün DoctorEngine tətbiqini açın.")}</p>
                        </div>
                    </div>
                </div>
            </section>`;
        // Baxış sayı
        DE.api.post("/api/v1/reels/" + r.id + "/view").catch(() => { });
    }
});
