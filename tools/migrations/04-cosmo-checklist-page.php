<?php
/**
 * Поп-ап «Самопроверка косметолога» — на страницу медлицензии.
 *
 * Дописывает [ug_cosmo_checklist_form] в конец post_content страницы 28362
 * «Лицензия на медицинскую деятельность»: QR-код косметологов ведёт на
 * /services/licensing/litsenziya-na-meditsinskuyu-deyatelnost/?checklist=cosmo&utm_campaign=cosmo-conf-2026
 *
 * Страницу 1220 (товарный знак) не трогает: [ug_checklists_form] там печатает
 * только медицинский поп-ап — косметологов он выводит лишь с cosmo="1"
 * (inc/leadmagnet.php), так что ?checklist=1 на 1220 работает как раньше, а
 * ?checklist=cosmo там ничего не открывает. Скрипт только проверяет это.
 *
 * Порядок выкладки: сначала файлы темы (inc/leadmagnet.php, leadmagnet.js/.css,
 * PDF) и форма CF7 (03-cf7-cosmo-checklist.php), сверка md5, и только потом
 * этот скрипт — иначе на странице будет виден голый шорткод. Скрипт сам
 * отказывается работать, если шорткода или формы ещё нет.
 *
 * Запуск (wp-cli, код со STDIN):
 *
 *   стенд: docker exec -i -u www-data taxlab-local-web-1 \
 *            wp --path=/var/www/vhosts/taxlab.ru/httpdocs eval-file - [dry-run] [backup=/путь] \
 *            < tools/migrations/04-cosmo-checklist-page.php
 *   прод:  ssh annikov.com 'sudo -u taxlabru /opt/plesk/php/8.3/bin/php /usr/local/bin/wp \
 *            --path=/var/www/vhosts/taxlab.ru/httpdocs eval-file - [dry-run] [backup=/путь]' \
 *            < tools/migrations/04-cosmo-checklist-page.php
 *
 *   dry-run         — ничего не писать, показать, что изменится;
 *   backup=<dir>    — куда сохранить старый post_content (по умолчанию
 *                     <tmp>/taxlab-cosmo-page-<дата>); пишется и в dry-run.
 *   revert=<файл>   — вернуть post_content страницы 28362 из бэкапа.
 *
 * Повторный запуск ничего не меняет: шорткод уже на месте. Ревизия WP тоже
 * сохраняется (wp_update_post), откат возможен и из админки.
 */

const COSMO_PAGE = 28362;
const COSMO_SC = '[ug_cosmo_checklist_form]';
const MED_PAGE = 1220;

$dry = false;
$backup = trailingslashit(get_temp_dir()) . 'taxlab-cosmo-page-' . gmdate('Ymd-His');
$revert = '';
foreach ((array) ($args ?? []) as $a) {
    if ($a === 'dry-run') {
        $dry = true;
    } elseif (strpos($a, 'backup=') === 0) {
        $backup = rtrim(substr($a, 7), '/');
    } elseif (strpos($a, 'revert=') === 0) {
        $revert = substr($a, 7);
    }
}

$page = get_post(COSMO_PAGE);
if (!$page || $page->post_type !== 'page') {
    WP_CLI::error('Нет страницы ' . COSMO_PAGE);
}

if ($revert !== '') {
    $old = is_readable($revert) ? file_get_contents($revert) : false;
    if ($old === false || $old === '') {
        WP_CLI::error('Не прочитать бэкап ' . $revert);
    }
    if ($dry) {
        WP_CLI::success('dry-run: вернул бы ' . strlen($old) . ' байт в страницу ' . COSMO_PAGE);
        return;
    }
    $r = wp_update_post(['ID' => COSMO_PAGE, 'post_content' => wp_slash($old)], true);
    is_wp_error($r) ? WP_CLI::error($r->get_error_message()) : WP_CLI::success('Страница ' . COSMO_PAGE . ' восстановлена из ' . $revert);
    return;
}

// Код темы и форма должны быть на месте до правки контента.
if (!shortcode_exists('ug_cosmo_checklist_form') || !function_exists('ug_cosmo_form_id')) {
    WP_CLI::error('Шорткода ug_cosmo_checklist_form нет — сначала выложи inc/leadmagnet.php');
}
if (!ug_cosmo_form_id()) {
    WP_CLI::error('Нет формы «Чек-лист для косметологов (конференция)» — сначала 03-cf7-cosmo-checklist.php');
}

// 1220: только проверка.
$med = (string) get_post_field('post_content', MED_PAGE);
if (preg_match('/\[ug_checklists_form([^\]]*)\]/', $med, $m)) {
    $cosmoThere = preg_match('/cosmo=["\']?1/', $m[1]) === 1;
    WP_CLI::log('Страница ' . MED_PAGE . ': ' . $m[0] . ($cosmoThere ? ' — ВНИМАНИЕ: печатает и косметологов' : ' — только медицинский поп-ап, не трогаю'));
} else {
    WP_CLI::warning('На странице ' . MED_PAGE . ' нет [ug_checklists_form] — медицинский поп-ап не выводится');
}

$content = (string) $page->post_content;
if (strpos($content, 'ug_cosmo_checklist_form') !== false) {
    WP_CLI::success('Страница ' . COSMO_PAGE . ': шорткод уже стоит, ничего не меняю');
    return;
}

wp_mkdir_p($backup);
$file = $backup . '/page-' . COSMO_PAGE . '-post_content.txt';
if (file_put_contents($file, $content) === false) {
    WP_CLI::error('Не записать бэкап ' . $file);
}
WP_CLI::log('Бэкап: ' . $file . ' (' . strlen($content) . ' байт, md5 ' . md5($content) . ')');

$new = rtrim($content) . "\n\n" . COSMO_SC . "\n";
WP_CLI::log('Страница ' . COSMO_PAGE . ' «' . $page->post_title . '»: + ' . COSMO_SC . ' в конце');
if ($dry) {
    WP_CLI::success('dry-run: ничего не записано');
    return;
}
$r = wp_update_post(['ID' => COSMO_PAGE, 'post_content' => wp_slash($new)], true);
if (is_wp_error($r)) {
    WP_CLI::error($r->get_error_message());
}
WP_CLI::success('Готово. Откат: eval-file - revert=' . $file . ' . Не забудь сбросить кэш WP Rocket/Redis.');
