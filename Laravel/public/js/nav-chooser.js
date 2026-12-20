/* =====================================================
   DoctorEngine — "Yol göstər": xəritəyə toxunanda naviqasiya proqramı seçimi
   Waze, Google Maps, Yandex, Apple Xəritələr (iPhone/Mac), Android-də "Digər proqram" (geo:), ünvanı kopyala.
   İstifadə:
     <div data-de-nav data-map-url="{embed url}" data-address="...">  ← klik ilə açılır
     window.deNav.open({ mapUrl, address })
   ===================================================== */
(function () {
    "use strict";
    if (window.deNav) return;
    const T = (s, ...a) => (window.deT ? window.deT(s, ...a) : s.replace(/\{(\d+)\}/g, (_, i) => a[i]));
    const ua = navigator.userAgent;
    const isAndroid = /Android/i.test(ua);
    const isApple = /iPhone|iPad|iPod|Macintosh/i.test(ua);

    /** Google Maps embed / share link → { lat, lng } */
    function coords(url) {
        const u = decodeURIComponent(url || "");
        let r = /!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/.exec(u);
        if (r) return { lat: r[1], lng: r[2] };
        if ((r = /!2d(-?\d+\.\d+)!3d(-?\d+\.\d+)/.exec(u))) return { lat: r[2], lng: r[1] };
        if ((r = /@(-?\d+\.\d+),(-?\d+\.\d+)/.exec(u))) return { lat: r[1], lng: r[2] };
        if ((r = /[?&](?:q|ll|query|destination)=(-?\d+\.\d+),\s*(-?\d+\.\d+)/.exec(u))) return { lat: r[1], lng: r[2] };
        return null;
    }

    function links(o) {
        const c = coords(o.mapUrl);
        const name = o.name || "DoctorEngine";
        const q = encodeURIComponent(o.address || name);
        const ll = c ? c.lat + "," + c.lng : null;
        const list = [
            { id: "waze", icon: "fa-brands fa-waze", label: "Waze", color: "#33ccff",
              href: ll ? "https://waze.com/ul?ll=" + ll + "&navigate=yes" : "https://waze.com/ul?q=" + q + "&navigate=yes" },
            { id: "google", icon: "fa-brands fa-google", label: "Google Maps", color: "#34a853",
              href: "https://www.google.com/maps/dir/?api=1&destination=" + (ll || q) + "&travelmode=driving" },
            { id: "yandex", icon: "fa-brands fa-yandex", label: "Yandex", color: "#fc3f1d",
              href: ll ? "https://yandex.com/maps/?rtext=~" + ll + "&rtt=auto" : "https://yandex.com/maps/?text=" + q }
        ];
        if (isApple) list.push({ id: "apple", icon: "fa-brands fa-apple", label: T("Apple Xəritələr"), color: "#111",
            href: "https://maps.apple.com/?daddr=" + (ll || q) + "&dirflg=d" });
        if (isAndroid) list.push({ id: "geo", icon: "fa-solid fa-diamond-turn-right", label: T("Digər proqram"), color: "#0B2154",
            href: ll ? "geo:" + ll + "?q=" + ll + "(" + encodeURIComponent(name) + ")" : "geo:0,0?q=" + q, self: true });
        return list;
    }

    let styled = false;
    function style() {
        if (styled) return;
        styled = true;
        const s = document.createElement("style");
        s.textContent = `
.dn-back{position:fixed;inset:0;z-index:2000;background:rgba(11,20,40,.55);display:flex;align-items:flex-end;justify-content:center;animation:dn-fade .2s ease-out}
.dn-sheet{width:100%;max-width:440px;background:#fff;border-radius:22px 22px 0 0;padding:18px 18px calc(18px + env(safe-area-inset-bottom));box-shadow:0 -10px 40px rgba(0,0,0,.2);animation:dn-up .25s ease-out;font-family:inherit}
@media (min-width:768px){.dn-back{align-items:center}.dn-sheet{border-radius:22px}}
.dn-head{display:flex;align-items:flex-start;gap:12px;margin-bottom:14px}
.dn-head h4{margin:0;font-size:18px;color:#0B2154}
.dn-head p{margin:3px 0 0;font-size:13px;color:#727b8e;line-height:1.4}
.dn-x{margin-left:auto;border:0;background:#f1f3f8;width:34px;height:34px;border-radius:50%;flex-shrink:0;color:#0B2154;cursor:pointer}
.dn-list{display:grid;gap:8px}
.dn-item{display:flex;align-items:center;gap:12px;padding:12px 14px;border:1px solid #e3e7ef;border-radius:14px;color:#1d2433;text-decoration:none;font-weight:600;background:#fff;cursor:pointer;font-size:15px;width:100%;text-align:left}
.dn-item:hover{border-color:rgba(216,19,36,.4);color:#1d2433;background:#fafbfd}
.dn-item i{width:34px;height:34px;display:grid;place-items:center;border-radius:10px;color:#fff;font-size:17px;flex-shrink:0}
.dn-item span{flex:1}
.dn-item small{color:#727b8e;font-weight:400}
[data-de-nav]{position:relative;cursor:pointer}
.dn-cover{position:absolute;inset:0;z-index:2;border:0;background:transparent;cursor:pointer;display:flex;align-items:flex-end;justify-content:center;padding:14px;border-radius:inherit}
.dn-cover span{display:inline-flex;align-items:center;gap:8px;padding:10px 16px;border-radius:999px;background:#D81324;color:#fff;font-weight:600;font-size:14px;box-shadow:0 8px 22px rgba(216,19,36,.35)}
@keyframes dn-fade{from{opacity:0}}@keyframes dn-up{from{transform:translateY(30px);opacity:0}}`;
        document.head.appendChild(s);
    }

    let current = null;
    function close() {
        if (!current) return;
        current.remove();
        current = null;
        document.removeEventListener("keydown", onKey);
    }
    function onKey(e) { if (e.key === "Escape") close(); }

    function open(o) {
        style();
        close();
        const back = document.createElement("div");
        back.className = "dn-back";
        back.setAttribute("role", "dialog");
        back.setAttribute("aria-modal", "true");
        const sheet = document.createElement("div");
        sheet.className = "dn-sheet";

        const head = document.createElement("div");
        head.className = "dn-head";
        const ht = document.createElement("div");
        const h = document.createElement("h4");
        h.textContent = T("Yol göstər");
        const p = document.createElement("p");
        p.textContent = o.address || T("Naviqasiya proqramını seçin");
        ht.append(h, p);
        const x = document.createElement("button");
        x.type = "button";
        x.className = "dn-x";
        x.setAttribute("aria-label", T("Bağla"));
        x.innerHTML = '<i class="fa-solid fa-xmark"></i>';
        x.addEventListener("click", close);
        head.append(ht, x);

        const list = document.createElement("div");
        list.className = "dn-list";
        for (const l of links(o)) {
            const a = document.createElement("a");
            a.className = "dn-item";
            a.href = l.href;
            if (!l.self) { a.target = "_blank"; a.rel = "noopener"; }
            a.innerHTML = '<i class="' + l.icon + '" style="background:' + l.color + '"></i><span></span><i class="fa-solid fa-chevron-right" style="background:none;color:#b7bfcf;width:auto;font-size:13px"></i>';
            a.querySelector("span").textContent = l.label;
            a.addEventListener("click", () => setTimeout(close, 300));
            list.appendChild(a);
        }
        if (o.address) {
            const c = document.createElement("button");
            c.type = "button";
            c.className = "dn-item";
            c.innerHTML = '<i class="fa-regular fa-copy" style="background:#727b8e"></i><span></span>';
            c.querySelector("span").textContent = T("Ünvanı kopyala");
            c.addEventListener("click", async () => {
                try { await navigator.clipboard.writeText(o.address); c.querySelector("span").textContent = T("Kopyalandı"); } catch (e) { /* yox */ }
                setTimeout(close, 700);
            });
            list.appendChild(c);
        }

        sheet.append(head, list);
        back.appendChild(sheet);
        back.addEventListener("click", (e) => { if (e.target === back) close(); });
        document.body.appendChild(back);
        document.addEventListener("keydown", onKey);
        current = back;
        x.focus();
    }

    /** el: xəritə konteyneri (içində iframe ola bilər) — üstünə şəffaf düymə qoyulur */
    function bind(el, o) {
        if (!el || el.__deNav) return;
        el.__deNav = true;
        style();
        const opts = o || { mapUrl: el.dataset.mapUrl, address: el.dataset.address };
        const b = document.createElement("button");
        b.type = "button";
        b.className = "dn-cover";
        b.setAttribute("aria-label", T("Yol göstər"));
        b.innerHTML = '<span><i class="fa-solid fa-location-arrow"></i></span>';
        b.querySelector("span").append(" " + T("Yol göstər"));
        b.addEventListener("click", () => open(opts));
        el.appendChild(b);
    }

    function scan(root) { (root || document).querySelectorAll("[data-de-nav]").forEach((el) => bind(el)); }
    if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", () => scan());
    else scan();

    window.deNav = { coords, links, open, bind, scan };
})();
