<?php
/**
 * Общие хелперы темы (спека 1 §3.1). Создаёт и правит WS-4, остальные пакеты
 * только зовут. Подключается первым в inc/bootstrap.php.
 *
 *  - ug_ru_date()                  — date() с русскими месяцами в родительном падеже;
 *  - ug_current_service_section()  — раздел услуг текущей страницы по её предкам
 *                                    вместо проверок подстрок REQUEST_URI;
 *  - ug_service_category()         — тот же раздел как категория записей
 *                                    (case_branch, feedback_branch, …);
 *  - ug_request_path()             — путь текущего запроса без query string;
 *  - ug_render()                   — шаблон template-parts/blocks/<имя>.php в строку;
 *  - ug_eager_img()                — <img> первого экрана мимо lazy-load Flatsome;
 *  - ug_prime_thumbnails()         — миниатюры списка записей одним запросом;
 *  - ug_akcii_deadline()           — срок акции «до ДД.ММ.ГГГГ»;
 *  - ug_akcii_is_active()          — акция не истекла (ug_akcii_only_active() — для списка).
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

const UG_RU_MONTHS_GENITIVE = [
    'January' => 'января', 'February' => 'февраля', 'March' => 'марта', 'April' => 'апреля',
    'May' => 'мая', 'June' => 'июня', 'July' => 'июля', 'August' => 'августа',
    'September' => 'сентября', 'October' => 'октября', 'November' => 'ноября', 'December' => 'декабря',
];

/**
 * Дата с русским месяцем (`F` → «октября»).
 *
 * Строка (post_date и т.п.) читается как местное время сайта и в нём же
 * форматируется — тот же результат, что прежний date($f, strtotime($s)),
 * без сдвига часового пояса.
 */
function ug_ru_date(string $format, DateTimeInterface|int|string $date = 'now'): string
{
    $tz = wp_timezone();
    if (is_int($date)) {
        $date = (new DateTimeImmutable('@' . $date))->setTimezone($tz);
    } elseif (is_string($date)) {
        $date = new DateTimeImmutable($date, $tz);
    }
    return strtr($date->format($format), UG_RU_MONTHS_GENITIVE);
}

/**
 * Срок акций «до 01.ММ.ГГГГ» — первое число следующего месяца по времени
 * сайта. Один источник для блока [akciya_block], плиток архива /akcii/ и
 * шапки записи акции: прежняя склейка «месяц+1 / 01 / год» 31-го числа
 * перескакивала месяц, а в декабре давала январь прошедшего года (в плитках
 * и шапке год был ещё и зашит — 2026).
 */
function ug_akcii_deadline(?int $post_id = null, string $format = 'd.m.Y'): string
{
    return ug_ru_date($format, ug_akcii_deadline_date($post_id));
}

/**
 * Срок акции датой: своя дата записи (мета akcii_until, «Действует до» в
 * мета-боксе, Y-m-d), если задана и корректна, иначе общий срок — первое
 * число следующего месяца. Без $post_id — всегда общий срок.
 */
function ug_akcii_deadline_date(?int $post_id = null): DateTimeImmutable
{
    $tz = wp_timezone();
    $until = $post_id ? ug_akcii_until($post_id) : null;
    if ($until !== null) {
        return DateTimeImmutable::createFromFormat('!Y-m-d', $until, $tz);
    }
    return new DateTimeImmutable('first day of next month midnight', $tz);
}

/**
 * Своя дата окончания акции (мета akcii_until, Y-m-d) или null, если её нет
 * или она некорректна (тогда у акции общий ежемесячный срок).
 */
function ug_akcii_until(int $post_id): ?string
{
    $until = trim((string) get_post_meta($post_id, 'akcii_until', true));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until)) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $until, wp_timezone());
    return $date && $date->format('Y-m-d') === $until ? $until : null;
}

/**
 * Акция ещё идёт: своей даты «Действует до» нет (срок продлевается
 * ежемесячно, как у 9897) или сегодня по времени сайта не позже неё —
 * последний день включительно, со следующего дня акция снята.
 *
 * Истёкшая акция только не выводится в списках и блоках (карточки /akcii/,
 * плитки, «Другие акции», [akciya_block], плашка в прайсе, поиск по сайту);
 * статус записи не меняется, её страница открывается — продлили дату, и
 * акция сразу вернулась везде.
 */
function ug_akcii_is_active(int $post_id): bool
{
    $until = ug_akcii_until($post_id);
    return $until === null || wp_date('Y-m-d') <= $until;
}

/**
 * Только идущие акции из списка записей (WP_Post или ID), ключи по порядку.
 * Записи других типов проходят как есть.
 */
function ug_akcii_only_active(array $posts): array
{
    return array_values(array_filter($posts, static function ($post): bool {
        $post = get_post($post);
        return $post instanceof WP_Post && ($post->post_type !== 'akcii' || ug_akcii_is_active((int) $post->ID));
    }));
}

/** Путь текущего запроса без query string («/services/licensing/»). */
function ug_request_path(): string
{
    $path = wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    return is_string($path) ? $path : '/';
}

/**
 * Раздел услуг текущей страницы: slug дочерней страницы /services/, под
 * которой лежит текущая (сама или через предков) — `licensing`,
 * `register-elimination`, `services-le`, `audit`, `bukhgalterskie-uslugi`, …
 * Вне /services/ (и не на странице) — null. $post_id — для сверки и wp-cli;
 * по умолчанию текущая страница запроса.
 */
function ug_current_service_section(?int $post_id = null): ?string
{
    static $current = false;
    if ($post_id === null) {
        if (!did_action('wp')) { // запрос ещё не разобран — не запоминаем
            return ug_current_service_section(get_queried_object_id());
        }
        if ($current === false) {
            $current = ug_current_service_section(get_queried_object_id());
        }
        return $current;
    }
    if ($post_id === 0 || get_post_type($post_id) !== 'page') {
        return null;
    }
    // [сама, родитель, …, корень] → [корень, …, сама]
    $chain = array_reverse(array_merge([$post_id], get_post_ancestors($post_id)));
    if (count($chain) >= 2 && get_post_field('post_name', $chain[0]) === 'services') {
        return (string) get_post_field('post_name', $chain[1]);
    }
    return null;
}

/**
 * Категория записей (case_branch, feedback_branch, specialist_branch, faq_branch)
 * для текущего раздела услуг; null — раздел не из таблицы.
 *
 * Таблица повторяет прежние проверки strpos(REQUEST_URI, "services/<раздел>")
 * 1:1 (сверено по всем 289 опубликованным записям): `licensing-maket1` —
 * макет страницы лицензирования (28975), подстрока "services/licensing"
 * находила и его.
 */
function ug_service_category(?int $post_id = null): ?string
{
    return [
        'licensing'               => 'Лицензирование',
        'licensing-maket1'        => 'Лицензирование',
        'register-elimination'    => 'Регистрация и ликвидация',
        'services-le'             => 'Юридические услуги',
        'audit'                   => 'Аудит',
        'bukhgalterskie-uslugi'   => 'Бухгалтерия',
        'sdelki-s-nedvizhimostyu' => 'Сделки с недвижимостью',
    ][ug_current_service_section($post_id) ?? ''] ?? null;
}

/**
 * Шаблон template-parts/blocks/<имя>.php в строку; $args доступны в шаблоне
 * как $args (как у get_template_part).
 */
function ug_render(string $template, array $args = []): string
{
    ob_start();
    get_template_part('template-parts/blocks/' . $template, null, $args);
    return (string) ob_get_clean();
}

/**
 * <img> первого экрана мимо lazy-load Flatsome.
 *
 * Пока в theme_mods включён lazy_load_images, Flatsome на the_content:9999
 * переписывает каждый <img> контента на SVG-заглушку 100×100 + data-src —
 * в том числе LCP-баннер, который тогда грузится только после JS. Внутри
 * the_content картинка подменяется комментарием-меткой и возвращается на
 * место после всех фильтров (PHP_INT_MAX); вне the_content — как есть.
 *
 * Ядро эту картинку не видит, поэтому ему сообщается: картинка первого экрана
 * уже есть (счётчик для loading=lazy у следующих), а с fetchpriority=high —
 * второй такой на странице не ставить.
 */
function ug_eager_img(string $img): string
{
    static $hooked = false;
    wp_increase_content_media_count();
    if (str_contains($img, 'fetchpriority="high"')) {
        wp_high_priority_element_flag(false);
    }
    if (!doing_filter('the_content')) {
        return $img;
    }
    $key = '<!--ug-eager-' . md5($img) . '-->';
    $GLOBALS['ug_eager_imgs'][$key] = $img;
    if (!$hooked) {
        $hooked = true;
        add_filter('the_content', static function ($content) {
            return is_string($content) ? strtr($content, $GLOBALS['ug_eager_imgs'] ?? []) : $content;
        }, PHP_INT_MAX);
    }
    return $key;
}

/**
 * Миниатюры списка записей одним запросом: get_the_post_thumbnail*() в цикле
 * иначе тянет пост вложения и его мету по одному (2 запроса на запись).
 *
 * @param WP_Post[] $posts
 */
function ug_prime_thumbnails(array $posts): void
{
    $ids = [];
    foreach ($posts as $post) {
        $id = (int) get_post_thumbnail_id($post);
        if ($id > 0) {
            $ids[] = $id;
        }
    }
    if ($ids) {
        _prime_post_caches(array_unique($ids), false, true);
    }
}

/**
 * Иконка flamp для ссылок на отзывы — локальная assets/img/flamp.svg: хотлинк
 * flamp.ru/…/f.svg части клиентов отвечает 403, и карточка отзыва меняет высоту.
 */
function ug_flamp_icon_url(): string
{
    return get_theme_file_uri('assets/img/flamp.svg');
}
