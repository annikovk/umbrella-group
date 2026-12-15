/**
 * Лид-магниты с конференций — поп-апы из inc/leadmagnet.php:
 *   #checklists       «Чек-листы для клиник» ([ug_checklists_form]),
 *                     открывается по ?checklist=1 или #checklists;
 *   #checklist-cosmo  «Самопроверка косметолога», по ?checklist=cosmo или
 *                     #checklist-cosmo.
 *
 * Открываются сами по параметру/якорю (QR-код с конференции) и по переходу на
 * якорь без перезагрузки. На сервере это не решить: страницу кэширует WP
 * Rocket. После отправки формы (wpcf7mailsent именно этой формы, не
 * invalid/spam) вместо формы показываем кнопки скачивания PDF.
 *
 * Отправку помним 30 дней (localStorage = время, без личных данных): вернулся
 * со страницы PDF, перезагрузил, открыл QR ещё раз — сразу кнопки, форму
 * заново не заполнять.
 *
 * Косметологи: радио cosmo-mode. «Консультация» (первый вариант) — контакты
 * видны, отправка обычная. «Просто скачать» — контакты скрыты и выключены,
 * вместо отправки кнопка-ссылка на PDF: скачивание идёт от самого нажатия,
 * а форма уходит в фоне без контактов ради учёта (письма нет — сервер
 * пропускает его). Цели: dataLayer-события и reachGoal Метрики
 * cosmo_checklist_consult / cosmo_checklist_download.
 */
(function ($) {
    'use strict';

    if (!$) {
        return;
    }

    var TTL = 30 * 24 * 3600 * 1000;

    function store(flag, value) {
        try {
            if (value === null) {
                localStorage.removeItem(flag);
            } else {
                localStorage.setItem(flag, value);
            }
        } catch (e) { /* приватный режим и т.п. */ }
    }

    /** Значение флага, если он не старше TTL; формат «время» или «время:вариант». */
    function recall(flag) {
        try {
            var raw = localStorage.getItem(flag);
            if (!raw) {
                return null;
            }
            var t = Number(String(raw).split(':')[0]);
            if (t && Date.now() - t < TTL) {
                return String(raw);
            }
            localStorage.removeItem(flag);
        } catch (e) { /* localStorage недоступен — просто покажем форму */ }
        return null;
    }

    function goal(name, ymId) {
        if (window.dataLayer && dataLayer.push) {
            dataLayer.push({event: name});
        }
        if (ymId && typeof window.ym === 'function') {
            try {
                window.ym(ymId, 'reachGoal', name);
            } catch (e) { /* Метрика не загрузилась */ }
        }
    }

    /**
     * К началу поп-апа. Прокручивает не сам поп-ап, а обёртку magnific
     * (.mfp-wrap) — или окно, если обёртка не fixed: после отправки форма
     * сменяется коротким «Готово», и на телефоне оно оставалось выше экрана.
     */
    function toTop(popup) {
        popup.scrollTop = 0;
        var wrap = popup.closest ? popup.closest('.mfp-wrap') : null;
        if (!wrap) {
            return;
        }
        wrap.scrollTop = 0;
        if (window.getComputedStyle(wrap).position !== 'fixed') {
            var top = popup.getBoundingClientRect().top;
            if (top < 0) {
                window.scrollBy(0, top - 20);
            }
        }
    }

    function triggerParam() {
        try {
            return new URLSearchParams(location.search).get('checklist');
        } catch (e) {
            var m = /[?&]checklist=([^&#]*)/.exec(location.search);
            return m ? decodeURIComponent(m[1]) : null;
        }
    }

    /**
     * Поп-ап лид-магнита. cfg: id (якорь), trigger (значение ?checklist=),
     * flag (ключ localStorage), onSent(box, e) — после wpcf7mailsent формы.
     */
    function setup(cfg) {
        var ID = cfg.id;
        var popup = document.getElementById(ID);
        if (!popup) {
            return null;
        }
        var box = popup.querySelector('.ug-lm');

        function remembered() {
            return recall(cfg.flag) !== null;
        }

        /** Состояние «Готово»: форму прячем, кнопки показываем. */
        function showDone() {
            if (!box) {
                return null;
            }
            var done = box.querySelector('.ug-lm__done');
            box.classList.add('is-sent');
            if (done) {
                done.hidden = false;
            }
            cfg.onDone && cfg.onDone(box);
            return done;
        }

        function hideDone() {
            if (!box) {
                return;
            }
            var done = box.querySelector('.ug-lm__done');
            box.classList.remove('is-sent');
            if (done) {
                done.hidden = true;
            }
        }

        if (remembered()) {
            showDone();
        }
        // Возврат из bfcache (iPhone «Назад» со страницы PDF): состояние «Готово» не теряем.
        window.addEventListener('pageshow', function (e) {
            if (e.persisted && remembered()) {
                showDone();
            }
        });

        function wanted() {
            return location.hash === '#' + ID || triggerParam() === cfg.trigger;
        }

        // Убрать триггер из адреса, чтобы повторный якорь снова открыл поп-ап,
        // а «Обновить» после закрытия его не открывал. UTM-метки остаются.
        function clearTrigger() {
            if (!window.history || !history.replaceState) {
                return;
            }
            var search = location.search;
            try {
                var q = new URLSearchParams(search);
                q.delete('checklist');
                search = q.toString() ? '?' + q.toString() : '';
            } catch (e) { /* старый браузер — оставляем как есть */ }
            var hash = location.hash === '#' + ID ? '' : location.hash;
            history.replaceState(history.state, '', location.pathname + search + hash);
        }

        function show() {
            var mp = $.magnificPopup;
            if (mp && mp.instance && mp.instance.isOpen && mp.instance.content && mp.instance.content[0] === popup) {
                return;
            }
            mp && mp.close && mp.instance && mp.instance.isOpen && mp.close();
            var vars = window.flatsomeVars && flatsomeVars.lightbox ? flatsomeVars.lightbox : {};
            $.magnificPopup.open({
                midClick: true,
                removalDelay: 300,
                closeBtnInside: vars.close_btn_inside !== undefined ? vars.close_btn_inside : true,
                closeMarkup: vars.close_markup,
                items: {src: '#' + ID, type: 'inline'},
                callbacks: {
                    // Плашка квиза Marquiz (fixed, z-index 99990) на странице
                    // медлицензии ложится поверх поп-апа и закрывает крестик.
                    open: function () {
                        document.documentElement.classList.add('ug-lm-open');
                    },
                    afterClose: function () {
                        document.documentElement.classList.remove('ug-lm-open');
                        clearTrigger();
                    }
                }
            });
        }

        function open() {
            if (remembered()) {
                showDone();
            }
            if ($.magnificPopup) {
                show();
            } else if ($.loadMagnificPopup) {
                // Flatsome 3.20 грузит magnific лениво — до первого поп-апа его нет
                $.loadMagnificPopup().then(show);
            }
        }

        $(function () {
            if (wanted()) {
                open();
            }
        });
        window.addEventListener('hashchange', function () {
            if (location.hash === '#' + ID) {
                open();
            }
        });

        document.addEventListener('wpcf7mailsent', function (e) {
            if (!box || !e.target || !box.contains(e.target)) {
                return;
            }
            if (cfg.onSent && cfg.onSent(box, e) === false) {
                return;
            }
            store(cfg.flag, String(Date.now()) + (cfg.flagSuffix ? cfg.flagSuffix(box) : ''));
            var done = showDone();
            if (done) {
                var first = done.querySelector('a');
                first && first.focus({preventScroll: true});
            }
            toTop(popup);
        });

        return {popup: popup, box: box, showDone: showDone, hideDone: hideDone};
    }

    // ── Чек-листы для клиник: поведение как до 15.12 ───────────────────────
    setup({
        id: 'checklists',
        trigger: '1',
        flag: 'ug_checklists_sent',
        onSent: function () {
            if (window.dataLayer && dataLayer.push) {
                dataLayer.push({event: 'checklists_sent'});
            }
        }
    });

    // ── Самопроверка косметолога ───────────────────────────────────────────
    var COSMO_FLAG = 'ug_checklist_cosmo_sent';
    var cosmoBox = document.querySelector('#checklist-cosmo .ug-lm');
    var ymId = cosmoBox ? Number(cosmoBox.getAttribute('data-ym')) || 0 : 0;

    function cosmoForm(box) {
        return box ? box.querySelector('form.wpcf7-form') : null;
    }

    function cosmoMode(box) {
        var form = cosmoForm(box);
        var radios = form ? form.querySelectorAll('input[name="cosmo-mode"]') : [];
        // Первый вариант — консультация; ничего не выбрано — считаем, что тоже
        // она (по умолчанию в форме стоит она).
        return radios.length > 1 && radios[1].checked ? 'download' : 'consult';
    }

    /** Показ/скрытие контактов и кнопок по выбранному варианту. */
    function applyMode(box) {
        var form = cosmoForm(box);
        if (!form) {
            return;
        }
        var mode = cosmoMode(box);
        box.setAttribute('data-mode', mode);
        var contacts = form.querySelector('.ug-lm-contacts');
        if (contacts) {
            contacts.hidden = mode !== 'consult';
            // Выключенные поля не отправляются: «просто скачать» уходит без контактов.
            contacts.querySelectorAll('input, select, textarea').forEach(function (el) {
                el.disabled = mode !== 'consult';
            });
        }
        syncSubmit(box);
    }

    /** Кнопка «Получить…» — только с галочкой согласия, как у формы клиник. */
    function syncSubmit(box) {
        var form = cosmoForm(box);
        var submit = form ? form.querySelector('.ug-lm-go--consult .wpcf7-submit') : null;
        var accept = form ? form.querySelector('.ug-lm-legal input[type="checkbox"]') : null;
        if (submit && accept) {
            submit.disabled = cosmoMode(box) === 'consult' && !accept.checked;
        }
    }

    var cosmo = setup({
        id: 'checklist-cosmo',
        trigger: 'cosmo',
        flag: COSMO_FLAG,
        flagSuffix: function (box) {
            return ':' + cosmoMode(box);
        },
        onSent: function (box) {
            // Фоновая отправка «просто скачать» — флаг и цель уже поставлены по нажатию.
            if (cosmoMode(box) !== 'consult') {
                return false;
            }
            goal('cosmo_checklist_consult', ymId);
        },
        onDone: function (box) {
            // «Готово» после возврата на страницу — с текстом того варианта,
            // которым чек-лист получили.
            var saved = recall(COSMO_FLAG);
            var mode = saved && saved.indexOf(':download') > 0 ? 'download' : null;
            box.setAttribute('data-done', mode || cosmoMode(box));
        }
    });

    // После init CF7 (DOMContentLoaded): он сам трогает кнопку отправки.
    function initCosmo() {
        if (!cosmo || !cosmo.box) {
            return;
        }
        var box = cosmo.box;
        var form = cosmoForm(box);
        if (form) {
            applyMode(box);
            form.addEventListener('change', function (e) {
                if (e.target && e.target.name === 'cosmo-mode') {
                    applyMode(box);
                } else if (e.target && e.target.type === 'checkbox') {
                    setTimeout(function () {
                        syncSubmit(box);
                    }, 0);
                }
            });
            // CF7 после ответа сервера снова включает кнопку — держим её по галочке.
            form.addEventListener('wpcf7submit', function () {
                setTimeout(function () {
                    syncSubmit(box);
                }, 0);
            });
            // CF7 по reset возвращает радио к «консультации» — синхронизируем вид.
            form.addEventListener('reset', function () {
                setTimeout(function () {
                    applyMode(box);
                }, 0);
            });

            var dl = form.querySelector('.ug-lm-go--download a');
            if (dl) {
                dl.addEventListener('click', function () {
                    // Скачивание делает сам браузер по ссылке; здесь — учёт.
                    goal('cosmo_checklist_download', ymId);
                    store(COSMO_FLAG, String(Date.now()) + ':download');
                    try {
                        if (window.wpcf7 && typeof wpcf7.submit === 'function') {
                            wpcf7.submit(form);
                        } else if (form.requestSubmit) {
                            form.requestSubmit();
                        }
                    } catch (err) { /* учёт не важнее скачивания */ }
                    setTimeout(function () {
                        cosmo.showDone();
                        toTop(cosmo.popup);
                    }, 0);
                });
            }
        }

        // «Получить консультацию» из «Готово» после скачивания — обратно к форме.
        var back = box.querySelector('.ug-lm__back');
        if (back) {
            back.addEventListener('click', function () {
                store(COSMO_FLAG, null);
                var radios = form ? form.querySelectorAll('input[name="cosmo-mode"]') : [];
                if (radios[0]) {
                    radios[0].checked = true;
                }
                cosmo.hideDone();
                applyMode(box);
                var first = form && form.querySelector('.ug-lm-contacts input[type="text"]');
                first && first.focus({preventScroll: true});
                toTop(cosmo.popup);
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            setTimeout(initCosmo, 0);
        });
    } else {
        setTimeout(initCosmo, 0);
    }
})(window.jQuery);
