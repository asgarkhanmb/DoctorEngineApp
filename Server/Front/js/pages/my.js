/* Kabinet: /My#garage, #repairs, #warranties, #notifications, #reels, #reviews, #scan ...
   Məzmunu js/features/de-features.js qurur (eyni fayl MVC saytında da işləyir). */
DE.page({
    title: "Kabinet",
    nav: "",
    async render(home) {
        const main = document.getElementById("de-main");
        main.innerHTML = `<section class="def-page"><div class="container" data-def-root></div></section>`;
        DEF.init({
            api: {
                get: DE.api.get, post: DE.api.post, put: DE.api.put, del: DE.api.del, form: DE.api.form,
                file: (path) => DE.api.file(path),
                // Böyük video yükləmə — irəliləyiş ilə (XHR; api.js tokeni və API ünvanını özü əlavə edir)
                upload: (path, formData, progress) => new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest();
                    xhr.open("POST", path);
                    xhr.upload.onprogress = (e) => { if (e.lengthComputable && progress) progress(e.loaded / e.total); };
                    xhr.onload = () => {
                        let body = null;
                        try { body = JSON.parse(xhr.responseText); } catch (e) { /* */ }
                        if (xhr.status >= 200 && xhr.status < 300) resolve(body);
                        else reject(new Error((body && (body.error || body.message)) || DE.t("Xəta baş verdi. Yenidən cəhd edin.")));
                    };
                    xhr.onerror = () => reject(new Error(DE.t("Serverə qoşulmaq mümkün olmadı.")));
                    xhr.send(formData);
                })
            },
            abs: DE.upload,
            t: DE.t,
            user: () => DE.auth.user(),
            isAdmin: () => DE.auth.isAdmin(),
            loginUrl: "/Account/Login?returnUrl=",
            bookUrl: "/Reservation",
            siteUrl: location.origin,
            home: async () => home,
            translate: (el) => DE.i18n.translate(el)
        }).start(main.querySelector("[data-def-root]"));
    }
});
