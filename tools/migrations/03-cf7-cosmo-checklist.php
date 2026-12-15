<?php
/**
 * CF7-форма «Чек-лист для косметологов (конференция)» — лид-магнит
 * «Самопроверка косметолога», поп-ап #checklist-cosmo (inc/leadmagnet.php).
 *
 * Здесь всё, из чего форма состоит: разметка, письмо, сообщения. Адресаты,
 * отправитель и доп. заголовки обоих писем (mail и mail_2) копируются при
 * запуске из медицинской формы «Чек-листы для клиник (конференция)» — заявки
 * идут туда же, а почтовых адресов сотрудников в публичном репо нет.
 *
 * Запуск (wp-cli, код со STDIN — на сервер файл класть не нужно):
 *
 *   стенд: docker exec -i -u www-data taxlab-local-web-1 \
 *            wp --path=/var/www/vhosts/taxlab.ru/httpdocs eval-file - [dry-run] \
 *            < tools/migrations/03-cf7-cosmo-checklist.php
 *   прод:  ssh annikov.com 'sudo -u taxlabru /opt/plesk/php/8.3/bin/php /usr/local/bin/wp \
 *            --path=/var/www/vhosts/taxlab.ru/httpdocs eval-file - [dry-run]' \
 *            < tools/migrations/03-cf7-cosmo-checklist.php
 *
 * Повторный запуск не плодит формы: форма с тем же заголовком обновляется.
 * dry-run — ничего не писать, показать, что получится.
 *
 * Условная логика формы (контакты обязательны только при «консультации»,
 * без контактов письмо не уходит) — в коде темы, inc/leadmagnet.php: поэтому
 * поля здесь без звёздочки CF7, а согласие — optional. Тексты вариантов в
 * радио должны совпадать с UG_COSMO_MODE_* оттуда.
 */


if (!class_exists('WPCF7_ContactForm')) {
    WP_CLI::error('Contact Form 7 не активен');
}

$dry = in_array('dry-run', (array) ($args ?? []), true);

const COSMO_TITLE = 'Чек-лист для косметологов (конференция)';
const COSMO_MED_TITLE = 'Чек-листы для клиник (конференция)';

$form = <<<'CF7'
<div class="ug-lm-mode">[radio cosmo-mode use_label_element default:1 "Хочу получить консультацию специалиста" "Хочу просто скачать чек-лист"]</div>
<div class="ug-lm-contacts">
<div class="ug-lm-fld"><label><span class="ug-lm-fld__l">Имя <i>*</i></span>[text your-name autocomplete:name placeholder "Как к вам обращаться"]</label></div>
<div class="ug-lm-fld"><label><span class="ug-lm-fld__l">Телефон <i>*</i></span>[mask tel-cosmo "+_ (___) ___-__-__" "+7 (XXX) XXX-XX-XX"]</label></div>
<div class="ug-lm-fld"><label><span class="ug-lm-fld__l">Кабинет или клиника</span>[text clinic-name autocomplete:organization placeholder "Необязательно"]</label></div>
<div class="ug-lm-fld"><label><span class="ug-lm-fld__l">Email</span>[email your-email autocomplete:email placeholder "Необязательно"]</label></div>
<div class="ug-lm-legal cf7-legal-notice">
    [acceptance acceptance-cosmo optional class:chekbox_style] Нажимая на галочку, вы даёте <a href="/soglasie/">Согласие на обработку персональных данных</a> и соглашаетесь с <a href="/politika-konfidentsialnosti/">Политикой обработки персональных данных</a>.
</div>
</div>
<div class="ug-lm-go ug-lm-go--consult">[submit "Получить чек-лист"]</div>
<div class="ug-lm-go ug-lm-go--download">[ug_checklist_link cosmo]</div>
<div hidden>[omatraffic] [omacid]</div>
CF7;

$subject = '[Конференция] Косметологи — чек-лист + консультация';
$body = <<<'MAIL'
Косметологи — чек-лист + консультация (конференция).
Человек получил чек-лист «Самопроверка косметолога» и просит консультацию специалиста.

Имя: [your-name]
Телефон: [tel-cosmo]
Кабинет или клиника: [clinic-name]
Email: [your-email]
Источник: [omatraffic]
EXPID: [omacid]

IP: [_remote_ip]
--
Это сообщение отправлено со страницы [_url]
MAIL;

// Медицинская форма — источник адресатов.
$med = get_posts([
    'post_type' => 'wpcf7_contact_form', 'title' => COSMO_MED_TITLE, 'post_status' => 'publish',
    'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'suppress_filters' => true,
]);
if (!$med) {
    WP_CLI::error('Нет формы «' . COSMO_MED_TITLE . '» — не откуда взять адресатов');
}
$medForm = WPCF7_ContactForm::get_instance((int) $med[0]);

$mails = [];
foreach (['mail', 'mail_2'] as $key) {
    $src = (array) $medForm->prop($key);
    $mails[$key] = array_merge($src, [
        'subject'       => $subject,
        'body'          => $body,
        'attachments'   => '',
        'use_html'      => false,
        'exclude_blank' => false,
    ]);
}

$messages = (array) $medForm->prop('messages');
$messages['mail_sent_ok'] = 'Спасибо! Чек-лист готов к скачиванию.';

// Заголовок Flamingo переписывает тема по варианту; это — на случай без темы.
// acceptance_as_validation — CF7 не включает/выключает кнопку по галочке сам:
// это делает leadmagnet.js только в варианте «консультация».
$additional = "flamingo_subject: \"[Конференция] Косметологи — [your-name]\"\nacceptance_as_validation: on";

$existing = get_posts([
    'post_type' => 'wpcf7_contact_form', 'title' => COSMO_TITLE, 'post_status' => 'any',
    'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'ASC', 'fields' => 'ids', 'suppress_filters' => true,
]);

WP_CLI::log(($existing ? 'Обновляю форму ' . $existing[0] : 'Создаю форму') . ' «' . COSMO_TITLE . '»');
WP_CLI::log('Адресаты mail (как у формы ' . $med[0] . '): ' . ($mails['mail']['recipient'] ?? ''));
WP_CLI::log('mail_2: ' . (!empty($mails['mail_2']['active']) ? 'включено' : 'выключено'));
if ($dry) {
    WP_CLI::log("--- форма ---\n" . $form . "\n--- тема ---\n" . $subject . "\n--- письмо ---\n" . $body);
    WP_CLI::success('dry-run: ничего не записано');
    return;
}

$cf = $existing ? WPCF7_ContactForm::get_instance((int) $existing[0]) : WPCF7_ContactForm::get_template();
$cf->set_title(COSMO_TITLE);
$cf->set_locale($medForm->locale() ?: 'ru_RU');
$cf->set_properties([
    'form'                => $form,
    'mail'                => $mails['mail'],
    'mail_2'              => $mails['mail_2'],
    'messages'            => $messages,
    'additional_settings' => $additional,
]);
$id = $cf->save();
if (!$id) {
    WP_CLI::error('Форма не сохранилась');
}
wp_update_post(['ID' => (int) $id, 'post_status' => 'publish']);
WP_CLI::success('Форма ' . $id . ' «' . COSMO_TITLE . '» сохранена');
