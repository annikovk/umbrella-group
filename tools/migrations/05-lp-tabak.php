<?php
/**
 * Лендинг «Табачная лицензия»: форма CF7, страница /licenziya-tabak/ (шаблон
 * page-lp-tabak.php, noindex в AIOSEO). Запуск — как 04: wp eval-file - < файл.
 * Сначала файлы темы. Повторный запуск обновляет форму и страницу, не плодит их.
 * Получатели писем — как у формы 9967 на странице услуги; тексты ответов — из 31425.
 */
if (!is_file(get_stylesheet_directory() . '/page-lp-tabak.php')) {
    WP_CLI::error('Нет шаблона page-lp-tabak.php — сначала файлы темы');
}
$title = 'Лендинг: табачная лицензия';
$old   = get_posts(['post_type' => 'wpcf7_contact_form', 'title' => $title, 'numberposts' => 1, 'fields' => 'ids']);
$form  = $old ? WPCF7_ContactForm::get_instance($old[0]) : WPCF7_ContactForm::get_template(['title' => $title]);
$src   = WPCF7_ContactForm::get_instance(9967);
$msg   = WPCF7_ContactForm::get_instance(31425);
if (!$src || !$msg) {
    WP_CLI::error('Нет формы 9967 или 31425');
}
$body = "Телефон: [lp-tel]\nТочка / количество: [lp-place]\nРасчёт на странице: [lp-calc]\nПроверка точки: [lp-check]\n\nИсточник: [omatraffic]\nEXPID: [omacid]\nIP: [_remote_ip]\n\nФорма заполнена на странице: [_url]";
$mail = [];
foreach (['mail', 'mail_2'] as $k) {
    $mail[$k] = array_merge($src->prop($k), ['subject' => '[taxlab.ru] Табачная лицензия (лендинг): [lp-tel]', 'body' => $body, 'use_html' => false, 'exclude_blank' => false, 'attachments' => '']);
}
$form->set_title($title);
$form->set_properties([
    'form' => '<label class="f"><span>Телефон</span>[tel* lp-tel autocomplete:tel maxlength:30 placeholder "+7 (___) ___-__-__"]</label>' . "\n"
        . '<label class="f"><span>Адрес точки или их количество</span>[text lp-place maxlength:300 placeholder "Необязательно"]</label>' . "\n"
        . '[submit class:btn "Получить консультацию"]' . "\n"
        . '<div class="ag">[acceptance lp-agree] Даю <a href="/soglasie/" target="_blank">согласие на обработку персональных данных</a> и соглашаюсь с <a href="/politika-konfidentsialnosti/" target="_blank">политикой обработки</a>[/acceptance]</div>' . "\n"
        . '<div hidden>[hidden lp-calc][hidden lp-check][omatraffic]</div>',
    'mail' => $mail['mail'], 'mail_2' => $mail['mail_2'], 'messages' => $msg->prop('messages'),
    'additional_settings' => "flamingo_subject: \"[Лендинг табак] [lp-tel]\"\nacceptance_as_validation: on",
]);
$fid = $form->save();

$page = get_page_by_path('licenziya-tabak');
$pid  = wp_insert_post(['ID' => $page ? $page->ID : 0, 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'licenziya-tabak', 'post_title' => 'Лицензия на торговлю табаком и вейпами', 'post_content' => '', 'comment_status' => 'closed', 'page_template' => 'page-lp-tabak.php'], true);
if (is_wp_error($pid)) {
    WP_CLI::error($pid->get_error_message());
}
$seo = AIOSEO\Plugin\Common\Models\Post::getPost($pid);
$seo->post_id = $pid;
$seo->title = 'Лицензия на торговлю табаком и вейпами в Новосибирске — от 10 000 ₽';
$seo->description = 'С 1 марта 2027 года без лицензии торговать табаком и вейпами нельзя. Проверим точку, подготовим и подадим документы. +7 (383) 373-17-17.';
$seo->robots_default = false;
$seo->robots_noindex = true;
$seo->save();
WP_CLI::success("форма $fid, страница $pid " . get_permalink($pid) . ', получателей: ' . count(explode(',', $mail['mail']['recipient'])) . ' / ' . count(explode(',', $mail['mail_2']['recipient'])) . ', письмо 2: ' . var_export($mail['mail_2']['active'], true));
