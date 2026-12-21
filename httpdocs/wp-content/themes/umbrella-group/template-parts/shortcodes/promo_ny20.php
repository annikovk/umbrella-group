<?php
/**
 * Новогоднее окно «Скидка 20% до конца 2026 года» — две акции сразу:
 *   «Регистрация товарного знака −20%»  /akcii/registraciya-tovarnogo-znaka-skidka-20/ (akcii 30768)
 *   «Ликвидация компании −20%»          /akcii/likvidaciya-skidka-20/                 (akcii 31683)
 * Обе — при оплате до 31.12.2026 включительно.
 *
 * <dialog> печатается в wp_footer на всех страницах сайта, кроме UG_NY20_SKIP:
 * страниц самих акций. С 21.12.2026 окно −50% (promo_buh50.php) выключено — вместо него это.
 * Открывает его assets/js/blocks/promo_ny20.js через data-delay мс после загрузки,
 * при входе на сайт и обновлении страницы (не при переходах внутри сайта) и не поверх другого окна.
 *
 * После UG_NY20_UNTIL (по часовому поясу сайта) окно не выводится; на случай
 * страницы из кэша WP Rocket тот же срок проверяет JS (data-until).
 */

defined('ABSPATH') || exit;

const UG_NY20_UNTIL = '2026-12-31';                 // последний день акций, включительно
const UG_NY20_SKIP = [30768, 31683];               // страницы самих акций

function ug_ny20_active(): bool
{
    return wp_date('Y-m-d') <= UG_NY20_UNTIL;
}

/** Акции в окне — порядок массива = порядок карточек. */
function ug_ny20_offers(): array
{
    return [
        [
            'title' => 'Регистрация товарного знака',
            'price' => '41&nbsp;600&nbsp;&#8381;',
            'old' => '52&nbsp;000&nbsp;&#8381;',
            'text' => 'Под ключ. Начать регистрацию можно в&nbsp;2027&nbsp;году.',
            'link' => '/akcii/registraciya-tovarnogo-znaka-skidka-20/',
            'icon' => 'tm',
        ],
        [
            'title' => 'Ликвидация компании',
            'price' => '36&nbsp;000&nbsp;&#8381;',
            'old' => '45&nbsp;000&nbsp;&#8381;',
            'text' => 'Ликвидация ООО под ключ, без вашего участия.',
            'link' => '/akcii/likvidaciya-skidka-20/',
            'icon' => 'doc',
        ],
    ];
}

function ug_ny20_icon(string $name): string
{
    $icons = [
        'tm' => '<svg width="26" height="26" viewBox="0 0 26 26" fill="none" aria-hidden="true"><circle cx="13" cy="13" r="10.5" stroke="currentColor" stroke-width="1.8"/><path d="M10 18V8.2h3.6a3 3 0 0 1 0 6H10M13.4 14.2 16.6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'doc' => '<svg width="26" height="26" viewBox="0 0 26 26" fill="none" aria-hidden="true"><path d="M15.2 3.5H7.6a1.4 1.4 0 0 0-1.4 1.4v16.2a1.4 1.4 0 0 0 1.4 1.4h10.8a1.4 1.4 0 0 0 1.4-1.4V8.1l-4.6-4.6Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M15 3.9v4.4h4.4M10.2 13.6l5.6 5.6M15.8 13.6l-5.6 5.6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'arrow' => '<svg width="16" height="10" viewBox="0 0 16 10" fill="none" aria-hidden="true"><path d="M1 5h13M10 1l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'close' => '<svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M2 2l12 12M14 2 2 14" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>',
        'flake' => '<svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 2v20M3.3 7l17.4 10M3.3 17 20.7 7M9.5 3.5 12 6l2.5-2.5M9.5 20.5 12 18l2.5 2.5M3 10.2l3.4-.9-.9-3.4M21 13.8l-3.4.9.9 3.4M3 13.8l3.4.9-.9 3.4M21 10.2l-3.4-.9.9-3.4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    ];

    return $icons[$name] ?? '';
}

add_action('wp', static function (): void {
    if (is_admin() || wp_doing_ajax() || is_feed() || !ug_ny20_active()) {
        return;
    }
    $id = is_singular() ? (int) get_queried_object_id() : 0;
    if ($id && in_array($id, UG_NY20_SKIP, true)) {
        return;
    }
    ug_enqueue_style('assets/css/blocks/promo_ny20.css');
    ug_enqueue_script('assets/js/blocks/promo_ny20.js', [], ['in_footer' => true, 'strategy' => 'defer']);
    add_action('wp_footer', 'ug_ny20_print_popup', 6);
});

function ug_ny20_print_popup(): void
{
    $until = UG_NY20_UNTIL . 'T23:59:59+07:00';
    $arrow = ug_ny20_icon('arrow');
    $close = ug_ny20_icon('close');

    $flakes = '';
    foreach ([[6, 18, 0], [18, 12, 3], [31, 22, 1.5], [47, 14, 4.5], [63, 20, 2], [76, 11, 5.5], [88, 17, 1]] as [$left, $size, $delay]) {
        $flakes .= '<span class="ug-ny20__flake" style="left:' . $left . '%;width:' . $size . 'px;height:' . $size . 'px;animation-delay:-' . $delay . 's">' . ug_ny20_icon('flake') . '</span>';
    }

    $bulbs = str_repeat('<span class="ug-ny20__bulb"></span>', 14);

    $offers = '';
    foreach (ug_ny20_offers() as $o) {
        $icon = ug_ny20_icon($o['icon']);
        $offers .= <<<EOT
            <a class="ug-ny20__offer" href="{$o['link']}" data-ny20-link>
                <span class="ug-ny20__offer-top">
                    <span class="ug-ny20__offer-icon">$icon</span>
                    <span class="ug-ny20__offer-badge">&minus;20%</span>
                </span>
                <span class="ug-ny20__offer-title">{$o['title']}</span>
                <span class="ug-ny20__offer-price"><b>{$o['price']}</b> <s>{$o['old']}</s></span>
                <span class="ug-ny20__offer-text">{$o['text']}</span>
                <span class="ug-ny20__offer-more">Подробнее об&nbsp;акции $arrow</span>
            </a>
            EOT;
    }

    echo <<<EOT
        <dialog class="ug-ny20" data-ny20-popup data-until="$until" data-delay="6000" tabindex="-1" aria-labelledby="ug-ny20-title" aria-describedby="ug-ny20-lead">
            <div class="ug-ny20__card">
                <div class="ug-ny20__head">
                    <div class="ug-ny20__snow" aria-hidden="true">$flakes</div>
                    <button type="button" class="ug-ny20__close" data-ny20-close aria-label="Закрыть">$close</button>
                    <p class="ug-ny20__kicker">Новогодние акции</p>
                    <h2 class="ug-ny20__title" id="ug-ny20-title">Зафиксируйте скидку 20% до&nbsp;конца 2026&nbsp;года</h2>
                    <p class="ug-ny20__lead" id="ug-ny20-lead">Оплатите услугу до&nbsp;31&nbsp;декабря&nbsp;— и&nbsp;цена со&nbsp;скидкой останется за&nbsp;вами.</p>
                </div>
                <div class="ug-ny20__garland" aria-hidden="true">$bulbs</div>
                <div class="ug-ny20__offers">
                    $offers
                </div>
                <p class="ug-ny20__note">Скидки действуют при оплате услуги до&nbsp;31.12.2026 включительно.</p>
            </div>
        </dialog>
        EOT;
}
