<?php
/**
 * «Корпоративная поддержка 365» — блок на страницах корпоративных услуг.
 *
 * После любой корпоративной услуги компания 12 месяцев на контроле: раз в
 * квартал проверяем ключевые данные и напоминаем, что пора сделать. Входит в
 * стоимость услуги, отдельно не продаётся. Список страниц — память проекта
 * support-365 (18 страниц раздела «Регистрация и ликвидация»).
 *
 * Каркас (заголовок, состав проверок, модалка «Подробнее о поддержке») общий,
 * текст под услугу передаёт страница:
 *
 *     [ug_support365 service="регистрации" cta_text="Заказать регистрацию"]
 *     lead: Первый год у новой компании самый хлопотный: …
 *     modal_lead: Регистрация — это старт …
 *     address: Нет ли отметки о недостоверности — …
 *     address_modal: Договор на юрадрес …
 *     meeting: Первое годовое собрание — до 30 апреля …
 *     [/ug_support365]
 *
 * Атрибуты (все необязательны):
 *   title      — заголовок, по умолчанию «Корпоративная поддержка 365»;
 *   service    — «Входит в стоимость <service>» (родительный падеж: «регистрации»,
 *                «реорганизации»); по умолчанию «услуги»;
 *   note       — строка «входит в стоимость» целиком, если шаблон не подходит;
 *   lead, modal_lead — вводные абзацы блока и модалки (то же, что строки контента);
 *   checks     — какие проверки и в каком порядке: address,director,rkn,okved,egrul;
 *   extras     — что делаем дополнительно: meeting,dividends,risks;
 *   cta_text   — кнопка заявки, по умолчанию «Оставить заявку»;
 *   cta_link   — якорь попапа заявки, по умолчанию #leave-request-contact-form-lightbox
 *                (CF7 2886 в «Footer Bottom» на каждой странице, заголовок — мета
 *                umbrella_form_title);
 *   id         — якорь блока, по умолчанию support365.
 *
 * Строки контента «ключ: текст» (по одной на строку, wpautop не мешает):
 *   lead, modal_lead;
 *   <пункт> — короткий текст пункта в блоке вместо общего;
 *   <пункт>_modal — абзац «Для вашей услуги» в модалке под общим описанием пункта.
 * Пункты: address, director, rkn, okved, egrul, meeting, dividends, risks.
 * Неизвестные ключи игнорируются. Без строк блок показывает общие тексты.
 *
 * Разметка — template-parts/blocks/support365.php, стили и скрипт —
 * assets/{css,js}/blocks/support365.*. Модалка — <dialog>: Esc, крестик и клик
 * по фону закрывают её, кнопка заявки закрывает модалку и открывает попап формы.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

const UG_S365_FORM = '#leave-request-contact-form-lightbox';

/** Иконки — содержимое svg 24 × 24, обводка (как в [bs_*]). */
const UG_S365_ICONS = [
    'pin'      => '<path d="M12 20.5s-6.25-5.6-6.25-10.75a6.25 6.25 0 0 1 12.5 0C18.25 14.9 12 20.5 12 20.5Z" stroke-linejoin="round"/><circle cx="12" cy="9.75" r="2.25"/>',
    'user'     => '<circle cx="12" cy="8.25" r="3.75"/><path d="M4.75 20c.75-3.9 3.6-6.25 7.25-6.25s6.5 2.35 7.25 6.25" stroke-linecap="round"/>',
    'shield'   => '<path d="M12 3.5 5 6.2v5.4c0 4.1 2.8 7.4 7 8.9 4.2-1.5 7-4.8 7-8.9V6.2L12 3.5Z" stroke-linejoin="round"/><path d="m9 12 2.2 2.2L15.5 10" stroke-linecap="round" stroke-linejoin="round"/>',
    'list'     => '<path d="M9.5 7h10M9.5 12h10M9.5 17h10" stroke-linecap="round"/><path d="m4 7 1.25 1.25L7.5 6M4 12l1.25 1.25L7.5 11M4 17l1.25 1.25L7.5 16" stroke-linecap="round" stroke-linejoin="round"/>',
    'doc'      => '<path d="M7 3.75h7l4 4v12.5H7z" stroke-linejoin="round"/><path d="M14 3.75v4h4M9.75 12h5.5M9.75 15.5h5.5" stroke-linecap="round" stroke-linejoin="round"/>',
    'users'    => '<circle cx="9" cy="8.5" r="3.25"/><path d="M3.5 19.25c.6-3.1 2.8-5 5.5-5s4.9 1.9 5.5 5" stroke-linecap="round"/><circle cx="16.5" cy="9" r="2.5"/><path d="M15.75 14.4c2.3.1 4.1 1.8 4.75 4.85" stroke-linecap="round"/>',
    'coin'     => '<circle cx="12" cy="12" r="8.25"/><path d="M9.5 9.25h3.75a1.9 1.9 0 0 1 0 3.75H9.5V8M9.5 13v3.5M8.25 15h4" stroke-linecap="round" stroke-linejoin="round"/>',
    'alert'    => '<path d="M12 4 3.5 19h17z" stroke-linejoin="round"/><path d="M12 10v4M12 16.6v.15" stroke-linecap="round"/>',
    'cal'      => '<rect x="4" y="5.5" width="16" height="14.75" rx="1.5"/><path d="M4 10h16M8.5 3.75v3.5M15.5 3.75v3.5" stroke-linecap="round"/>',
    'report'   => '<rect x="5" y="3.75" width="14" height="16.5" rx="1.5"/><path d="M8.5 15.5v-2.5M12 15.5v-5M15.5 15.5V9" stroke-linecap="round"/>',
    'bell'     => '<path d="M6.5 16.5V11a5.5 5.5 0 0 1 11 0v5.5l1.5 1.75H5z" stroke-linejoin="round"/><path d="M10 20.25h4" stroke-linecap="round"/>',
    'check'    => '<path d="m5 12.5 4.5 4.5L19 7.5" stroke-linecap="round" stroke-linejoin="round"/>',
    'close'    => '<path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/>',
];

function ug_s365_icon(string $name, int $size = 24): string
{
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">'
        . (UG_S365_ICONS[$name] ?? '') . '</svg>';
}

/**
 * Неразрывные пробелы: после коротких слов и союзов, перед тире, внутри чисел,
 * между числом и словом. Флаг /u обязателен — без него PCRE прода режет кириллицу.
 * На входе — уже экранированный текст.
 */
function ug_s365_t(string $s): string
{
    $s = (string) preg_replace('/(\d) (\d{3})/u', '$1&nbsp;$2', $s);
    $s = (string) preg_replace('/ (—|₽)/u', '&nbsp;$1', $s);
    $s = (string) preg_replace('/(\d) ([\p{L}])/u', '$1&nbsp;$2', $s);
    $s = (string) preg_replace('/(\p{L})-(то|либо|нибудь)(?![\p{L}])/u', '$1&#8209;$2', $s);
    $s = (string) preg_replace('/(?<![\p{L}\p{N}])([\p{L}]{1,2}|без|для|при|под|над|про|что|как|или|все|раз|не|ни) /iu', '$1&nbsp;', $s);
    return $s;
}

/** Экранировать и расставить неразрывные пробелы. */
function ug_s365_e(string $s): string
{
    return ug_s365_t(esc_html($s));
}

/**
 * Общие тексты пунктов: заголовок, короткий текст в блоке, в модалке — что
 * проверяем (what) и чем грозит пропуск (why). Суммы штрафов сознательно не
 * называем: нормы меняются, а блок живёт на 18 страницах.
 */
function ug_s365_items(): array
{
    return [
        // ── проверяем ──
        'address' => [
            'icon'  => 'pin',
            'title' => 'Юридический адрес',
            'short' => 'Нет ли в ЕГРЮЛ отметки о недостоверности адреса.',
            'what'  => 'Смотрим выписку ЕГРЮЛ: актуален ли адрес и нет ли отметки о его недостоверности.',
            'why'   => 'Отметку о недостоверности видят банки и контрагенты: банк может ограничить операции по счёту, партнёр — отказаться от сделки. Если запись долго не снимать, налоговая может исключить компанию из ЕГРЮЛ.',
        ],
        'director' => [
            'icon'  => 'user',
            'title' => 'Сведения о директоре',
            'short' => 'Актуальны ли данные о руководителе и нет ли отметки о недостоверности.',
            'what'  => 'Проверяем, что в ЕГРЮЛ указан действующий руководитель, сведения о нём актуальны и нет отметки о недостоверности.',
            'why'   => 'С отметкой о недостоверности сведений о директоре — те же последствия, что и с адресом: вопросы банка, осторожность контрагентов, риск исключения компании из реестра.',
        ],
        'rkn' => [
            'icon'  => 'shield',
            'title' => 'Уведомление в Роскомнадзор',
            'short' => 'Подано ли уведомление об обработке персональных данных.',
            'what'  => 'Проверяем, есть ли компания в реестре операторов персональных данных и актуальны ли сведения в уведомлении.',
            'why'   => 'Персональные данные обрабатывает почти любая компания: сотрудники, клиенты, заявки с сайта. Уведомление подают до начала обработки, за его отсутствие предусмотрен штраф.',
        ],
        'okved' => [
            'icon'  => 'list',
            'title' => 'Коды ОКВЭД',
            'short' => 'Совпадают ли коды в ЕГРЮЛ с тем, чем компания занимается сейчас.',
            'what'  => 'Сверяем коды в ЕГРЮЛ с тем, чем компания занимается на самом деле, и основной вид деятельности.',
            'why'   => 'Работа по коду, которого нет в реестре, вызывает вопросы у банка и налоговой, а ещё может помешать получить лицензию, льготу или господдержку. Новый вид деятельности нужно внести в ЕГРЮЛ — подскажем, какие коды добавить.',
        ],
        'egrul' => [
            'icon'  => 'doc',
            'title' => 'Изменения для ЕГРЮЛ',
            'short' => 'Какие корпоративные изменения нужно отразить в реестре.',
            'what'  => 'Сменился участник или его доля, директор, адрес, уставный капитал, название — проверяем, что всё это отражено в ЕГРЮЛ.',
            'why'   => 'О большинстве изменений налоговую нужно уведомить в течение нескольких рабочих дней, а часть из них вступает в силу только после записи в реестре. Расхождение реестра с реальностью грозит штрафом и недостоверностью.',
        ],
        // ── дополнительно ──
        'meeting' => [
            'icon'  => 'users',
            'title' => 'Годовое собрание участников',
            'short' => 'Напоминаем заранее и помогаем провести.',
            'what'  => 'Напоминаем о годовом собрании участников и помогаем его провести: повестка, решение, оформление.',
            'why'   => 'ООО проводит годовое собрание не позднее 30 апреля. Решение нужно удостоверить — у нотариуса или способом, закреплённым в уставе. За непроведённое собрание предусмотрен штраф.',
        ],
        'dividends' => [
            'icon'  => 'coin',
            'title' => 'Дивиденды',
            'short' => 'Консультируем, когда и как их выплатить.',
            'what'  => 'Консультируем по выплате дивидендов: когда прибыль уже можно распределять, как оформить решение участников и удержать налог.',
            'why'   => 'Распределять прибыль можно не всегда: закон ставит условия — например, уставный капитал должен быть полностью оплачен. Ошибка в оформлении — это споры между участниками и вопросы налоговой.',
        ],
        'risks' => [
            'icon'  => 'alert',
            'title' => 'Риски и изменения',
            'short' => 'Сообщаем, если что-то пора поменять.',
            'what'  => 'Сообщаем о рисках и необходимости изменений: новые требования закона, истекающие сроки, изменения, которые лучше внести заранее.',
            'why'   => 'Проще поправить заранее, чем снимать отметку о недостоверности, платить штраф или разблокировать счёт.',
        ],
    ];
}

/** Строки «ключ: текст» из контента шорткода (после wpautop). */
function ug_s365_parse(string $content): array
{
    $text = (string) preg_replace('~<br\s*/?>|</?p(?:\s[^>]*)?>~iu', "\n", $content);
    $text = html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $out = [];
    foreach (preg_split('/\r?\n/u', $text) ?: [] as $line) {
        if (preg_match('/^\s*([a-z_]+)\s*:\s*(.+?)\s*$/u', $line, $m)) {
            $out[$m[1]] = $m[2];
        }
    }
    return $out;
}

/** Список ключей из атрибута: только известные, без повторов. */
function ug_s365_keys(string $list, array $allowed): array
{
    $keys = array_map('trim', explode(',', strtolower($list)));
    return array_values(array_unique(array_intersect($keys, $allowed)));
}

function ug_s365_shortcode($atts, $content = ''): string
{
    $atts = shortcode_atts([
        'title'      => 'Корпоративная поддержка 365',
        'service'    => 'услуги',
        'note'       => '',
        'lead'       => '',
        'modal_lead' => '',
        'checks'     => 'address,director,rkn,okved,egrul',
        'extras'     => 'meeting,dividends,risks',
        'cta_text'   => 'Оставить заявку',
        'cta_link'   => UG_S365_FORM,
        'id'         => 'support365',
    ], (array) $atts, 'ug_support365');

    static $n = 0;
    $n++;
    $id = sanitize_html_class((string) $atts['id']) ?: 'support365';
    if ($n > 1) {
        $id .= '-' . $n;
    }

    $lines = ug_s365_parse((string) $content);
    $all   = ug_s365_items();
    $build = static function (array $keys) use ($all, $lines): array {
        $out = [];
        foreach ($keys as $k) {
            $it = $all[$k];
            $it['key']    = $k;
            $it['short']  = $lines[$k] ?? $it['short'];
            $it['accent'] = $lines[$k . '_modal'] ?? '';
            $out[] = $it;
        }
        return $out;
    };
    $checks = $build(ug_s365_keys((string) $atts['checks'], ['address', 'director', 'rkn', 'okved', 'egrul']));
    $extras = $build(ug_s365_keys((string) $atts['extras'], ['meeting', 'dividends', 'risks']));

    $service = trim((string) $atts['service']);
    $note = trim((string) $atts['note']) !== ''
        ? trim((string) $atts['note'])
        : 'Входит в стоимость ' . ($service !== '' ? $service : 'услуги') . ' — дополнительно оплачивать ничего не нужно';

    $lead = $lines['lead'] ?? trim((string) $atts['lead']);
    if ($lead === '') {
        $lead = 'Услуга оказана, но мы не прощаемся: 12 месяцев раз в квартал проверяем ключевые данные вашей компании и заранее напоминаем, что пора сделать.';
    }
    $modal_lead = $lines['modal_lead'] ?? trim((string) $atts['modal_lead']);
    if ($modal_lead === '') {
        $modal_lead = 'После того как услуга оказана, мы ещё год следим за ключевыми корпоративными данными вашей компании и заранее говорим, что и к какому сроку нужно сделать — чтобы не узнавать о проблеме из письма налоговой или банка.';
    }

    $cta_link = (string) $atts['cta_link'];
    if (!preg_match('~^(#[\w-]+|/[^\s]*|https?://\S+)$~u', $cta_link)) {
        $cta_link = UG_S365_FORM;
    }

    ug_enqueue_style('assets/css/blocks/support365.css');
    ug_enqueue_script('assets/js/blocks/support365.js');

    return ug_render('support365', [
        'id'         => $id,
        'title'      => (string) $atts['title'],
        'note'       => $note,
        'lead'       => $lead,
        'modal_lead' => $modal_lead,
        'checks'     => $checks,
        'extras'     => $extras,
        'cta_text'   => (string) $atts['cta_text'],
        'cta_link'   => $cta_link,
    ]);
}

add_shortcode('ug_support365', 'ug_s365_shortcode');
