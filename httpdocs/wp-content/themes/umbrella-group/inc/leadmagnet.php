<?php
/**
 * Лид-магнит «Чек-листы для клиник» (QR-код на конференции).
 *
 * [ug_checklists_form] печатает Flatsome lightbox #checklists: заголовок, текст,
 * CF7-форма «Чек-листы для клиник (конференция)» и скрытое состояние «Готово»
 * с двумя кнопками скачивания PDF из uploads/checklists/. Само по себе на
 * странице ничего не видно — поп-ап открывает assets/js/blocks/leadmagnet.js
 * по ?checklist=1 или #checklists (на клиенте: страницы кэширует WP Rocket),
 * «Готово» он показывает по wpcf7mailsent только этой формы.
 *
 * Форма ищется по заголовку, а не по ID: ID в локальной базе и на проде
 * расходятся. Свой ID можно передать атрибутом: [ug_checklists_form form="123"].
 * Допродажу (includes/upsell.php) форма не показывает — data-no-upsell на поп-апе.
 * reCAPTCHA для неё мягкая — см. UG_CF7_RECAPTCHA_SOFT_FORMS в inc/cf7.php.
 *
 * Второй лид-магнит — «Самопроверка косметолога» (15.12): поп-ап
 * #checklist-cosmo с CF7-формой «Чек-лист для косметологов (конференция)».
 * Печатается [ug_cosmo_checklist_form] — стоит на странице медлицензии
 * (page 28362, tools/migrations/04-cosmo-checklist-page.php); открывается по
 * ?checklist=cosmo или #checklist-cosmo. [ug_checklists_form cosmo="1"]
 * печатает оба поп-апа сразу (по умолчанию — только медицинский). В форме обязательный выбор:
 *   «консультация» — имя, телефон и согласие обязательны, письмо уходит тем же
 *     адресатам, что у медицинской формы, с пометкой UG_COSMO_MARK_CONSULT;
 *   «просто скачать» — контакты скрыты и не нужны, кнопка — прямая ссылка на
 *     PDF (скачивание по самому нажатию, как у медиков), а форма в фоне уходит
 *     без контактов только ради учёта: письма нет (wpcf7_skip_mail), в Flamingo
 *     запись «только скачивание».
 * Форму создаёт tools/migrations/03-cf7-cosmo-checklist.php.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

const UG_LEADMAGNET_FORM_TITLE = 'Чек-листы для клиник (конференция)';
const UG_COSMO_FORM_TITLE = 'Чек-лист для косметологов (конференция)';

/*
 * Версии PDF для ?v= в ссылках: PDF отдаются без Cache-Control, и телефон, уже
 * открывавший старый файл, мог бы показать его из кэша. Заменили PDF — подними
 * число. Медицинские: v=2 — 24.11, юрист Артём Франк вместо А. Леоновой;
 * v=3 — 24.11, без прозрачности (серые плашки на iOS); v=4 — 24.11, фото
 * Артёма Франка в паспорте безопасности. Косметологи: v=1 — 15.12, первая версия.
 */
const UG_LEADMAGNET_FILES_VER = 4;
const UG_COSMO_FILE_VER = 1;

/** Варианты в радио cosmo-mode — ровно как в разметке формы, первый — консультация. */
const UG_COSMO_MODE_CONSULT = 'Хочу получить консультацию специалиста';
const UG_COSMO_MODE_DOWNLOAD = 'Хочу просто скачать чек-лист';
const UG_COSMO_MARK_CONSULT = 'Косметологи — чек-лист + консультация';
const UG_COSMO_MARK_DOWNLOAD = 'Косметологи — только скачивание чек-листа';

/** Чек-лист косметолога: тот же формат, что у медицинских, ключ cosmo. */
const UG_COSMO_FILE = [
    'file'  => 'checklist-cosmetologist.pdf',
    'name'  => 'Чек-лист_Самопроверка_косметолога.pdf',
    'label' => 'Скачать чек-лист (PDF)',
];

/**
 * Чек-листы: ключ для ?ug_checklist= => файл в uploads/checklists/, имя при
 * сохранении, подпись кнопки.
 */
const UG_LEADMAGNET_FILES = [
    'tm'       => [
        'file'  => 'checklist-tovarnyj-znak-kliniki.pdf',
        'name'  => 'Чек-лист_Товарный_знак_клиники.pdf',
        'label' => 'Скачать: Товарный знак клиники (PDF)',
    ],
    'passport' => [
        'file'  => 'checklist-pasport-bezopasnosti-kliniki.pdf',
        'name'  => 'Чек-лист_Паспорт_безопасности_клиники.pdf',
        'label' => 'Скачать: Паспорт безопасности клиники (PDF)',
    ],
];

/*
 * Отдача PDF с Content-Disposition: attachment — иначе iPhone открывает файл
 * во вкладке и не предлагает сохранить. Статику из uploads nginx (Plesk) отдаёт
 * сам, мимо Apache, так что .htaccess в uploads/checklists/ не сработал бы —
 * поэтому PHP: /?ug_checklist=tm|passport|cosmo, только файлы из списка.
 * Кнопки поп-апов ведут на прямые ссылки .pdf (см. ug_leadmagnet_file_url) —
 * эндпоинт оставлен запасным путём.
 */
add_action('init', static function (): void {
    if (!isset($_GET['ug_checklist'])) {
        return;
    }
    $key = sanitize_key(wp_unslash((string) $_GET['ug_checklist']));
    $item = UG_LEADMAGNET_FILES[$key] ?? ($key === 'cosmo' ? UG_COSMO_FILE : null);
    $path = $item ? trailingslashit(wp_upload_dir()['basedir']) . 'checklists/' . $item['file'] : '';
    if ($path === '' || !is_file($path)) {
        status_header(404);
        nocache_headers();
        exit;
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    // octet-stream, а не application/pdf: с pdf iPhone (Safari, iOS 18) даже при
    // attachment открывает файл во встроенном просмотрщике, «Поделиться» отдаёт
    // только ссылку (24.11). С octet-stream Safari спрашивает «Загрузить?» и
    // кладёт файл в «Файлы» → Загрузки; имя с .pdf сохраняется.
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $item['file'] . '"; filename*=UTF-8\'\'' . rawurlencode($item['name']));
    header('Content-Length: ' . (string) filesize($path));
    header('Cache-Control: no-store, max-age=0');
    header('X-Robots-Tag: noindex');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}, 0);

/** ID опубликованной CF7-формы с таким заголовком или 0. */
function ug_leadmagnet_form_id_by_title(string $title): int
{
    static $cache = [];
    if (!isset($cache[$title])) {
        $ids = get_posts([
            'post_type'        => 'wpcf7_contact_form',
            'title'            => $title,
            'post_status'      => 'publish',
            'posts_per_page'   => 1,
            'orderby'          => 'ID',
            'order'            => 'ASC',
            'fields'           => 'ids',
            'no_found_rows'    => true,
            'suppress_filters' => true,
        ]);
        $cache[$title] = $ids ? (int) $ids[0] : 0;
    }
    return $cache[$title];
}

/** ID опубликованной формы лид-магнита или 0. */
function ug_leadmagnet_form_id(): int
{
    return ug_leadmagnet_form_id_by_title(UG_LEADMAGNET_FORM_TITLE);
}

/** ID формы косметологов или 0. */
function ug_cosmo_form_id(): int
{
    return ug_leadmagnet_form_id_by_title(UG_COSMO_FORM_TITLE);
}

/** Прямая ссылка на PDF в uploads/checklists/ с версией. */
function ug_leadmagnet_file_url(array $item, int $ver): string
{
    return trailingslashit(wp_upload_dir()['baseurl']) . 'checklists/' . $item['file'] . '?v=' . $ver;
}

add_filter('ug_cf7_recaptcha_soft_forms', static function ($ids) {
    $add = array_filter([ug_leadmagnet_form_id(), ug_cosmo_form_id()]);
    return $add ? array_merge((array) $ids, $add) : $ids;
});

add_shortcode('ug_checklists_form', static function ($atts): string {
    $atts = shortcode_atts(['form' => '', 'cosmo' => '0'], (array) $atts, 'ug_checklists_form');
    $form_id = (int) $atts['form'] ?: ug_leadmagnet_form_id();
    // Поп-ап косметологов — на странице медлицензии своим шорткодом; здесь
    // только по явному cosmo="1".
    $cosmo = $atts['cosmo'] === '1' ? ug_cosmo_popup() : '';
    if (!$form_id || get_post_type($form_id) !== 'wpcf7_contact_form') {
        return $cosmo;
    }

    ug_enqueue_style('assets/css/blocks/leadmagnet.css');
    ug_enqueue_script('assets/js/blocks/leadmagnet.js', ['jquery', 'flatsome-js']);

    // Прямые ссылки на .pdf с теми же атрибутами, что у «Скачать памятку»
    // (inc/snippets/10644-download-memo.php): на iPhone PDF открывается, и
    // «Поделиться» отдаёт сам файл. Через /?ug_checklist= (адрес без .pdf)
    // «Поделиться» предлагал только ссылку (24.11) — эндпоинт выше не используется.
    // ?v= — UG_LEADMAGNET_FILES_VER.
    $links = '';
    foreach (UG_LEADMAGNET_FILES as $item) {
        $links .= '<a class="ug-lm-dl" target="_self" download rel="noopener" href="' . esc_url(ug_leadmagnet_file_url($item, UG_LEADMAGNET_FILES_VER)) . '">'
            . '<span class="ug-lm-dl__ic" aria-hidden="true"></span><span>' . esc_html($item['label']) . '</span></a>';
    }
    $links .= '<p class="ug-lm__hint">На iPhone: откройте файл → «Поделиться» → «Сохранить в&nbsp;Файлы» или отправьте в&nbsp;мессенджер</p>';

    // Лайтбокс Flatsome = magnificPopup; разметку отдаём через [lightbox], как
    // поп-ап расчёта в inc/price.php.
    return do_shortcode(
        '[lightbox id="checklists" width="480px" padding="0px" class="ug-lm-pop"]'
        . '<div class="ug-lm" data-no-upsell>'
        . '<div class="ug-lm__intro">'
        . '<p class="ug-lm__title">Скачайте 2&nbsp;чек-листа для клиник</p>'
        . '<p class="ug-lm__text">Товарный знак и&nbsp;паспорт безопасности — самопроверка за&nbsp;10&nbsp;минут. '
        . 'После заполнения формы файлы откроются для скачивания, а&nbsp;юрист Артём Франк свяжется '
        . 'для бесплатной консультации по&nbsp;интеллектуальной собственности.</p>'
        . '</div>'
        . '[contact-form-7 id="' . $form_id . '" html_class="ug-lm-cf7"]'
        . '<div class="ug-lm__done" hidden>'
        . '<div class="ug-lm__check" aria-hidden="true">✓</div>'
        . '<p class="ug-lm__title">Готово! Чек-листы ваши</p>'
        . '<p class="ug-lm__text">Юрист Артём Франк свяжется с&nbsp;вами в&nbsp;рабочее время: '
        . 'с&nbsp;09:00 до&nbsp;18:00 по&nbsp;Новосибирску.</p>'
        . '<div class="ug-lm__files">' . $links . '</div>'
        . '</div>'
        . '</div>'
        . '[/lightbox]'
    ) . $cosmo;
});

/* ── Косметологи: «Самопроверка косметолога» ─────────────────────────────── */

/** Текущая отправка — форма косметологов? */
function ug_cosmo_is_current_submission(): bool
{
    $id = ug_cosmo_form_id();
    if (!$id || !class_exists('WPCF7_Submission')) {
        return false;
    }
    $submission = WPCF7_Submission::get_instance();
    $form = $submission ? $submission->get_contact_form() : null;
    return $form && (int) $form->id() === $id;
}

/**
 * Выбор в радио cosmo-mode: true — консультация. Всё, что не «консультация»
 * (и пустое), считаем «просто скачать»: письмо уходит только при явном выборе.
 */
function ug_cosmo_wants_consult(): bool
{
    $mode = isset($_POST['cosmo-mode']) ? trim((string) wp_unslash($_POST['cosmo-mode'])) : '';
    return $mode === UG_COSMO_MODE_CONSULT;
}

/*
 * [ug_checklist_link cosmo] — тег формы: кнопка «Скачать» прямой ссылкой на
 * PDF с версией из константы. Прямая ссылка, а не отправка формы: скачивание
 * идёт от самого нажатия, и iPhone не теряет его, как после ajax-ответа.
 */
add_action('wpcf7_init', static function (): void {
    wpcf7_add_form_tag('ug_checklist_link', static function ($tag): string {
        $key = $tag->options[0] ?? 'cosmo';
        if ($key !== 'cosmo') {
            return '';
        }
        return '<a class="ug-lm-dl ug-lm-cosmo-dl" target="_self" download rel="noopener" href="'
            . esc_url(ug_leadmagnet_file_url(UG_COSMO_FILE, UG_COSMO_FILE_VER)) . '">'
            . '<span class="ug-lm-dl__ic" aria-hidden="true"></span><span>' . esc_html(UG_COSMO_FILE['label']) . '</span></a>';
    }, ['name-attr' => false]);
});

/*
 * Условная валидация. Контактные поля в разметке необязательные (иначе их
 * потребовала бы и схема CF7, и браузерная проверка), согласие — optional.
 * При «консультации» требуем имя, телефон полностью и согласие здесь;
 * при «просто скачать» не требуем ничего, кроме самого выбора (радио CF7
 * обязательно всегда).
 */
add_filter('wpcf7_validate', static function ($result, $tags) {
    if (!$result instanceof WPCF7_Validation || !ug_cosmo_is_current_submission() || !ug_cosmo_wants_consult()) {
        return $result;
    }
    foreach ((array) $tags as $tag) {
        if (!$tag instanceof WPCF7_FormTag) {
            continue;
        }
        $value = isset($_POST[$tag->name]) ? trim((string) wp_unslash($_POST[$tag->name])) : '';
        if ($tag->name === 'your-name' && $value === '') {
            $result->invalidate($tag, wpcf7_get_message('invalid_required'));
        } elseif ($tag->basetype === 'mask') {
            $digits = strlen((string) preg_replace('/\D+/', '', $value));
            if ($digits === 0) {
                $result->invalidate($tag, wpcf7_get_message('invalid_required'));
            } elseif ($digits < 11) {
                $result->invalidate($tag, wpcf7_get_message('invalid_too_short'));
            }
        } elseif ($tag->basetype === 'acceptance' && $value === '') {
            $result->invalidate($tag, wpcf7_get_message('accept_terms'));
        }
    }
    return $result;
}, 20, 2);

// «Просто скачать» — без писем менеджерам: заявка без контактов им не нужна.
add_filter('wpcf7_skip_mail', static function ($skip, $form) {
    $id = ug_cosmo_form_id();
    if ($id && $form instanceof WPCF7_ContactForm && (int) $form->id() === $id && !ug_cosmo_wants_consult()) {
        return true;
    }
    return $skip;
}, 20, 2);

// Flamingo: пометка варианта в заголовке заявки и отдельным полем. Приоритет
// ниже 10 — пометка reCAPTCHA из inc/cf7.php встаёт перед нашей.
add_filter('wpcf7_flamingo_inbound_message_parameters', static function ($args) {
    if (!is_array($args) || !ug_cosmo_is_current_submission()) {
        return $args;
    }
    $consult = ug_cosmo_wants_consult();
    $name = $consult ? trim((string) wp_unslash($_POST['your-name'] ?? '')) : '';
    $args['subject'] = '[Конференция] ' . ($consult ? UG_COSMO_MARK_CONSULT : UG_COSMO_MARK_DOWNLOAD)
        . ($name !== '' ? ' — ' . $name : '');
    $args['meta'] = (array) ($args['meta'] ?? []);
    $args['meta']['ug_cosmo_mode'] = $consult ? UG_COSMO_MARK_CONSULT : UG_COSMO_MARK_DOWNLOAD;
    return $args;
}, 5, 1);

/** ID счётчика Метрики из настроек плагина yandex-metrica (0 — нет). */
function ug_leadmagnet_metrika_id(): int
{
    $o = get_option('metrica_options');
    return is_array($o) ? (int) ($o['counter_id'] ?? 0) : 0;
}

/** Поп-ап #checklist-cosmo или '' без формы. */
function ug_cosmo_popup(): string
{
    static $printed = false;
    $form_id = ug_cosmo_form_id();
    if ($printed || !$form_id) {
        return '';
    }
    $printed = true;

    ug_enqueue_style('assets/css/blocks/leadmagnet.css');
    ug_enqueue_script('assets/js/blocks/leadmagnet.js', ['jquery', 'flatsome-js']);

    $dl = '<a class="ug-lm-dl ug-lm-cosmo-dl" target="_self" download rel="noopener" href="'
        . esc_url(ug_leadmagnet_file_url(UG_COSMO_FILE, UG_COSMO_FILE_VER)) . '">'
        . '<span class="ug-lm-dl__ic" aria-hidden="true"></span><span>' . esc_html(UG_COSMO_FILE['label']) . '</span></a>'
        . '<p class="ug-lm__hint">На iPhone: откройте файл → «Поделиться» → «Сохранить в&nbsp;Файлы» или отправьте в&nbsp;мессенджер</p>';

    return do_shortcode(
        '[lightbox id="checklist-cosmo" width="480px" padding="0px" class="ug-lm-pop"]'
        . '<div class="ug-lm ug-lm--cosmo" data-mode="consult" data-no-upsell data-ym="' . ug_leadmagnet_metrika_id() . '">'
        . '<div class="ug-lm__intro">'
        . '<p class="ug-lm__title">Чек-лист «Самопроверка косметолога»</p>'
        . '<p class="ug-lm__text">30&nbsp;пунктов, чтобы проверить кабинет или клинику косметологии до&nbsp;прихода проверки: '
        . 'нужна&nbsp;ли медлицензия, статус и&nbsp;налоги, документы и&nbsp;согласия клиентов. '
        . 'Чек-лист получите в&nbsp;любом случае. Нужна консультация — проведут юрист Артём Франк '
        . 'и&nbsp;специалист по&nbsp;лицензированию Александра Леонова.</p>'
        . '</div>'
        . '[contact-form-7 id="' . $form_id . '" html_class="ug-lm-cf7 ug-lm-cf7--cosmo"]'
        . '<div class="ug-lm__done" hidden>'
        . '<div class="ug-lm__check" aria-hidden="true">✓</div>'
        . '<p class="ug-lm__title">Готово! Чек-лист ваш</p>'
        . '<p class="ug-lm__text ug-lm__only-consult">Артём Франк или Александра Леонова свяжутся с&nbsp;вами в&nbsp;рабочее время: '
        . 'с&nbsp;09:00 до&nbsp;18:00 по&nbsp;Новосибирску.</p>'
        . '<p class="ug-lm__text ug-lm__only-download">Если скачивание не&nbsp;началось, нажмите кнопку ещё раз.</p>'
        . '<div class="ug-lm__files">' . $dl . '</div>'
        . '<p class="ug-lm__more ug-lm__only-download">Остались вопросы по&nbsp;лицензии или налогам? '
        . '<button type="button" class="ug-lm__back">Получить консультацию специалиста</button></p>'
        . '</div>'
        . '</div>'
        . '[/lightbox]'
    );
}

// Страница медлицензии (28362) и любая другая: [ug_cosmo_checklist_form].
add_shortcode('ug_cosmo_checklist_form', static fn(): string => ug_cosmo_popup());
