(function () {
    'use strict';

    function moveCarousel(button) {
        var carousel = button.closest('[data-hyw-carousel]');
        var track = carousel ? carousel.querySelector('[data-hyw-track]') : null;
        if (!track) {
            return;
        }

        var direction = button.getAttribute('data-hyw-scroll') === 'next' ? 1 : -1;
        var rtl = window.getComputedStyle(track).direction === 'rtl';
        var distance = Math.max(220, Math.round(track.clientWidth * 0.82));
        var amount = direction * distance * (rtl ? -1 : 1);
        var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (typeof track.scrollBy === 'function') {
            track.scrollBy({ left: amount, behavior: reduceMotion ? 'auto' : 'smooth' });
        } else {
            track.scrollLeft += amount;
        }
    }

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-hyw-scroll]');
        if (button) {
            moveCarousel(button);
        }
    });
}());
