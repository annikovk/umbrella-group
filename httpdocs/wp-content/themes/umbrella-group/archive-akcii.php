<?php
/**
 * Архив акций /akcii/ — «Акции и специальные предложения»: направления слева,
 * карточки акций справа, плашка «Уточните условия» внизу. Данные карточек и
 * подключение CSS/JS — inc/akcii-list.php. Шапка и подвал — общие.
 *
 * Без JS видны все акции в порядке «по сроку окончания»; поиск, фильтр по
 * направлению и сортировка — assets/js/pages/akcii.js.
 *
 * Кнопки «Задать вопрос» и «Связаться с нами» открывают форму заявки из шапки
 * (#header-contact-form-lightbox), телефон — тот же, что в шапке (.contacts-text —
 * под подмену номера GTM).
 */

global $wp_query;

$uga_cards = ug_akcii_cards($wp_query->posts);
// по сроку окончания, при равном сроке — свежие первыми (как сортирует JS)
usort($uga_cards, static fn($a, $b) => strcmp($a['end'], $b['end']) ?: strcmp($b['date'], $a['date']));
$uga_branches = ug_akcii_branches($uga_cards);

$uga_arrow = '<span class="uga-arr" aria-hidden="true">→</span>';
$uga_cal = '<svg class="uga-card__cal" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><rect x="3.5" y="5" width="17" height="15.5" rx="2"/><path d="M3.5 10h17M8 3v4M16 3v4"/></svg>';
$uga_tel = '<svg class="uga-cta__ic" width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1l-2.3 2.2Z"/></svg>';

get_header(); ?>

<div id="content" class="content-area page-wrapper uga-page" role="main">
    <div class="uga" id="uga">
        <script>document.getElementById('uga').classList.add('is-js');</script>

        <section class="uga-hero">
            <div class="uga__inner">
                <div class="uga-crumbs breadcrumbs">
                    <a href="<?php echo esc_url(home_url('/')); ?>">Главная</a>
                    <span class="uga-crumbs__sep">/</span>
                    <span>Акции</span>
                </div>
                <header class="uga-head">
                    <div class="uga-head__text">
                        <h1 class="uga-head__title">Акции и специальные предложения</h1>
                        <p class="uga-head__lead">Выберите направление и предложение для вашей задачи</p>
                    </div>
                    <form class="uga-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
                        <label class="screen-reader-text" for="uga-q">Найти акцию</label>
                        <input class="uga-search__input" id="uga-q" type="search" name="s" placeholder="Найти акцию" autocomplete="off">
                        <span class="uga-search__ic" aria-hidden="true"></span>
                        <button class="uga-search__clear" type="button" aria-label="Очистить поиск" hidden></button>
                    </form>
                </header>
            </div>
        </section>

        <div class="uga__inner uga-layout">
            <aside class="uga-side">
                <nav class="uga-nav" aria-label="Направления">
                    <h2 class="uga-nav__title">Направления</h2>
                    <ul class="uga-nav__list">
                        <li><button type="button" class="uga-nav__item is-active" data-branch="" aria-pressed="true">Все акции</button></li>
                        <?php foreach ($uga_branches as $b) : ?>
                        <li><button type="button" class="uga-nav__item" data-branch="<?php echo esc_attr($b); ?>" aria-pressed="false"><?php echo esc_html($b); ?></button></li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
                <div class="uga-help">
                    <p class="uga-help__text">Не нашли подходящее предложение?</p>
                    <a class="uga-help__link" href="#header-contact-form-lightbox">Задать вопрос<?php echo $uga_arrow; ?></a>
                </div>
            </aside>

            <div class="uga-main">
                <div class="uga-main__head">
                    <h2 class="uga-main__title">Действующие предложения</h2>
                    <label class="screen-reader-text" for="uga-sort">Сортировка</label>
                    <select class="uga-sort" id="uga-sort">
                        <option value="end">По сроку окончания ↓</option>
                        <option value="new">Сначала новые</option>
                        <option value="title">По названию</option>
                    </select>
                </div>

                <div class="uga-list" aria-live="polite">
                    <?php foreach ($uga_cards as $c) : ?>
                    <article class="uga-card<?php echo $c['image'] === '' ? ' uga-card--noimg' : ''; ?>"
                        data-branch="<?php echo esc_attr($c['branch']); ?>"
                        data-end="<?php echo esc_attr($c['end']); ?>"
                        data-date="<?php echo esc_attr($c['date']); ?>"
                        data-title="<?php echo esc_attr($c['title']); ?>"
                        data-search="<?php echo esc_attr(mb_strtolower($c['title'] . ' ' . $c['excerpt'] . ' ' . $c['branch'])); ?>">
                        <?php if ($c['image'] !== '') : ?>
                        <a class="uga-card__pic" href="<?php echo esc_url($c['url']); ?>" tabindex="-1" aria-hidden="true"><?php echo $c['image']; ?></a>
                        <?php endif; ?>
                        <div class="uga-card__body">
                            <?php if ($c['branch'] !== '') : ?>
                            <p class="uga-card__branch"><?php echo esc_html($c['branch']); ?></p>
                            <?php endif; ?>
                            <h3 class="uga-card__title"><a href="<?php echo esc_url($c['url']); ?>"><?php echo $c['title_html']; ?></a></h3>
                            <?php if ($c['excerpt'] !== '') : ?>
                            <p class="uga-card__text"><?php echo esc_html($c['excerpt']); ?></p>
                            <?php endif; ?>
                            <p class="uga-card__date"><?php echo $uga_cal; ?>До <?php echo esc_html($c['end_label']); ?></p>
                        </div>
                        <div class="uga-card__go">
                            <a class="uga-card__btn" href="<?php echo esc_url($c['url']); ?>" aria-label="Подробнее: <?php echo esc_attr($c['title']); ?>">Подробнее<?php echo $uga_arrow; ?></a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                    <p class="uga-empty"<?php echo $uga_cards ? ' hidden' : ''; ?>>Акций не найдено. <a href="#header-contact-form-lightbox">Задать вопрос</a></p>
                </div>

                <p class="uga-note">Выберите акцию, чтобы посмотреть условия и оставить заявку.</p>
            </div>
        </div>

        <div class="uga__inner">
            <section class="uga-cta">
                <div class="uga-cta__text">
                    <h2 class="uga-cta__title">Уточните условия для вашей компании</h2>
                    <p class="uga-cta__lead">Поможем понять, подходит ли предложение под вашу задачу.</p>
                </div>
                <div class="uga-cta__contacts">
                    <p class="uga-cta__tel contacts-text"><?php echo $uga_tel; ?><a href="tel:+73833731717">+7 (383) 373-17-17</a></p>
                    <a class="uga-cta__link" href="#header-contact-form-lightbox">Связаться с нами<?php echo $uga_arrow; ?></a>
                </div>
            </section>
        </div>
    </div>
</div>

<?php
do_action( 'flatsome_after_page' );
?>

<?php get_footer(); ?>
