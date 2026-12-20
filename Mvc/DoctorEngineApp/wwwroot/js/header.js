/* =====================================================
   Header (baypos.az üslubu): üzən pill + oxunma xətti, menyuda sürüşən işıq, mobil panel.
   Markup: Views/Shared/Components/Header/Default.cshtml · CSS: wwwroot/css/header.css
   ===================================================== */
(function () {
    "use strict";

    const header = document.getElementById("siteHeader");
    if (!header) return;

    // ---------- Sürüşdürmə: pill vəziyyəti + oxunma xətti (--p) ----------
    let ticking = false;
    const onScroll = () => {
        ticking = false;
        const y = window.scrollY;
        const max = document.documentElement.scrollHeight - window.innerHeight;
        header.classList.toggle("is-scrolled", y > 24);
        header.style.setProperty("--p", max > 0 ? Math.min(1, y / max).toFixed(4) : 0);
    };
    window.addEventListener("scroll", () => { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
    window.addEventListener("resize", onScroll, { passive: true });
    onScroll();

    // ---------- Menyuda siçanın altındakı linkə sürüşən işıq (aktiv səhifədə dayanır) ----------
    const nav = header.querySelector(".de-nav");
    if (nav) {
        const ind = document.createElement("span");
        ind.className = "de-nav-ind";
        ind.setAttribute("aria-hidden", "true");
        nav.prepend(ind);
        const links = Array.from(nav.querySelectorAll(":scope > a, :scope > .de-nav-dd > .de-dd-btn"));
        const move = (a) => {
            if (!a || !a.offsetParent) { ind.classList.remove("on"); return; }
            const r = a.getBoundingClientRect(), n = nav.getBoundingClientRect();
            ind.style.transform = `translateX(${r.left - n.left}px)`;
            ind.style.width = r.width + "px";
            ind.classList.add("on");
        };
        const rest = () => move(links.find((a) => a.classList.contains("active") || a.parentElement.classList.contains("active")));
        links.forEach((a) => {
            a.addEventListener("mouseenter", () => move(a));
            a.addEventListener("focus", () => move(a));
        });
        nav.addEventListener("mouseleave", rest);
        nav.addEventListener("focusout", (e) => { if (!nav.contains(e.relatedTarget)) rest(); });
        window.addEventListener("resize", rest, { passive: true });
        // Pill-ə keçəndə menyu yerini dəyişir — işıq da arxasınca getsin
        header.addEventListener("transitionend", (e) => { if (e.target.classList.contains("de-hd__wrap")) rest(); });
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(rest);
        requestAnimationFrame(rest);
    }

    // ---------- Mobil menyu ----------
    const mnav = document.getElementById("deMobileNav");
    const opener = header.querySelector("[data-open-nav]");
    if (mnav && opener) {
        const setNav = (open) => {
            mnav.classList.toggle("open", open);
            mnav.setAttribute("aria-hidden", String(!open));
            opener.setAttribute("aria-expanded", String(open));
            document.body.style.overflow = open ? "hidden" : "";
            if (open) {
                const close = mnav.querySelector("[data-close-nav]");
                setTimeout(() => close && close.focus({ preventScroll: true }), 50);
            } else if (mnav.contains(document.activeElement)) {
                opener.focus({ preventScroll: true });
            }
        };
        opener.addEventListener("click", () => setNav(true));
        mnav.addEventListener("click", (e) => {
            if (e.target === mnav || e.target.closest("[data-close-nav]") || e.target.closest(".de-mnav__links a, .de-mnav__actions a")) setNav(false);
        });
        document.addEventListener("keydown", (e) => { if (e.key === "Escape" && mnav.classList.contains("open")) setNav(false); });
        // Geniş ekrana keçəndə panel açıq qalmasın
        window.matchMedia("(min-width: 1200px)").addEventListener("change", (mq) => { if (mq.matches) setNav(false); });
    }
})();
