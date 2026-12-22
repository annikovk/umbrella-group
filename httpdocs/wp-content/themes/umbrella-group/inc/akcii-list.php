<?php
/**
 * Список акций /akcii/ (архив типа akcii) — разметка archive-akcii.php,
 * стили assets/css/pages/akcii.css, поиск/фильтр/сортировка —
 * assets/js/pages/akcii.js.
 *
 * Карточка берёт всё из записи акции:
 *  - заголовок — post_title (скидка вида «−50%», «15%», «10 000 ₽» — красным);
 *  - описание — post_excerpt (get_the_excerpt);
 *  - направление — мета akcii_branch (мета-бокс «Контактная форма и блок»,
 *    inc/post-types.php). Нет направления — подписи нет, в фильтре акция
 *    видна только под «Все акции»;
 *  - срок — ug_akcii_deadline($id): своя дата akcii_until («Действует до»),
 *    без неё — первое число следующего месяца (общий
 *    срок акций сайта, как в плитках и на странице акции);
 *  - картинка — изображение записи; если его нет, а у акции свой первый
 *    экран [akciya_buh_hero] — иллюстрация этого экрана.
 *
 * Выводятся все опубликованные акции одной страницей (без пагинации), кроме
 * истёкших (ug_akcii_is_active(): прошла своя дата akcii_until) — их нет ни в
 * карточках, ни в фильтре направлений, ни в поиске по сайту; статус записи
 * при этом не меняется.
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

function ug_is_akcii_list(): bool
{
    return is_post_type_archive('akcii') && !is_admin();
}

// Все акции одной страницей: фильтр и сортировка работают по всему списку.
add_action('pre_get_posts', static function (WP_Query $q): void {
    if (!is_admin() && $q->is_main_query() && $q->is_post_type_archive('akcii')) {
        $q->set('posts_per_page', -1);
    }
});

// Поиск по сайту (/?s=) — без истёкших акций. Та же проверка, что в
// ug_akcii_until()/ug_akcii_is_active(): своя дата Y-m-d, и сегодня позже неё.
add_filter('posts_where', static function (string $where, WP_Query $q): string {
    if (is_admin() || !$q->is_main_query() || !$q->is_search()) {
        return $where;
    }
    global $wpdb;
    return $where . $wpdb->prepare(
        " AND {$wpdb->posts}.ID NOT IN (SELECT pm.post_id FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} pa ON pa.ID = pm.post_id"
        . " WHERE pa.post_type = 'akcii' AND pm.meta_key = 'akcii_until' AND pm.meta_value REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$' AND pm.meta_value < %s)",
        wp_date('Y-m-d')
    );
}, 10, 2);

add_action('wp', static function (): void {
    if (ug_is_akcii_list()) {
        ug_head_style('assets/css/pages/akcii.css', false);
    }
});
add_action('wp_enqueue_scripts', static function (): void {
    if (ug_is_akcii_list()) {
        ug_enqueue_script('assets/js/pages/akcii.js');
    }
});

/** Заголовок с выделенной скидкой: первое «−50%», «15%», «10 000 ₽». */
function ug_akcii_title_html(string $title): string
{
    $html = esc_html($title);
    return (string) preg_replace(
        '/(?<![\d\p{L}])([−–-]?\d[\d\x{00A0} ]*(?:%|₽))/u',
        '<span class="uga-card__accent">$1</span>',
        $html,
        1
    );
}

/** Картинка карточки (HTML) или ''. */
function ug_akcii_card_image(WP_Post $post): string
{
    $alt = esc_attr(get_the_title($post));
    // Своя картинка для списка /akcii/ (мета akcii_card_image = ID вложения, 3:2,
    // главное по центру). Обложку записи не трогаем: она же фон плашки
    // [akciya_block] на страницах услуг (у 9897 — на 23 страницах лицензирования).
    $card = (int) get_post_meta($post->ID, 'akcii_card_image', true);
    if ($card && wp_attachment_is_image($card)) {
        // На десктопе колонка почти квадратная и края 3:2 срезаются; если главное
        // не по центру — мета akcii_card_image_pos, например «90% 50%» (31683).
        $pos = preg_replace('~[^0-9% .a-z]~', '', (string) get_post_meta($post->ID, 'akcii_card_image_pos', true));
        $attr = [
            'class' => 'uga-card__img',
            'alt' => $alt,
            'loading' => 'lazy',
            'decoding' => 'async',
            'sizes' => '(max-width: 600px) 100vw, 240px',
        ];
        if ($pos !== '') {
            $attr['style'] = 'object-position:' . $pos;
        }
        return (string) wp_get_attachment_image($card, 'medium_large', false, $attr);
    }
    if (has_post_thumbnail($post)) {
        return (string) get_the_post_thumbnail($post, 'medium', [
            'class' => 'uga-card__img',
            'alt' => $alt,
            'loading' => 'lazy',
            'decoding' => 'async',
            'sizes' => '(max-width: 600px) 100vw, 240px',
        ]);
    }
    if (has_shortcode($post->post_content, 'akciya_buh_hero')) {
        $base = home_url('/wp-content/themes/umbrella-group/assets/img/promo-50-banner');
        return '<picture><source type="image/webp" srcset="' . esc_url($base . '.webp') . '">'
            . '<img class="uga-card__img uga-card__img--contain" src="' . esc_url($base . '.png') . '" width="925" height="630" alt="' . $alt . '" loading="lazy" decoding="async"></picture>';
    }
    return '';
}

/**
 * Данные карточек: идущие акции из основного запроса архива (истёкшие —
 * мимо, поэтому и направление, где не осталось акций, из фильтра пропадает).
 *
 * @return list<array{id:int,title:string,title_html:string,excerpt:string,branch:string,end:string,end_label:string,date:string,url:string,image:string}>
 */
function ug_akcii_cards(array $posts): array
{
    $cards = [];
    foreach (ug_akcii_only_active($posts) as $post) {
        $branch = trim((string) get_post_meta($post->ID, 'akcii_branch', true));
        if ($branch === '-') {
            $branch = '';
        }
        $cards[] = [
            'id' => (int) $post->ID,
            'title' => get_the_title($post),
            'title_html' => ug_akcii_title_html(get_the_title($post)),
            'excerpt' => trim(wp_strip_all_tags(get_the_excerpt($post))),
            'branch' => $branch,
            'end' => ug_akcii_deadline((int) $post->ID, 'Y-m-d'),
            'end_label' => ug_akcii_deadline((int) $post->ID),
            'date' => get_post_time('Y-m-d H:i:s', false, $post),
            'url' => (string) get_permalink($post),
            'image' => ug_akcii_card_image($post),
        ];
    }
    return $cards;
}

/** Направления, у которых есть акции, в порядке UG_BRANCHES_AKCII. */
function ug_akcii_branches(array $cards): array
{
    $used = array_unique(array_filter(array_column($cards, 'branch')));
    $order = array_flip(UG_BRANCHES_AKCII);
    usort($used, static fn($a, $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99) ?: strcmp($a, $b));
    return $used;
}
