<?php
/**
 * 24.12.2026, по решению Наташи: табачная лицензия «от 10 000» в /price/ (12),
 * «Ценах на лицензирование» (28114) и статье 30376; на странице услуги 30277 —
 * дата 1 марта на первом экране и без Ильчук (specialist 28717, декрет).
 * wp eval-file - backup=/путь < файл   (dry-run — только проверить)
 */
$dry = in_array('dry-run', $args ?? [], true);
$dir = '';
foreach ($args ?? [] as $a) { if (str_starts_with($a, 'backup=')) { $dir = rtrim(substr($a, 7), '/'); } }
$t = 'табачной и никотинсодержащей продукцией';
$map = [
    12 => [["[ug_price title=\"Лицензия на торговлю $t\" sub=\"Срок — до 1 месяца\" price=\"от 33 000 ₽\"", "[ug_price title=\"Лицензия на торговлю $t\" sub=\"Срок — от 10 рабочих дней\" price=\"от 10 000 ₽\""]],
    28114 => [["title=\"Лицензия на торговлю $t\" subtitle=\"от 33 000 руб. + госпошлина\"]\n<p class=\"little\">Срок — до 1 месяца.", "title=\"Лицензия на торговлю $t\" subtitle=\"от 10 000 руб. + госпошлина\"]\n<p class=\"little\">Срок — от 10 рабочих дней."]],
    30376 => [['<div class="tl-fact-num">33 000 ₽</div>', '<div class="tl-fact-num">от 10 000 ₽</div>'], ["$t — 33 000 рублей</strong>", "$t — от 10 000 рублей</strong>"]],
    30277 => [["offer='Помогаем пройти лицензирование", "offer='С 1 марта 2027 года торговать табаком и вейпами без лицензии нельзя. Помогаем пройти лицензирование"], ['[specialists category="Лицензирование"]', '[specialists category="Лицензирование" exclude="28717"]']],
];
$new = [];
foreach ($map as $id => $pairs) {
    $c = str_replace("\r\n", "\n", get_post($id)->post_content);
    foreach ($pairs as [$from, $to]) {
        if (substr_count($c, $from) !== 1) { WP_CLI::error("$id: ждали одно вхождение, есть " . substr_count($c, $from) . ": $from"); }
        $c = str_replace($from, $to, $c);
    }
    $new[$id] = $c;
}
if ($dry) { WP_CLI::success('dry-run: все замены находятся'); return; }
if ($dir === '' || !is_dir($dir)) { WP_CLI::error('Нужен backup=<существующая папка>'); }
foreach ($new as $id => $c) {
    if (!file_put_contents("$dir/page-$id.txt", get_post($id)->post_content)) { WP_CLI::error('Бэкап не записан'); }
    $r = wp_update_post(['ID' => $id, 'post_content' => wp_slash($c)], true);
    is_wp_error($r) ? WP_CLI::error($r->get_error_message()) : WP_CLI::log("$id обновлена");
}
