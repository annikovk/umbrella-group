// Акция «−20% на ликвидацию компании» — template-parts/shortcodes/akciya_likv.php.
//
// [data-likv-timer data-until="…+07:00"] — обратный отсчёт до конца акции
// (31.12.2026 23:59:59 по Новосибирску): дни, часы, минуты, секунды.
// Срок вышел — таймер прячется, плашка [data-likv20-block] на страницах услуг
// тоже (страховка для страницы, застрявшей в кэше WP Rocket).
(function () {
    'use strict';

    function pad(n) {
        return (n < 10 ? '0' : '') + n;
    }

    function init() {
        var timers = Array.prototype.slice.call(document.querySelectorAll('[data-likv-timer]'));
        var blocks = Array.prototype.slice.call(document.querySelectorAll('[data-likv20-block]'));
        if (!timers.length && !blocks.length) {
            return;
        }

        function until(el) {
            return Date.parse(el.getAttribute('data-until') || '');
        }

        function tick() {
            var now = Date.now();
            var alive = false;

            blocks.forEach(function (el) {
                var end = until(el);
                if (!isNaN(end) && now > end) {
                    el.hidden = true;
                }
            });

            timers.forEach(function (el) {
                var end = until(el);
                if (isNaN(end)) {
                    return;
                }
                var left = Math.floor((end - now) / 1000);
                if (left <= 0) {
                    el.hidden = true;
                    return;
                }
                alive = true;
                var parts = {
                    d: Math.floor(left / 86400),
                    h: Math.floor(left % 86400 / 3600),
                    m: Math.floor(left % 3600 / 60),
                    s: left % 60
                };
                Object.keys(parts).forEach(function (k) {
                    var cell = el.querySelector('[data-likv-timer-' + k + ']');
                    if (cell) {
                        cell.textContent = k === 'd' ? String(parts[k]) : pad(parts[k]);
                    }
                });
                el.classList.add('is-ready');
            });

            if (alive) {
                setTimeout(tick, 1000 - (Date.now() % 1000));
            }
        }

        tick();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
