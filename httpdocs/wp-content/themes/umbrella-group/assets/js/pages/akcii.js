/**
 * Акции /akcii/ — поиск по названию/описанию/направлению, фильтр по
 * направлению и сортировка карточек. Разметка — archive-akcii.php,
 * стили — assets/css/pages/akcii.css. Без JS видны все акции.
 */
(function () {
    'use strict';

    function init() {
        var root = document.getElementById('uga');
        if (!root) {
            return;
        }
        var list = root.querySelector('.uga-list');
        var empty = root.querySelector('.uga-empty');
        var input = root.querySelector('.uga-search__input');
        var clear = root.querySelector('.uga-search__clear');
        var form = root.querySelector('.uga-search');
        var sort = root.querySelector('.uga-sort');
        var tabs = Array.prototype.slice.call(root.querySelectorAll('.uga-nav__item'));
        var cards = Array.prototype.slice.call(root.querySelectorAll('.uga-card'));
        var branch = '';

        function norm(s) {
            return String(s || '').toLowerCase().replace(/ё/g, 'е').replace(/\s+/g, ' ').trim();
        }

        function apply() {
            var words = norm(input ? input.value : '').split(' ').filter(Boolean);
            var shown = 0;
            cards.forEach(function (card) {
                var hay = norm(card.getAttribute('data-search'));
                var ok = (!branch || card.getAttribute('data-branch') === branch)
                    && words.every(function (w) { return hay.indexOf(w) !== -1; });
                card.hidden = !ok;
                if (ok) {
                    shown++;
                }
            });
            if (empty) {
                empty.hidden = shown > 0;
            }
            if (clear) {
                clear.hidden = !(input && input.value);
            }
        }

        function order() {
            var mode = sort ? sort.value : 'end';
            var sorted = cards.slice().sort(function (a, b) {
                var da = a.getAttribute('data-date');
                var db = b.getAttribute('data-date');
                if (mode === 'title') {
                    return a.getAttribute('data-title').localeCompare(b.getAttribute('data-title'), 'ru');
                }
                if (mode === 'end') {
                    var ea = a.getAttribute('data-end');
                    var eb = b.getAttribute('data-end');
                    if (ea !== eb) {
                        return ea < eb ? -1 : 1;
                    }
                }
                return da === db ? 0 : (da > db ? -1 : 1); // свежие первыми
            });
            sorted.forEach(function (card) {
                list.insertBefore(card, empty);
            });
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () {
                branch = tab.getAttribute('data-branch') || '';
                tabs.forEach(function (t) {
                    var on = t === tab;
                    t.classList.toggle('is-active', on);
                    t.setAttribute('aria-pressed', on ? 'true' : 'false');
                });
                apply();
            });
        });

        if (input) {
            input.addEventListener('input', apply);
        }
        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                apply();
            });
        }
        if (clear) {
            clear.addEventListener('click', function () {
                input.value = '';
                apply();
                input.focus();
            });
        }
        if (sort) {
            sort.addEventListener('change', order);
        }

        order();
        apply();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
