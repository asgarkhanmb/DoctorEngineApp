(function ($) {
    "use strict";

    // Spinner
    var spinner = function () {
        setTimeout(function () {
            if ($('#spinner').length > 0) {
                $('#spinner').removeClass('show');
            }
        }, 1);
    };
    spinner();
    
    
    // Initiate the wowjs
    new WOW().init();


    // Dropdown on mouse hover
    // Dil seçimi (.de-lang) hover ilə açılmır — klik ilə: siçan düymədən menyuya enəndə
    // aradakı boşluqda mouseleave işləyib menyunu bağlayırdı
    // Profil menyusu (.de-user) da hover ilə açılmır: planşetdə toxunuş əvvəl mouseenter (açır), sonra
    // Bootstrap kliki (bağlayır) verirdi — menyu açılıb-bağlanıb oynayırdı. Hover yalnız siçanlı cihazlarda.
    // Diqqət: profil menyusunun özü ".dropdown.de-user"-dir (".de-user .dropdown" onu tutmurdu) — hover ilə açılıb,
    // ad ilə menyu arasındakı 12px boşluqda bağlanırdı, klik də onu dərhal bağlayırdı
    const $dropdown = $(".dropdown").not(".de-lang, .de-user, .de-user .dropdown");
    const $dropdownToggle = $(".dropdown-toggle");
    const $dropdownMenu = $(".dropdown-menu");
    const showClass = "show";

    $(window).on("load resize", function() {
        $dropdown.off("mouseenter mouseleave");   // hər resize-da handler-lər üst-üstə yığılmasın
        if (this.matchMedia("(min-width: 992px) and (hover: hover) and (pointer: fine)").matches) {
            $dropdown.hover(
            function() {
                const $this = $(this);
                $this.addClass(showClass);
                $this.find($dropdownToggle).attr("aria-expanded", "true");
                $this.find($dropdownMenu).addClass(showClass);
            },
            function() {
                const $this = $(this);
                $this.removeClass(showClass);
                $this.find($dropdownToggle).attr("aria-expanded", "false");
                $this.find($dropdownMenu).removeClass(showClass);
            }
            );
        } else {
            $dropdown.off("mouseenter mouseleave");
        }
    });
    
    
    // Köhnə şablonun sticky navbar / back-to-top / counter-up / datetimepicker / owl-carousel kodu
    // götürüldü: saytda o elementlər yoxdur, kitabxanaları da artıq yüklənmir.

})(jQuery);

