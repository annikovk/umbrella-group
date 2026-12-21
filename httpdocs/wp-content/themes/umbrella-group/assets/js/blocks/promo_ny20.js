// Новогоднее окно «Скидка 20% до конца 2026 года» — template-parts/shortcodes/promo_ny20.php.
//
// Окно [data-ny20-popup] (<dialog>) открывается через data-delay мс после load, если:
//  - акции не кончились (data-until — страховка для страницы из кэша WP Rocket);
//  - это вход на сайт: пришли извне (поиск, реклама, адрес набран руками) или
//    обновили страницу. При переходе по ссылке с другой страницы сайта окно
//    не повторяется. Наташа 21.12.2026: «с каждым заходом пусть появляется»
//    (раньше было раз в сутки, потом раз за сессию вкладки — ей не показывалось
//    при обновлении);
//  - не открыт другой лайтбокс (magnificPopup Flatsome, fancybox, другой <dialog>)
//    и посетитель не печатает в поле формы.
// Закрывается крестиком, кликом по подложке, Esc.
//
// Для снимков: document.querySelector('[data-ny20-popup]').ugOpen() — открыть сразу.
(function () {
    'use strict';

    function expired(el) {
        var until = Date.parse(el.getAttribute('data-until') || '');
        return !isNaN(until) && Date.now() > until;
    }

    // Переход по ссылке внутри сайта (не обновление) — окно уже видели на входе.
    function internalNavigation() {
        var nav = performance.getEntriesByType && performance.getEntriesByType('navigation')[0];
        if (nav && nav.type === 'reload') {
            return false;
        }
        try {
            return !!document.referrer && new URL(document.referrer).host === location.host;
        } catch (e) {
            return false;
        }
    }

    function otherOverlayOpen(self) {
        var mfp = window.jQuery && window.jQuery.magnificPopup;
        if (mfp && mfp.instance && mfp.instance.isOpen) {
            return true;
        }
        if (document.querySelector('.mfp-wrap, .fancybox__container, .fancybox-container')) {
            return true;
        }
        var dialogs = document.querySelectorAll('dialog[open]');
        for (var i = 0; i < dialogs.length; i++) {
            if (dialogs[i] !== self) {
                return true;
            }
        }
        var a = document.activeElement;
        return !!(a && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName));
    }

    function initPopup(dlg) {
        if (typeof dlg.showModal !== 'function' || expired(dlg)) {
            return;
        }
        var lastFocus = null;

        function open() {
            if (dlg.open) {
                return;
            }
            lastFocus = document.activeElement;
            dlg.showModal();
            document.documentElement.classList.add('ug-ny20-lock');
            dlg.focus();
        }

        function close() {
            if (dlg.open) {
                dlg.close();
            }
        }

        dlg.addEventListener('close', function () {
            document.documentElement.classList.remove('ug-ny20-lock');
            if (lastFocus && typeof lastFocus.focus === 'function' && document.contains(lastFocus)) {
                lastFocus.focus({preventScroll: true});
            }
        });

        dlg.addEventListener('click', function (e) {
            if (e.target === dlg) {
                close();
            }
        });
        [].forEach.call(dlg.querySelectorAll('[data-ny20-close]'), function (b) {
            b.addEventListener('click', close);
        });
        [].forEach.call(dlg.querySelectorAll('[data-ny20-link]'), function (a) {
            a.addEventListener('click', close);
        });

        dlg.ugOpen = open;

        if (internalNavigation()) {
            return;
        }
        var delay = Number(dlg.getAttribute('data-delay')) || 6000;
        var start = function () {
            setTimeout(function () {
                if (!internalNavigation() && !expired(dlg) && !otherOverlayOpen(dlg)) {
                    open();
                }
            }, delay);
        };
        if (document.readyState === 'complete') {
            start();
        } else {
            window.addEventListener('load', start, {once: true});
        }
    }

    function init() {
        var dlg = document.querySelector('[data-ny20-popup]');
        if (dlg) {
            initPopup(dlg);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
