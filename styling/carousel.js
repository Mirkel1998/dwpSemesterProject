(function () {
    "use strict";

    document.querySelectorAll("[data-carousel]").forEach(function (carousel) {
        var track = carousel.querySelector("[data-carousel-track]");
        var prev = carousel.querySelector("[data-carousel-prev]");
        var next = carousel.querySelector("[data-carousel-next]");

        function update() {
            var overflows = track.scrollWidth > track.clientWidth + 1;
            prev.hidden = next.hidden = !overflows;
            prev.disabled = track.scrollLeft <= 0;
            next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 1;
        }

        function scrollByPage(direction) {
            track.scrollBy({ left: direction * track.clientWidth * 0.8 });
        }

        prev.addEventListener("click", function () { scrollByPage(-1); });
        next.addEventListener("click", function () { scrollByPage(1); });
        track.addEventListener("scroll", update, { passive: true });
        window.addEventListener("resize", update);
        update();
    });
})();
