<?php
/**
 * Акция «−20% на ликвидацию компании до конца 2026 года»
 * (/akcii/likvidaciya-skidka-20/): ликвидация ООО под ключ 36 000 ₽ вместо
 * 45 000 ₽ при оплате до 31.12.2026.
 *
 * Блоки страницы акции — по одному шорткоду, как у akciya_buh:
 *   [akciya_likv_hero]        первый экран: оффер, цена, таймер, кнопка
 *   [akciya_likv_reasons]     зачем закрывать сейчас + почему с нами, полоса со скидкой
 *   [akciya_likv_conditions]  условия акции и что оплачивается отдельно
 *   [akciya_likv_included]    что входит в ликвидацию под ключ
 *   [akciya_likv_timeline]    сроки и этапы процедуры, шаги работы с нами
 *   [akciya_likv_docs]        документы для ликвидации
 *   [akciya_likv_reviews ids="…"]  отзывы клиентов (записи client)
 *   [akciya_likv_faq]         частые вопросы
 *   [akciya_likv_cta]         финальный баннер с формой
 * Между ними в контенте — [cases branch="Ликвидация" ids="…"].
 *
 *   [likv20_promo]  плашка акции в контенте страниц ликвидации ООО
 *                   (page 1192 «Ликвидация ООО», 25110 «Ликвидация ООО
 *                   с нулевым балансом») — сразу после первого экрана.
 *
 * Факты — только со страницы «Ликвидация ООО» (page 1192) и прежней акции
 * 26953 (взносы за директора от 100 000 ₽ в год); 35+ лет и 55+
 * специалистов — [clients_hero]/[about_hero], как у akciya_buh.
 *
 * Все формы — CF7 9878 «Форма на боковой панели акции»
 * (umbrella_akcii_contact_form): письмо «Новая заявка со страницы акции»
 * с адресом страницы. Тексты формы — из полей записи акции; на страницах
 * услуг берутся у записи акции (ug_likv20_post()). Кнопки открывают ту же
 * форму в лайтбоксе #likv20-form-lightbox.
 *
 * Стили — akciya-buh.css (общие секции, FAQ, отзывы, баннер с формой) +
 * akciya-likv.css; плашка — promo-likv20.css. Таймер — akciya-likv.js.
 *
 * После UG_LIKV20_UNTIL (время сайта) плашка не выводится, акция пропадает из
 * списков (akcii_until = 2026-12-31, ug_akcii_is_active), таймер прячется
 * по data-until и в закэшированной странице.
 */

defined('ABSPATH') || exit;

const UG_LIKV20_UNTIL = '2026-12-31';                       // последний день акции, включительно
const UG_LIKV20_SLUG = 'likvidaciya-skidka-20';            // запись акции (akcii)
const UG_LIKV20_PRICE_OLD = '45&nbsp;000';
const UG_LIKV20_PRICE_NEW = '36&nbsp;000';
const UG_LIKV20_SAVING = '9&nbsp;000';

/** Акция ещё идёт (дата по часовому поясу сайта). */
function ug_likv20_active(): bool
{
    return wp_date('Y-m-d') <= UG_LIKV20_UNTIL;
}

/** Конец акции для JS: 31.12.2026 23:59:59 по Новосибирску. */
function ug_likv20_until_attr(): string
{
    return UG_LIKV20_UNTIL . 'T23:59:59+07:00';
}

/** Запись акции (по слагу: ID на проде и в локальной копии разные). */
function ug_likv20_post(): ?WP_Post
{
    $post = get_page_by_path(UG_LIKV20_SLUG, OBJECT, 'akcii');
    return $post instanceof WP_Post && $post->post_status === 'publish' ? $post : null;
}

/** Таймер обратного отсчёта (дни, часы, минуты, секунды), заполняет akciya-likv.js. */
function ug_likv20_timer(string $mod = ''): string
{
    $until = ug_likv20_until_attr();
    $cls = 'ug-likv-timer' . ($mod !== '' ? ' ug-likv-timer--' . $mod : '');
    $cell = static fn(string $unit, string $label): string =>
        '<span class="ug-likv-timer__cell"><b data-likv-timer-' . $unit . '>00</b><span>' . $label . '</span></span>';

    return '<div class="' . $cls . '" data-likv-timer data-until="' . esc_attr($until) . '">'
        . '<span class="ug-likv-timer__label">До конца акции</span>'
        . '<span class="ug-likv-timer__cells">'
        . $cell('d', 'дней') . $cell('h', 'часов') . $cell('m', 'минут') . $cell('s', 'секунд')
        . '</span></div>';
}

/**
 * Лайтбокс с формой акции. Печатается один раз за страницу; форму с текстами
 * записи акции берёт umbrella_akcii_contact_form().
 */
function ug_likv20_lightbox(?int $post_id = null): string
{
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;
    if (!$post_id) {
        $post = ug_likv20_post();
        $post_id = $post ? (int) $post->ID : 0;
    }
    if (!$post_id) {
        return '';
    }
    $form = umbrella_akcii_contact_form($post_id);
    return do_shortcode('[lightbox id="likv20-form-lightbox" width="400px" padding="0px"]<div class="akciya-likv-lightbox">' . $form . '</div>[/lightbox]');
}

function ug_likv20_assets(): void
{
    ug_enqueue_script('assets/js/blocks/akciya-likv.js', [], ['in_footer' => true, 'strategy' => 'defer']);
}

class akciya_likv
{
    private const CSS_BASE = 'assets/css/blocks/akciya-buh.css';
    private const CSS = 'assets/css/blocks/akciya-likv.css';
    private const FORM = '#likv20-form-lightbox';

    private static function styles(): void
    {
        ug_enqueue_style(self::CSS_BASE);
        ug_enqueue_style(self::CSS, [ug_style_handle(self::CSS_BASE)]);
        ug_enqueue_style('assets/css/blocks/promo-likv20.css'); // таймер и форма в лайтбоксе
    }

    private static function arrow(string $color = 'currentColor'): string
    {
        return '<svg width="22" height="10" viewBox="0 0 22 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M1 5h19M16 1l4 4-4 4" stroke="' . $color . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    }

    /** Кнопка-ссылка на лайтбокс с формой акции. */
    private static function form_link(string $class, string $text): string
    {
        return '<a class="' . $class . '" href="' . self::FORM . '">' . $text . ' ' . self::arrow() . '</a>';
    }

    private static function icons(): array
    {
        $svg = static fn(string $path): string => '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' . $path . '</svg>';
        return [
            'percent' => $svg('<path d="M18.5 5.5 5.5 18.5"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>'),
            'calendar' => $svg('<rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/><path d="m9.2 15 1.9 1.9 3.8-3.8"/>'),
            'building' => $svg('<path d="M4.5 20.5V5a1.5 1.5 0 0 1 1.5-1.5h8A1.5 1.5 0 0 1 15.5 5v15.5"/><path d="M15.5 9.5H18a1.5 1.5 0 0 1 1.5 1.5v9.5"/><path d="M3 20.5h18M8 7.5h1M11 7.5h1M8 11h1M11 11h1M8 14.5h1M11 14.5h1"/>'),
            'wallet' => $svg('<path d="M4 7.5A2.5 2.5 0 0 1 6.5 5h11A1.5 1.5 0 0 1 19 6.5V8"/><rect x="4" y="8" width="16.5" height="11.5" rx="2"/><path d="M16 13.75h.01" stroke-width="2.4"/>'),
            'alert' => $svg('<path d="M12 4 2.8 19.5h18.4L12 4Z"/><path d="M12 10v4.2"/><path d="M12 16.9h.01" stroke-width="2.2"/>'),
            'ban' => $svg('<circle cx="12" cy="12" r="8.5"/><path d="m6 6 12 12"/>'),
            'scale' => $svg('<path d="M12 4v16M7 20h10M5 7h14"/><path d="m5 7-2.5 6a3 3 0 0 0 5 0L5 7ZM19 7l-2.5 6a3 3 0 0 0 5 0L19 7Z"/>'),
            'walk' => $svg('<path d="M14 3.5h-7A1.5 1.5 0 0 0 5.5 5v14A1.5 1.5 0 0 0 7 20.5h10a1.5 1.5 0 0 0 1.5-1.5V8L14 3.5Z"/><path d="M13.8 3.8V8.2h4.4"/><path d="m9 14.5 2 2 4-4"/>'),
            'cloud' => $svg('<path d="M7 18.5a4.5 4.5 0 0 1-.6-8.96A6 6 0 0 1 18 9a4.75 4.75 0 0 1-.5 9.5H7Z"/><path d="m9.5 13.5 2 2 3.5-3.5"/>'),
            'price' => $svg('<path d="M3.5 12.6V4.5a1 1 0 0 1 1-1h8.1a1 1 0 0 1 .7.3l7.4 7.4a1 1 0 0 1 0 1.4l-8.1 8.1a1 1 0 0 1-1.4 0l-7.4-7.4a1 1 0 0 1-.3-.7Z"/><circle cx="8" cy="8" r="1.4"/>'),
            'flag' => $svg('<path d="M5 21V4"/><path d="M5 4.5h11l-2 4 2 4H5"/>'),
            'team' => $svg('<circle cx="9" cy="8" r="3.2"/><path d="M3 19.5c.5-3.2 2.9-5.2 6-5.2s5.5 2 6 5.2"/><path d="M15.5 4.9a3.2 3.2 0 0 1 0 6.2M17.5 14.6c1.9.6 3.2 2.3 3.5 4.9"/>'),
            'map' => $svg('<path d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0 1 13 0c0 5.4-6.5 11-6.5 11Z"/><circle cx="12" cy="10" r="2.4"/>'),
        ];
    }

    /** Цена со скидкой: зачёркнутая 45 000, новая 36 000, экономия, срок оплаты. */
    private static function price_card(): string
    {
        $old = UG_LIKV20_PRICE_OLD;
        $new = UG_LIKV20_PRICE_NEW;
        $saving = UG_LIKV20_SAVING;
        $timer = ug_likv20_timer('hero');
        return <<<EOT
            <div class="akciya-likv-price">
                <p class="akciya-likv-price__label">Ликвидация ООО под&nbsp;ключ</p>
                <div class="akciya-likv-price__row">
                    <s class="akciya-likv-price__old">$old&nbsp;₽</s>
                    <span class="akciya-likv-price__badge">&minus;20%</span>
                </div>
                <p class="akciya-likv-price__new">$new&nbsp;₽</p>
                <p class="akciya-likv-price__saving">Экономия $saving&nbsp;₽</p>
                <p class="akciya-likv-price__until">при оплате до&nbsp;31.12.2026</p>
                $timer
            </div>
            EOT;
    }

    /**
     * Первый экран: бейдж, h1 (шаблон акции его не печатает —
     * umbrella_akciya_has_own_hero), лид, кнопки, карточка цены с таймером,
     * факты. На телефоне сразу под ним — форма (колонка с формой там внизу).
     */
    public function render_hero(): string
    {
        self::styles();
        ug_likv20_assets();

        $button = self::form_link('akciya-buh-hero__button', 'Получить скидку 20%');
        $price = self::price_card();

        $facts = '';
        foreach ([
            ['35+', 'лет работаем<br>с&nbsp;бизнесом'],
            ['55+', 'специалистов<br>в&nbsp;штате'],
            ['0&nbsp;₽', 'госпошлины&nbsp;— подаём<br>документы электронно'],
            ['от&nbsp;3,5', 'месяцев&nbsp;— минимальный<br>срок по&nbsp;закону'],
        ] as [$num, $label]) {
            $facts .= '<li class="akciya-buh-hero__fact"><b>' . $num . '</b><span>' . $label . '</span></li>';
        }

        $form = umbrella_akcii_contact_form();
        $lightbox = ug_likv20_lightbox((int) get_the_ID());

        return <<<EOT
            <section class="akciya-buh-hero akciya-likv-hero">
                <div class="akciya-buh-hero__main">
                    <div class="akciya-buh-hero__text">
                        <div class="akciya-buh-hero__badge">Акция до&nbsp;31.12.2026</div>
                        <h1 class="akciya-buh-hero__title">Ликвидация ООО под&nbsp;ключ<span class="akciya-buh-hero__title-accent">&minus;20% до&nbsp;конца 2026&nbsp;года</span></h1>
                        <p class="akciya-buh-hero__lead">Закроем компанию без вашего участия: вы&nbsp;не&nbsp;ходите в&nbsp;налоговую и&nbsp;к&nbsp;нотариусу&nbsp;— документы, публикации, ликвидационный баланс и&nbsp;лист записи ЕГРЮЛ берёт на&nbsp;себя ГК&nbsp;Umbrella&nbsp;Group. При оплате до&nbsp;31&nbsp;декабря&nbsp;— 36&nbsp;000&nbsp;₽ вместо 45&nbsp;000&nbsp;₽.</p>
                        <div class="akciya-buh-hero__actions">
                            $button
                            <a class="akciya-buh-hero__more" href="#usloviya-akcii">Условия акции</a>
                        </div>
                    </div>
                    <div class="akciya-likv-hero__aside">$price</div>
                </div>
                <ul class="akciya-buh-hero__facts">$facts</ul>
                <div class="akciya-likv-hero__form">$form</div>
                $lightbox
            </section>
            EOT;
    }

    /** Зачем закрывать сейчас (риски) и почему с нами + красная полоса с кнопкой. */
    public function render_reasons(): string
    {
        self::styles();

        $risks = ug_render('akciya-section', [
            'block'  => 'akciya-likv-risks',
            'kicker' => 'Зачем закрывать сейчас',
            'title'  => 'Ненужная компания&nbsp;— это расходы и&nbsp;риски',
            'lead'   => 'Даже пустая фирма «про запас» продолжает стоить денег, а&nbsp;ошибки в&nbsp;процедуре ликвидации бьют по&nbsp;директору и&nbsp;учредителям.',
            'layout' => 'cards',
            'icons'  => self::icons(),
            'items'  => [
                [
                    'icon' => 'wallet',
                    'title' => 'От&nbsp;100&nbsp;000&nbsp;₽ в&nbsp;год за&nbsp;пустую фирму',
                    'text' => 'За&nbsp;директора теперь нужно платить страховые взносы&nbsp;— даже если компания нулевая или просто «про запас».',
                ],
                [
                    'icon' => 'alert',
                    'title' => 'Штраф до&nbsp;50&nbsp;000&nbsp;₽',
                    'text' => 'Нет уведомления на&nbsp;Федресурсе&nbsp;— штраф на&nbsp;должностное лицо от&nbsp;5&nbsp;000 до&nbsp;50&nbsp;000&nbsp;₽ и&nbsp;отказ в&nbsp;регистрации ликвидации.',
                ],
                [
                    'icon' => 'ban',
                    'title' => 'Дисквалификация на&nbsp;1–3 года',
                    'text' => 'За&nbsp;нарушения при закрытии ООО руководителя могут дисквалифицировать на&nbsp;срок от&nbsp;1 до&nbsp;3&nbsp;лет.',
                ],
                [
                    'icon' => 'scale',
                    'title' => 'Субсидиарная ответственность',
                    'text' => 'Ошибки ликвидатора грозят учредителям ответственностью по&nbsp;долгам компании, а&nbsp;при крупном ущербе&nbsp;— и&nbsp;уголовной.',
                ],
            ],
        ]);

        $why = ug_render('akciya-section', [
            'block'  => 'akciya-likv-why',
            'kicker' => 'Почему с&nbsp;нами проще',
            'title'  => 'Закрываем компанию за&nbsp;вас',
            'lead'   => 'Знаем все «подводные камни» процедуры и&nbsp;особенности работы с&nbsp;налоговыми органами Новосибирска.',
            'layout' => 'cards',
            'icons'  => self::icons(),
            'items'  => [
                [
                    'icon' => 'walk',
                    'title' => 'Без походов в&nbsp;налоговую и&nbsp;к&nbsp;нотариусу',
                    'text' => 'Вы&nbsp;не&nbsp;ходите в&nbsp;налоговую и&nbsp;к&nbsp;нотариусу&nbsp;— всё делаем&nbsp;мы. Документы заверяем электронной подписью.',
                ],
                [
                    'icon' => 'cloud',
                    'title' => 'Без госпошлины 800&nbsp;₽',
                    'text' => 'Подаём документы в&nbsp;электронном виде: госпошлина не&nbsp;взимается, нотариальных расходов нет.',
                ],
                [
                    'icon' => 'price',
                    'title' => 'Цена известна заранее',
                    'text' => '36&nbsp;000&nbsp;₽ за&nbsp;полный комплекс работ. Что оплачивается отдельно, говорим сразу&nbsp;— никаких сюрпризов в&nbsp;конце.',
                ],
                [
                    'icon' => 'flag',
                    'title' => 'До&nbsp;листа записи ЕГРЮЛ',
                    'text' => 'Ведём процедуру и&nbsp;контролируем сроки до&nbsp;полного исключения компании из&nbsp;ЕГРЮЛ.',
                ],
                [
                    'icon' => 'team',
                    'title' => 'Юрист, бухгалтер и&nbsp;аудитор',
                    'text' => 'Консультируем по&nbsp;всем вопросам ликвидации, готовим ликвидационную отчётность, оцениваем налоговые риски.',
                ],
                [
                    'icon' => 'calendar',
                    'title' => '35+ лет с&nbsp;бизнесом',
                    'text' => 'ГК&nbsp;Umbrella&nbsp;Group работает с&nbsp;1990&nbsp;года: 55+ специалистов в&nbsp;штате, юристы по&nbsp;корпоративному праву.',
                ],
            ],
        ]);

        return $risks . $why . self::saving_strip('Закройте ООО без лишних расходов', 'Получить скидку 20%');
    }

    /** Красная полоса со скидкой и кнопкой на форму (стили akciya-buh-saving). */
    private static function saving_strip(string $title, string $button_text): string
    {
        $percent = '<svg width="36" height="36" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M22 8 8 22" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><circle cx="9.5" cy="9.5" r="2.8" stroke="currentColor" stroke-width="1.8"/><circle cx="20.5" cy="20.5" r="2.8" stroke="currentColor" stroke-width="1.8"/></svg>';
        $button = self::form_link('akciya-buh-saving__button', $button_text);
        $new = UG_LIKV20_PRICE_NEW;
        $old = UG_LIKV20_PRICE_OLD;
        return <<<EOT
            <div class="akciya-buh-saving akciya-likv-saving">
                <div class="akciya-buh-saving__icon">$percent</div>
                <div class="akciya-buh-saving__text">
                    <p class="akciya-buh-saving__title">$title&nbsp;— <span class="akciya-buh-saving__sum">$new&nbsp;₽</span> <s class="akciya-likv-saving__old">$old&nbsp;₽</s></p>
                    <p class="akciya-buh-saving__caption">скидка 20% при оплате до&nbsp;<b>31&nbsp;декабря</b> 2026&nbsp;года</p>
                </div>
                $button
            </div>
            EOT;
    }

    /** Условия акции — три карточки и сноска о том, что оплачивается отдельно. */
    public function render_conditions(): string
    {
        self::styles();

        return '<span id="usloviya-akcii" class="akciya-buh-anchor"></span>' . ug_render('akciya-section', [
            'block'  => 'akciya-buh-conditions',
            'kicker' => 'Условия акции',
            'title'  => 'Как получить скидку 20%',
            'lead'   => 'Оплатите ликвидацию до&nbsp;конца года&nbsp;— и&nbsp;закроете компанию на&nbsp;9&nbsp;000&nbsp;₽ дешевле.',
            'layout' => 'cards',
            'icons'  => self::icons(),
            'items'  => [
                [
                    'icon' => 'percent',
                    'title' => '36&nbsp;000&nbsp;₽ вместо 45&nbsp;000&nbsp;₽',
                    'text' => 'Скидка 20% на&nbsp;ликвидацию ООО под ключ&nbsp;— от&nbsp;решения о&nbsp;ликвидации до&nbsp;листа записи ЕГРЮЛ.',
                ],
                [
                    'icon' => 'calendar',
                    'title' => 'Оплата до&nbsp;31.12.2026',
                    'text' => 'Цена со&nbsp;скидкой действует при оплате услуги до&nbsp;31&nbsp;декабря 2026&nbsp;года включительно.',
                ],
                [
                    'icon' => 'building',
                    'title' => 'Для ООО',
                    'text' => 'Акция распространяется на&nbsp;услугу «Ликвидация ООО под ключ».',
                ],
            ],
            'after'  => '<p class="akciya-buh-conditions__note">Отдельно оплачиваются: публикация в&nbsp;«Вестнике государственной регистрации»&nbsp;— от&nbsp;4&nbsp;500&nbsp;₽, размещение на&nbsp;Федресурсе&nbsp;— 1&nbsp;000&nbsp;₽, подготовка и&nbsp;сдача ликвидационной отчётности (при необходимости). Госпошлину 800&nbsp;₽ платить не&nbsp;нужно&nbsp;— подаём документы электронно.</p>',
        ]);
    }

    /** Что входит в ликвидацию под ключ (список с 1192) и что ещё можем взять на себя. */
    public function render_included(): string
    {
        self::styles();

        $check = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>';
        $li = static fn(array $items): string => implode('', array_map(
            static fn(string $t): string => '<li><span class="akciya-likv-list__icon">' . $check . '</span><span>' . $t . '</span></li>',
            $items
        ));

        $included = $li([
            'Подготовка решения о&nbsp;прекращении деятельности ООО и&nbsp;назначении ликвидатора',
            'Уведомление ИФНС о&nbsp;начале процедуры закрытия',
            'Подготовка публикации в&nbsp;журнале «Вестник государственной регистрации»*',
            'Подготовка и&nbsp;размещение обязательного уведомления на&nbsp;Федресурсе*',
            'Промежуточный и&nbsp;окончательный ликвидационный баланс',
            'Подача документов в&nbsp;регистрирующий орган',
            'Получение листа записи ЕГРЮЛ о&nbsp;закрытии ООО',
        ]);
        $extra = $li([
            'Консультации юриста, аудитора и&nbsp;бухгалтера',
            'Консультации по&nbsp;трудовому законодательству',
            'Восстановление отчётности и&nbsp;бухгалтерского учёта',
            'Оценка налоговых рисков и&nbsp;сопровождение в&nbsp;налоговой',
            'Выведение имущества юрлица',
            'Защита интересов организации в&nbsp;суде',
        ]);

        return <<<EOT
            <section class="akciya-likv-included">
                <p class="akciya-buh-audience__kicker">Что вы&nbsp;получаете</p>
                <h2 class="akciya-buh-audience__title">Что входит в&nbsp;ликвидацию под&nbsp;ключ</h2>
                <div class="akciya-likv-included__grid">
                    <div class="akciya-likv-included__col akciya-likv-included__col--main">
                        <p class="akciya-likv-included__col-title">В&nbsp;стоимость 36&nbsp;000&nbsp;₽ входит</p>
                        <ul class="akciya-likv-list">$included</ul>
                        <p class="akciya-likv-included__note">* Сами публикации оплачиваются отдельно: «Вестник»&nbsp;— от&nbsp;4&nbsp;500&nbsp;₽, Федресурс&nbsp;— 1&nbsp;000&nbsp;₽.</p>
                    </div>
                    <div class="akciya-likv-included__col">
                        <p class="akciya-likv-included__col-title">Если понадобится, поможем и&nbsp;с&nbsp;этим</p>
                        <ul class="akciya-likv-list akciya-likv-list--muted">$extra</ul>
                    </div>
                </div>
            </section>
            EOT;
    }

    /** Сроки по закону, этапы процедуры и шаги работы с нами. */
    public function render_timeline(): string
    {
        self::styles();

        $terms = '';
        foreach ([
            ['от&nbsp;3,5 мес.', 'минимальный срок закрытия ООО'],
            ['от&nbsp;2 мес.', 'даётся кредиторам на&nbsp;требования после публикации в&nbsp;«Вестнике»'],
            ['до&nbsp;1&nbsp;года', 'максимальный срок по&nbsp;закону; продление&nbsp;— только по&nbsp;решению суда, не&nbsp;больше 6&nbsp;месяцев'],
        ] as [$num, $text]) {
            $terms .= '<li class="akciya-likv-terms__item"><b>' . $num . '</b><span>' . $text . '</span></li>';
        }

        $stages = ug_render('akciya-section', [
            'block'  => 'akciya-likv-stages',
            'kicker' => 'Сроки и&nbsp;этапы',
            'title'  => 'Как проходит ликвидация ООО',
            'lead'   => null,
            'layout' => 'numbered',
            'items'  => [
                ['title' => 'Решение о&nbsp;ликвидации', 'text' => 'Общее собрание участников утверждает решение о&nbsp;прекращении деятельности и&nbsp;назначает ликвидатора.'],
                ['title' => 'Уведомления в&nbsp;ИФНС и&nbsp;на&nbsp;Федресурсе', 'text' => 'Налоговую уведомляем не&nbsp;позднее 3&nbsp;дней после решения, Федресурс&nbsp;— в&nbsp;течение 3&nbsp;рабочих дней.'],
                ['title' => 'Публикация в&nbsp;«Вестнике»', 'text' => 'После неё кредиторам даётся не&nbsp;меньше 2&nbsp;месяцев на&nbsp;предъявление требований.'],
                ['title' => 'Промежуточный баланс и&nbsp;расчёты', 'text' => 'Составляем промежуточный ликвидационный баланс и&nbsp;рассчитываемся с&nbsp;кредиторами. Если активов на&nbsp;долги не&nbsp;хватает, закрыть ООО можно только через банкротство.'],
                ['title' => 'Ликвидационный баланс и&nbsp;подача', 'text' => 'Утверждаем ликвидационный баланс и&nbsp;подаём документы в&nbsp;налоговую&nbsp;— электронно, без госпошлины.'],
                ['title' => 'Лист записи ЕГРЮЛ', 'text' => 'Получаем лист записи о&nbsp;ликвидации&nbsp;— компания исключена из&nbsp;реестра.'],
            ],
        ]);

        $arrow = '<svg width="18" height="10" viewBox="0 0 18 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M1 5h15M12 1l4 4-4 4" stroke="#ec1c23" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $steps = ug_render('akciya-section', [
            'block'  => 'akciya-buh-steps',
            'kicker' => 'Как это работает',
            'title'  => 'Как воспользоваться акцией',
            'lead'   => 'От&nbsp;заявки до&nbsp;документов о&nbsp;ликвидации&nbsp;— четыре шага.',
            'head'   => 'head-row',
            'layout' => 'steps',
            'arrow'  => $arrow,
            'items'  => [
                ['title' => 'Оставьте заявку', 'text' => 'Позвоните или оставьте номер на&nbsp;сайте&nbsp;— юрист по&nbsp;корпоративному праву свяжется с&nbsp;вами.'],
                ['title' => 'Проверим документы', 'text' => 'Бесплатно консультируем и&nbsp;проводим первичную проверку документов компании.'],
                ['title' => 'Договор и&nbsp;оплата до&nbsp;31.12', 'text' => 'Заключаем договор и&nbsp;фиксируем цену со&nbsp;скидкой&nbsp;— 36&nbsp;000&nbsp;₽ при оплате до&nbsp;31.12.2026.'],
                ['title' => 'Закрываем компанию', 'text' => 'Проводим все этапы и&nbsp;передаём вам документы о&nbsp;ликвидации ООО.'],
            ],
        ]);

        return <<<EOT
            <section class="akciya-likv-timeline">
                $stages
                <ul class="akciya-likv-terms">$terms</ul>
            </section>
            $steps
            EOT . self::saving_strip('Ликвидация ООО под ключ', 'Оставить заявку');
    }

    /** Документы для ликвидации (с 1192). */
    public function render_docs(): string
    {
        self::styles();

        $doc = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3.5H7A1.5 1.5 0 0 0 5.5 5v14A1.5 1.5 0 0 0 7 20.5h10a1.5 1.5 0 0 0 1.5-1.5V8L14 3.5Z"/><path d="M13.8 3.8V8.2h4.4M9 13h6M9 16.5h4"/></svg>';
        $li = static fn(array $items): string => implode('', array_map(
            static fn(string $t): string => '<li><span class="akciya-likv-list__icon">' . $doc . '</span><span>' . $t . '</span></li>',
            $items
        ));
        $main = $li([
            'Свидетельство о&nbsp;регистрации ООО (присвоение ОГРН)',
            'Свидетельство о&nbsp;постановке на&nbsp;налоговый учёт по&nbsp;месту нахождения',
            'Устав ООО в&nbsp;последней редакции',
            'Решение или протокол о&nbsp;назначении директора',
            'Копии паспортов участников и&nbsp;ликвидатора',
            'Телефон и&nbsp;email для налогового органа',
        ]);
        $legal = $li([
            'Скан паспорта генерального директора',
            'Копия свидетельства о&nbsp;постановке на&nbsp;налоговый учёт юрлица-участника',
            'Копия свидетельства о&nbsp;государственной регистрации юрлица-участника',
        ]);
        $button = self::form_link('akciya-likv-docs__button', 'Отправить заявку');

        return <<<EOT
            <section class="akciya-likv-docs">
                <p class="akciya-buh-audience__kicker">Что подготовить</p>
                <h2 class="akciya-buh-audience__title">Документы для ликвидации ООО</h2>
                <div class="akciya-likv-included__grid">
                    <div class="akciya-likv-included__col">
                        <p class="akciya-likv-included__col-title">При любом способе ликвидации</p>
                        <ul class="akciya-likv-list">$main</ul>
                    </div>
                    <div class="akciya-likv-included__col">
                        <p class="akciya-likv-included__col-title">Если среди участников есть юрлицо&nbsp;— ещё</p>
                        <ul class="akciya-likv-list">$legal</ul>
                        <p class="akciya-likv-docs__note">Не&nbsp;уверены, всё&nbsp;ли на&nbsp;руках? Юрист проверит документы на&nbsp;первой консультации и&nbsp;подскажет, что делать.</p>
                        $button
                    </div>
                </div>
            </section>
            EOT;
    }

    /** Отзывы клиентов по ликвидации — карточки со страницы «Клиенты», как у akciya_buh. */
    public function render_reviews($atts): string
    {
        $atts = shortcode_atts(['ids' => ''], $atts, 'akciya_likv_reviews');
        $ids = array_values(array_filter(array_map('intval', explode(',', (string) $atts['ids']))));
        if (!$ids || !function_exists('ug_client_tiles_card')) {
            return '';
        }

        $cards = '';
        $dialogs = '';
        foreach ($ids as $id) {
            $post = get_post($id);
            if (!$post || $post->post_type !== 'client' || $post->post_status !== 'publish') {
                continue;
            }
            [$card, $dialog] = ug_client_tiles_card($post, [], ug_client_tiles_services($post));
            $cards .= $card;
            $dialogs .= $dialog;
        }
        if ($cards === '') {
            return '';
        }

        self::styles();
        ug_enqueue_style('assets/css/blocks/client_tiles.css');
        ug_enqueue_script('assets/js/blocks/cases_tabs.js');
        ug_enqueue_script('assets/js/blocks/client_tiles.js', [ug_style_handle('assets/js/blocks/cases_tabs.js')]);

        $url = esc_url(home_url('/about/clients/'));
        $arrow = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4.5 12h15M14 6.5l5.5 5.5-5.5 5.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
        $zoom = $dialogs !== '' ? ug_client_review_zoom() : '';

        return <<<EOT
            <section class="akciya-buh-reviews akciya-likv-reviews">
                <div class="akciya-buh-reviews__head">
                    <div>
                        <h2 class="akciya-buh-reviews__title">Отзывы клиентов</h2>
                        <p class="akciya-buh-reviews__lead">Компании, которые закрыли ООО вместе с&nbsp;нами. Нажмите на&nbsp;карточку, чтобы прочитать отзыв и&nbsp;благодарственное письмо.</p>
                    </div>
                    <a class="akciya-buh-reviews__all" href="$url">Все клиенты$arrow</a>
                </div>
                <div class="client-tiles__grid akciya-buh-reviews__grid">$cards</div>
                $dialogs
                $zoom
            </section>
            EOT;
    }

    /** Частые вопросы — <details>, стили akciya-buh-faq. */
    public function render_faq(): string
    {
        self::styles();

        $faq = [
            ['Кто может воспользоваться акцией?', 'Все, кто закрывает ООО и&nbsp;оплатит ликвидацию под ключ до&nbsp;31&nbsp;декабря 2026&nbsp;года.'],
            ['Что будет, если оплатить после 31&nbsp;декабря?', 'Скидка действует только при оплате до&nbsp;31.12.2026 включительно. С&nbsp;1&nbsp;января ликвидация ООО&nbsp;— по&nbsp;обычной цене, от&nbsp;45&nbsp;000&nbsp;₽.'],
            ['Что входит в&nbsp;36&nbsp;000&nbsp;₽, а&nbsp;что оплачивается отдельно?', 'В&nbsp;цену входит полное сопровождение: решение о&nbsp;ликвидации, уведомление ИФНС, подготовка публикаций в&nbsp;«Вестнике» и&nbsp;на&nbsp;Федресурсе, промежуточный и&nbsp;окончательный ликвидационный баланс, подача документов и&nbsp;получение листа записи ЕГРЮЛ. Отдельно оплачиваются сама публикация в&nbsp;«Вестнике» (от&nbsp;4&nbsp;500&nbsp;₽), размещение на&nbsp;Федресурсе (1&nbsp;000&nbsp;₽) и&nbsp;при необходимости ликвидационная отчётность.'],
            ['Сколько времени занимает ликвидация ООО?', 'Минимальный срок&nbsp;— 3,5&nbsp;месяца: после публикации в&nbsp;«Вестнике» кредиторам даётся 2&nbsp;месяца на&nbsp;предъявление требований. Максимальный срок по&nbsp;закону&nbsp;— 1&nbsp;год. Мы&nbsp;контролируем все сроки и&nbsp;сопровождаем процедуру до&nbsp;полного исключения организации из&nbsp;ЕГРЮЛ.'],
            ['Нужно ли платить госпошлину?', 'При подаче документов на&nbsp;бумаге госпошлина&nbsp;— 800&nbsp;₽. Мы&nbsp;подаём документы на&nbsp;ликвидацию в&nbsp;электронном виде, поэтому госпошлины и&nbsp;нотариальных расходов нет.'],
            ['Какие отчёты сдавать при ликвидации ООО?', 'Во&nbsp;время ликвидации компания продолжает сдавать всю обязательную отчётность. Для завершения процедуры в&nbsp;налоговую и&nbsp;внебюджетные фонды сдаётся отчётность по&nbsp;системе налогообложения, в&nbsp;том числе ликвидационный баланс; его же&nbsp;подают в&nbsp;регистрирующий орган. Можем взять подготовку и&nbsp;сдачу отчётности на&nbsp;себя.'],
            ['Что если денег компании не&nbsp;хватает на&nbsp;долги?', 'Если активов ООО недостаточно для расчёта с&nbsp;кредиторами, закрыть компанию можно только через процедуру банкротства. Юрист оценит ситуацию на&nbsp;консультации.'],
        ];

        $items = '';
        foreach ($faq as $i => [$q, $a]) {
            $open = $i === 0 ? ' open' : '';
            $items .= '<details class="akciya-buh-faq__item"' . $open . '><summary class="akciya-buh-faq__question">' . $q . '</summary>'
                . '<p class="akciya-buh-faq__answer">' . $a . '</p></details>';
        }

        return <<<EOT
            <section class="akciya-buh-faq">
                <p class="akciya-buh-faq__kicker">Вопросы и&nbsp;ответы</p>
                <h2 class="akciya-buh-faq__title">Частые вопросы о&nbsp;ликвидации и&nbsp;акции</h2>
                <div class="akciya-buh-faq__items">$items</div>
            </section>
            EOT;
    }

    /** Финальный баннер с формой акции (CF7 9878), стили akciya-buh-cta. */
    public function render_cta(): string
    {
        self::styles();

        $form = umbrella_akcii_contact_form();
        $image = esc_url(home_url('/wp-content/themes/umbrella-group/assets/img/cases-cta-office.jpg'));
        $timer = ug_likv20_timer('dark');

        return <<<EOT
            <section class="akciya-buh-cta akciya-likv-cta">
                <div class="akciya-buh-cta__image"><img src="$image" alt="" loading="lazy" decoding="async"></div>
                <div class="akciya-buh-cta__text">
                    <p class="akciya-buh-cta__eyebrow">Закроем компанию за&nbsp;вас</p>
                    <h2 class="akciya-buh-cta__title">Ликвидация ООО за&nbsp;36&nbsp;000&nbsp;₽ вместо 45&nbsp;000&nbsp;₽</h2>
                    <p class="akciya-buh-cta__desc">Оставьте номер&nbsp;— юрист по&nbsp;корпоративному праву свяжется с&nbsp;вами, ответит на&nbsp;вопросы и&nbsp;проверит документы. Скидка 20% при оплате до&nbsp;31.12.2026.</p>
                    $timer
                </div>
                <div class="akciya-buh-cta__form">$form</div>
            </section>
            EOT;
    }
}

foreach (['hero', 'reasons', 'conditions', 'included', 'timeline', 'docs', 'reviews', 'faq', 'cta'] as $akciya_likv_block) {
    add_shortcode('akciya_likv_' . $akciya_likv_block, static fn($atts) => (new akciya_likv())->{'render_' . $akciya_likv_block}($atts));
}
unset($akciya_likv_block);

/* ── плашка [likv20_promo] на страницах ликвидации ООО ──────────────────── */

add_shortcode('likv20_promo', static function (): string {
    if (!ug_likv20_active()) {
        return '';
    }
    $post = ug_likv20_post();
    if (!$post) {
        return '';
    }
    ug_enqueue_style('assets/css/blocks/promo-likv20.css');
    ug_likv20_assets();

    $until = esc_attr(ug_likv20_until_attr());
    $landing = esc_url(get_permalink($post));
    $old = UG_LIKV20_PRICE_OLD;
    $new = UG_LIKV20_PRICE_NEW;
    $saving = UG_LIKV20_SAVING;
    $timer = ug_likv20_timer('promo');
    $lightbox = ug_likv20_lightbox((int) $post->ID);
    $arrow = '<svg width="22" height="10" viewBox="0 0 22 10" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><path d="M1 5h19M16 1l4 4-4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    return <<<EOT
        <section class="ug-likv20" data-likv20-block data-until="$until" aria-labelledby="ug-likv20-title">
            <div class="ug-likv20__inner">
                <div class="ug-likv20__card">
                    <div class="ug-likv20__text">
                        <p class="ug-likv20__kicker">Акция до&nbsp;31&nbsp;декабря 2026</p>
                        <h2 class="ug-likv20__title" id="ug-likv20-title"><span class="ug-likv20__accent">&minus;20%</span> на&nbsp;ликвидацию ООО под&nbsp;ключ</h2>
                        <p class="ug-likv20__lead">Пустая фирма теперь стоит от&nbsp;100&nbsp;000&nbsp;₽ в&nbsp;год взносов за&nbsp;директора. Закроем её&nbsp;без вашего участия&nbsp;— при оплате до&nbsp;31.12.2026.</p>
                        <div class="ug-likv20__actions">
                            <a href="#likv20-form-lightbox" class="ug-likv20__button">Получить скидку 20% $arrow</a>
                            <a href="$landing" class="ug-likv20__more">Подробнее об&nbsp;акции</a>
                        </div>
                    </div>
                    <div class="ug-likv20__price">
                        <p class="ug-likv20__price-row"><s>$old&nbsp;₽</s><span class="ug-likv20__badge">&minus;20%</span></p>
                        <p class="ug-likv20__price-new">$new&nbsp;₽</p>
                        <p class="ug-likv20__saving">экономия $saving&nbsp;₽</p>
                        $timer
                    </div>
                </div>
            </div>
            $lightbox
        </section>
        EOT;
});
