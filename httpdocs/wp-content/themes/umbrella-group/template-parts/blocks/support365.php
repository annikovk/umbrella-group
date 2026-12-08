<?php
/**
 * «Корпоративная поддержка 365» — inc/support365.php.
 *
 * $args: id, title, note («входит в стоимость…»), lead, modal_lead,
 * checks / extras — [[key, icon, title, short, what, why, accent], …],
 * cta_text, cta_link. Тексты приходят неэкранированными.
 */

defined('ABSPATH') || exit;

$id     = (string) $args['id'];
$e      = 'ug_s365_e';
$checks = (array) $args['checks'];
$extras = (array) $args['extras'];
$cta    = '<a class="s365-btn" href="' . esc_attr((string) $args['cta_link']) . '">' . $e((string) $args['cta_text']) . '</a>';
$note   = '<p class="s365-note"><span class="s365-note__icon">' . ug_s365_icon('check', 18) . '</span><span>' . $e((string) $args['note']) . '</span></p>';

/** Пункты проверок для отчёта: «юридический адрес, сведения о директоре, …». */
$report_items = implode(', ', array_map(
    static fn(array $it): string => $e(mb_strtolower(mb_substr($it['title'], 0, 1)) . mb_substr($it['title'], 1)),
    $checks
));
$report_items = str_replace(['роскомнадзор', 'егрюл', 'оквэд'], ['Роскомнадзор', 'ЕГРЮЛ', 'ОКВЭД'], $report_items);

/** Акцент под услугу: короткая подпись до двоеточия («После регистрации:») — жирным. */
$accent = static function (string $text) use ($e): string {
    if (preg_match('/^([^:.!?]{3,40}):\s+(.+)$/su', $text, $m)) {
        return '<b>' . $e($m[1]) . ':</b> ' . $e($m[2]);
    }
    return $e($text);
};

/** Пункт модалки: что проверяем, чем грозит пропуск, акцент под услугу. */
$detail = static function (array $it, string $why_label) use ($e, $accent): string {
    return '<li class="s365-detail"><span class="s365-icon">' . ug_s365_icon($it['icon']) . '</span><div class="s365-detail__body">'
        . '<h4 class="s365-detail__title">' . $e($it['title']) . '</h4>'
        . '<p class="s365-detail__what">' . $e($it['what']) . '</p>'
        . '<p class="s365-detail__why"><b>' . $e($why_label) . '</b> ' . $e($it['why']) . '</p>'
        . ($it['accent'] !== '' ? '<p class="s365-detail__accent">' . $accent($it['accent']) . '</p>' : '')
        . '</div></li>';
};
?>
<section class="s365" id="<?= esc_attr($id) ?>" aria-labelledby="<?= esc_attr($id) ?>-title" data-s365>
    <div class="s365__inner">
        <div class="s365-card">
            <div class="s365-card__head">
                <h2 class="s365-title" id="<?= esc_attr($id) ?>-title"><?= $e((string) $args['title']) ?></h2>
                <?= $note ?>
                <p class="s365-lead"><?= $e((string) $args['lead']) ?></p>
                <ul class="s365-facts">
                    <li><b>12</b><span>месяцев на&nbsp;контроле</span></li>
                    <li><b>4</b><span>проверки&nbsp;— раз в&nbsp;квартал</span></li>
                    <li><b>4</b><span>отчёта за&nbsp;год&nbsp;— по&nbsp;итогам каждой</span></li>
                </ul>
                <div class="s365-report">
                    <span class="s365-report__icon"><?= ug_s365_icon('report', 26) ?></span>
                    <div>
                        <p class="s365-report__title">Отчёт каждый квартал</p>
                        <p class="s365-report__text">После каждой проверки присылаем вам отчёт: что проверили, что в&nbsp;порядке и&nbsp;что нужно сделать — с&nbsp;конкретными сроками. Вы&nbsp;всегда знаете, в&nbsp;каком состоянии ваша компания.</p>
                    </div>
                </div>
            </div>
            <div class="s365-card__body">
<?php if ($checks) : ?>
                <h3 class="s365-sub">Что проверяем раз в&nbsp;квартал</h3>
                <ul class="s365-checks">
<?php foreach ($checks as $it) : ?>
                    <li class="s365-check"><span class="s365-icon"><?= ug_s365_icon($it['icon']) ?></span><div><p class="s365-check__title"><?= $e($it['title']) ?></p><p class="s365-check__text"><?= $e($it['short']) ?></p></div></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
<?php if ($extras) : ?>
                <h3 class="s365-sub">И&nbsp;дополнительно</h3>
                <ul class="s365-extras">
<?php foreach ($extras as $it) : ?>
                    <li class="s365-extra"><span class="s365-icon s365-icon--sm"><?= ug_s365_icon($it['icon'], 20) ?></span><div><p class="s365-check__title"><?= $e($it['title']) ?></p><p class="s365-check__text"><?= $e($it['short']) ?></p></div></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
            </div>
            <div class="s365-actions">
                <button type="button" class="s365-btn s365-btn--ghost" data-s365-open aria-haspopup="dialog" aria-controls="<?= esc_attr($id) ?>-modal">Подробнее о&nbsp;поддержке</button>
                <?= $cta ?>
            </div>
        </div>
    </div>

    <dialog class="s365-modal" id="<?= esc_attr($id) ?>-modal" aria-labelledby="<?= esc_attr($id) ?>-modal-title" data-s365-modal>
        <div class="s365-modal__box" tabindex="-1" autofocus>
            <button type="button" class="s365-modal__close" data-s365-close aria-label="Закрыть"><?= ug_s365_icon('close', 22) ?></button>
            <header class="s365-modal__head">
                <p class="s365-modal__title" id="<?= esc_attr($id) ?>-modal-title"><?= $e((string) $args['title']) ?></p>
                <?= $note ?>
                <p class="s365-modal__lead"><?= $e((string) $args['modal_lead']) ?></p>
            </header>

            <h3 class="s365-modal__sub">Как это работает</h3>
            <ol class="s365-steps">
                <li><span class="s365-steps__num">1</span><div><p class="s365-steps__title">Ставим компанию на&nbsp;контроль</p><p>Сразу после оказания услуги и&nbsp;на&nbsp;12&nbsp;месяцев. Доплачивать за&nbsp;это ничего не&nbsp;нужно.</p></div></li>
                <li><span class="s365-steps__num">2</span><div><p class="s365-steps__title">Проверяем раз в&nbsp;квартал</p><p>Четыре проверки за&nbsp;год: выписка ЕГРЮЛ, отметки о&nbsp;недостоверности, реестр операторов персональных данных.</p></div></li>
                <li><span class="s365-steps__num">3</span><div><p class="s365-steps__title">Присылаем отчёт</p><p>После каждой проверки — сами, запрашивать не&nbsp;нужно: что в&nbsp;порядке, что сделать и&nbsp;к&nbsp;какому сроку.</p></div></li>
            </ol>

<?php if ($checks) : ?>
            <h3 class="s365-modal__sub">Что проверяем и&nbsp;зачем</h3>
            <ul class="s365-details">
<?php foreach ($checks as $it) { echo $detail($it, 'Чем грозит пропуск:'); } ?>
            </ul>
<?php endif; ?>

<?php if ($extras) : ?>
            <h3 class="s365-modal__sub">Что делаем дополнительно</h3>
            <ul class="s365-details">
<?php foreach ($extras as $it) { echo $detail($it, 'Зачем:'); } ?>
            </ul>
<?php endif; ?>

            <h3 class="s365-modal__sub">Отчёт каждый квартал</h3>
            <div class="s365-report s365-report--modal">
                <span class="s365-report__icon"><?= ug_s365_icon('report', 26) ?></span>
                <div>
                    <p class="s365-report__text">Четыре раза за&nbsp;год присылаем вам отчёт — результат проверки, а&nbsp;не&nbsp;просто «всё хорошо». В&nbsp;нём:</p>
                    <ul class="s365-report__list">
<?php if ($report_items !== '') : ?>
                        <li><b>Статус по&nbsp;каждому пункту</b> — <?= $report_items ?>: в&nbsp;порядке или нужно действие.</li>
<?php endif; ?>
                        <li><b>Что сделать и&nbsp;к&nbsp;какому сроку</b> — если что&#8209;то требует внимания.</li>
                        <li><b>Что впереди</b> — ближайшие сроки на&nbsp;следующий квартал: годовое собрание, дивиденды и&nbsp;другие события, к&nbsp;которым стоит подготовиться.</li>
                    </ul>
                </div>
            </div>

            <h3 class="s365-modal__sub">Что вы получаете</h3>
            <ul class="s365-gets">
                <li><?= ug_s365_icon('cal', 22) ?><span>Четыре проверки за&nbsp;12&nbsp;месяцев — без напоминаний с&nbsp;вашей стороны</span></li>
                <li><?= ug_s365_icon('report', 22) ?><span>Четыре отчёта за&nbsp;год&nbsp;— по&nbsp;итогам каждой проверки, со&nbsp;статусом и&nbsp;сроками</span></li>
                <li><?= ug_s365_icon('bell', 22) ?><span>Предупреждения заранее — до&nbsp;срока, а&nbsp;не&nbsp;после штрафа</span></li>
            </ul>

            <footer class="s365-modal__foot">
                <?= $note ?>
                <?= $cta ?>
            </footer>
        </div>
    </dialog>
</section>
