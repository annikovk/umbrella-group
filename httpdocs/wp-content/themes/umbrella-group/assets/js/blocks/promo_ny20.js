// Новогоднее окно «Скидка 20% до конца 2026 года» — template-parts/shortcodes/promo_ny20.php.
//
// Окно [data-ny20-popup] (<dialog>) открывается через data-delay мс после load, если:
//  - акции не кончились (data-until — страховка для страницы из кэша WP Rocket);
//  - посетитель не закрывал окно и не переходил из него последние сутки (localStorage);
//  - не открыт другой лайтбокс (magnificPopup Flatsome, fancybox, другой <dialog>)
//    и посетитель не печатает в поле формы.
// Закрывается крестиком, кликом по подложке, Esc.
//
// Для снимков: document.querySelector('[data-ny20-popup]').ugOpen() — открыть сразу.
(function () {
    'use strict';

    var KEY = 'ug-ny20-popup-closed';
    var DAY = 24 * 60 * 60 * 1000;

    function expired(el) {
        var until = Date.parse(el.getAttribute('data-until') || '');
        return !isNaN(until) && Date.now() > until;
    }

    function recentlyClosed() {
        try {
            var t = Number(localStorage.getItem(KEY));
            return t > 0 && Date.now() - t < DAY;
        } catch (e) {
            return false;
        }
    }

    function remember() {
        try {
            localStorage.setItem(KEY, String(Date.now()));
        } catch (e) { /* приватный режим — покажем ещё раз, не страшно */ }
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
            remember();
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
            a.addEventListener('click', remember);
        });

        dlg.ugOpen = open;

        if (recentlyClosed()) {
            return;
        }
        var delay = Number(dlg.getAttribute('data-delay')) || 6000;
        var start = function () {
            setTimeout(function () {
                if (!recentlyClosed() && !expired(dlg) && !otherOverlayOpen(dlg)) {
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
