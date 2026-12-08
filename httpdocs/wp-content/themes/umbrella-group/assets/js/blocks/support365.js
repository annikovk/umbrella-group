// [ug_support365] — «Корпоративная поддержка 365»: модалка «Подробнее о поддержке».
// <dialog>.showModal(): Esc закрывает сам браузер, здесь — крестик и клик по
// фону (::backdrop — клик приходится на сам <dialog>, у него нет отступов).
// Пока модалка открыта, страница под ней не прокручивается (html.s365-lock).
// Кнопка заявки внутри — обычная ссылка на попап Flatsome (#leave-request-…):
// Flatsome открывает его своим обработчиком, а модалку закрываем здесь, иначе
// <dialog> в верхнем слое закрыл бы собой форму.
//
// Для снимков: el.ugS365.open() / .close() на секции [data-s365].
(function () {
    'use strict';

    function init(root) {
        var modal = root.querySelector('[data-s365-modal]');
        var opener = root.querySelector('[data-s365-open]');
        if (!modal || !opener) {
            return;
        }
        var html = document.documentElement;

        function open() {
            if (modal.open) {
                return;
            }
            if (typeof modal.showModal === 'function') {
                modal.showModal();
            } else {
                modal.setAttribute('open', '');     // очень старый браузер: без фона, но текст виден
            }
            html.classList.add('s365-lock');
            modal.scrollTop = 0;
        }

        function close() {
            if (typeof modal.close === 'function' && modal.open) {
                modal.close();
            } else {
                modal.removeAttribute('open');
                html.classList.remove('s365-lock');
            }
        }

        opener.addEventListener('click', function (e) {
            e.preventDefault();
            open();
        });

        modal.addEventListener('close', function () {
            html.classList.remove('s365-lock');
            opener.focus({preventScroll: true});
        });

        modal.addEventListener('click', function (e) {
            if (e.target === modal || e.target.closest('[data-s365-close]')) {
                close();
                return;
            }
            if (e.target.closest('a[href^="#"]')) {
                close();
            }
        });

        root.ugS365 = {open: open, close: close};
    }

    document.querySelectorAll('[data-s365]').forEach(init);
})();
