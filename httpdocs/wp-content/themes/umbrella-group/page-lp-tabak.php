<?php
/**
 * Template Name: Лендинг — табачная лицензия
 *
 * Страница под рекламу: своя шапка без меню, свои стили. Стили темы и Flatsome
 * из вывода wp_head()/wp_footer() вырезаются (ug_lp_clean), счётчики, GTM,
 * reCAPTCHA, атрибуция заявок и cookie-плашка остаются. От поиска закрыта
 * (AIOSEO noindex), в sitemap не входит. Форма CF7 — по заголовку: ID на
 * стенде и проде разные (tools/migrations/05-lp-tabak.php).
 * Телефоны — в .contacts-text: по этому классу GTM подменяет номер.
 *
 * @package flatsome
 */

defined('ABSPATH') || exit;

const UG_LP_STYLES = ['ug-fonts-css', 'ug-cookie-notice-css'];

/** Убрать чужие <link rel=stylesheet> и <style>, оставить UG_LP_STYLES. */
function ug_lp_clean(string $html): string
{
    $html = (string) preg_replace('~<style\b[^>]*>.*?</style>~is', '', $html);
    return (string) preg_replace_callback('~<link\b[^>]*rel=["\']stylesheet["\'][^>]*>~i', static function (array $m): string {
        return preg_match('~id=["\']([^"\']+)["\']~', $m[0], $id) && in_array($id[1], UG_LP_STYLES, true) ? $m[0] : '';
    }, $html);
}

$ug_lp_forms = get_posts(['post_type' => 'wpcf7_contact_form', 'title' => 'Лендинг: табачная лицензия', 'numberposts' => 1, 'fields' => 'ids']);
$ug_lp_form  = $ug_lp_forms ? do_shortcode('[contact-form-7 id="' . (int) $ug_lp_forms[0] . '"]') : '<p>Позвоните нам: +7 (383) 373-17-17</p>';

remove_action('wp_footer', 'flatsome_mobile_menu', 7);
remove_action('wp_footer', 'umbrella_upsell_template');
remove_action('wp_footer', 'flatsome_body_overlay');
remove_action('wp_footer', 'ug_ny20_print_popup', 6);

$ug_lp_css = 'assets/css/pages/lp-tabak.css';
$ug_lp_js  = 'assets/js/pages/lp-tabak.js';
ob_start();
wp_head();
$ug_lp_head = ug_lp_clean((string) ob_get_clean());
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<link rel="icon" href="/favicon.ico" type="image/x-icon">
<?php echo $ug_lp_head; ?>
<link rel="stylesheet" id="ug-lp-tabak-css" href="<?php echo esc_url(get_theme_file_uri($ug_lp_css) . '?ver=' . ug_asset_ver($ug_lp_css)); ?>">
<?php get_template_part('template-parts/analytics', null, ['part' => 'head', 'variant' => 'default']); ?>
</head>
<body class="ug-lp">
<?php get_template_part('template-parts/analytics', null, ['part' => 'body', 'variant' => 'default']); ?>
<?php do_action('flatsome_after_body_open'); ?>
<header class="top"><div class="w"><img src="/wp-content/uploads/logo-3.png" width="1168" height="226" alt="Umbrella Group"><span class="contacts-text"><a class="tel" href="tel:+73833731717">+7 (383) 373-17-17<small>Новосибирск, 9:00–18:00</small></a></span></div></header>
<main>
<div class="hero"><div class="w"><div>
<h1>С 1 марта торговать табаком и вейпами <em>без лицензии нельзя</em></h1>
<p class="lead">Оформим лицензию для магазина, киоска или павильона в Новосибирске: проверим точку, подготовим и подадим документы. От 10 000 ₽.</p>
<div class="cd"><b id="d">67</b><span><span id="dw">дней</span> осталось<br>до 1 марта 2027 года</span></div>
<div class="act"><a class="btn" href="#check">Проверить мою точку</a><a class="l" href="#faq">Частые вопросы</a></div>
</div>
<div class="card"><h2>Сколько это стоит</h2>
<div class="f"><span>Торговых точек</span><div class="st"><button type="button" data-s="-1" aria-label="Меньше">−</button><output id="n">1</output><button type="button" data-s="1" aria-label="Больше">+</button></div></div>
<div class="f"><span>Срок лицензии, лет</span><div class="seg" id="y"><button type="button" aria-pressed="true">1</button><button type="button" aria-pressed="false">2</button><button type="button" aria-pressed="false">3</button><button type="button" aria-pressed="false">4</button><button type="button" aria-pressed="false">5</button></div></div>
<div class="sum"><div><span>Госпошлина</span><b id="g">20 000 ₽</b></div><div><span>Наша работа</span><b>от 10 000 ₽</b></div><small>Госпошлина — 20 000 ₽ за каждый год на каждую точку. Точную стоимость нашей работы назовём после бесплатной консультации.</small></div>
<a class="btn" href="#form">Получить точный расчёт</a></div>
</div></div>
<section id="check"><div class="w"><h2>Готова ли ваша точка к лицензии?</h2><div class="qz">
<fieldset class="q"><legend>Есть договор аренды или право собственности на помещение?</legend><div class="o"><label><input type="radio" name="a" value="0"><span>Да</span></label><label><input type="radio" name="a" value="Документы на помещение"><span>Нет</span></label><label><input type="radio" name="a" value="Документы на помещение"><span>Не уверен</span></label></div></fieldset>
<fieldset class="q"><legend>Есть задолженность по налогам?</legend><div class="o"><label><input type="radio" name="b" value="0"><span>Нет</span></label><label><input type="radio" name="b" value="Задолженность по налогам"><span>Да</span></label><label><input type="radio" name="b" value="Задолженность по налогам"><span>Не знаю</span></label></div></fieldset>
<fieldset class="q"><legend>Рядом есть школа, детский сад или колледж?</legend><div class="o"><label><input type="radio" name="c" value="0"><span>Нет</span></label><label><input type="radio" name="c" value="Расстояние до учебного заведения"><span>Да</span></label><label><input type="radio" name="c" value="Расстояние до учебного заведения"><span>Не знаю</span></label></div></fieldset>
<fieldset class="q"><legend>Вы зарегистрированы в системе маркировки?</legend><div class="o"><label><input type="radio" name="e" value="0"><span>Да</span></label><label><input type="radio" name="e" value="Регистрация в системе маркировки"><span>Нет</span></label><label><input type="radio" name="e" value="Регистрация в системе маркировки"><span>Не знаю</span></label></div></fieldset>
<div class="res" id="r" aria-live="polite" hidden></div>
<a class="btn" href="#form">Обсудить со специалистом</a></div></div></section>
<section class="g"><div class="w two"><div><h2>Что сделаем мы</h2><ul class="li"><li><h3>Проверим точку</h3><p>Оценим помещение и заранее скажем, что может стать причиной отказа.</p></li><li><h3>Подготовим документы</h3><p>Соберём полный пакет и заполним заявление.</p></li><li><h3>Подадим и доведём до решения</h3><p>Взаимодействуем с лицензирующим органом, отвечаем на вопросы, сопровождаем проверку.</p></li></ul></div>
<div><h2>Что нужно от вас</h2><ul class="li"><li><h3>Документы на помещение</h3><p>Выписка из ЕГРН или договор аренды.</p></li><li><h3>Справка об отсутствии налоговой задолженности</h3><p>Подскажем, как её получить.</p></li><li><h3>Оплата госпошлины</h3><p>Платёжное поручение за каждую точку.</p></li></ul></div></div></section>
<section class="net"><div class="w"><div><h2>Несколько магазинов?</h2><p>Лицензия нужна на каждую точку отдельно. Проверим всю сеть, составим очередь подачи и посчитаем стоимость на все адреса сразу.</p></div><a class="btn" href="#form">Рассчитать для сети</a></div></section>
<section><div class="w"><h2>Кто будет вести вашу лицензию</h2><div class="tm">
<article><img loading="lazy" src="/wp-content/uploads/Леонова-Александра-Сергеевна.png" alt=""><div><h3>Александра Леонова</h3><p>Подаёт документы, работает с госорганами и следит за сроками. Более 5 лет опыта.</p></div></article>
<article><img loading="lazy" src="/wp-content/uploads/Франк-Артём-Николаевич-1-1-1-576x800.png" alt=""><div><h3>Артём Франк</h3><p>Проверяет требования и находит риски до подачи. Более 5 лет опыта.</p></div></article></div></div></section>
<section class="g"><div class="w"><h2>Клиенты о нашей работе с лицензиями</h2><div class="rv">
<blockquote><p>Специалисты компании справились со своей работой — оперативно, профессионально, и по делу. Отвечали на любые наши вопросы, постоянно держали с нами связь и помогали во всех делах.</p><footer>И.С. Федорова, директор ООО «Аздент»<br>медицинская лицензия</footer></blockquote>
<blockquote><p>Очень порадовало, что специалисты не просто «подали бумажки», а сопровождали до самого получения лицензии (получили даже быстрее, чем рассчитывали).</p><footer>В.Н. Соболева, директор Клиники дерматологии<br>медицинская лицензия</footer></blockquote></div></div></section>
<section id="faq"><div class="w"><h2>Частые вопросы</h2>
<details open><summary>Можно ли торговать без лицензии до 1 марта?</summary><p>Да. Лицензии выдают с 1 октября 2026 года, до 1 марта 2027 года действует переходный период. После этой даты розничная торговля табачной и никотинсодержащей продукцией без лицензии запрещена.</p></details>
<details><summary>Сколько времени занимает оформление?</summary><p>От 10 рабочих дней, в зависимости от ситуации. Если по точке найдутся вопросы, понадобится время на их решение, поэтому лучше не ждать последних недель.</p></details>
<details><summary>Нужна ли отдельная лицензия на каждый магазин?</summary><p>Да, лицензия оформляется на каждый торговый объект отдельно. Госпошлина тоже платится за каждый.</p></details>
<details><summary>На какой срок выдают лицензию?</summary><p>До 5 лет. Можно оформить на меньший срок, например на год, и затем продлить.</p></details>
<details><summary>Лицензия нужна и ИП, и ООО?</summary><p>Да, и организациям, и индивидуальным предпринимателям, которые продают в розницу табак, никотинсодержащую продукцию и устройства для её потребления.</p></details></div></section>
<section class="g fin" id="form"><div class="w"><div><h2>Начните сейчас, чтобы успеть до 1 марта</h2><p class="t">Оставьте телефон. Специалист по лицензированию перезвонит в рабочее время, ответит на вопросы и назовёт стоимость. Консультация бесплатная.</p></div>
<div class="card" data-no-upsell><?php echo $ug_lp_form; ?></div></div></section>
</main>
<footer class="ft"><div class="w"><span>ГК Umbrella Group, Новосибирск. Оказываем услуги с 1990 года</span><span>Мы оформляем лицензии и не продаём табачную продукцию</span></div></footer>
<div class="bar"><a class="btn c" href="tel:+73833731717" data-call>Позвонить</a><a class="btn" href="#check">Проверить точку</a></div>
<?php
ob_start();
wp_footer();
echo ug_lp_clean((string) ob_get_clean());
?>
<script src="<?php echo esc_url(get_theme_file_uri($ug_lp_js) . '?ver=' . ug_asset_ver($ug_lp_js)); ?>" defer></script>
</body>
</html>
