<?php
/**
 * Проверки сайта агентом без капчи — по секретному заголовку X-Taxlab-Check.
 *
 * Секрет — константа UG_CHECK_SECRET в wp-config.php (в git её нет). Не задана
 * или короче 32 символов — обхода нет ни для кого. Снимается только капча:
 *
 * 1. Картинки антибота на входе (protect918). Его блокирующие правила (IP,
 *    User-Agent, пустой Accept-Language, ASN) срабатывают как для всех: обход
 *    включается в protect918/data/code.php — этот файл антибот сам подключает
 *    прямо перед показом капчи. Оттуда летит Ug_Check_Passed, его ловит
 *    wp-config.php и продолжает загрузку WordPress.
 * 2. reCAPTCHA и SmartCaptcha в формах CF7. Стоп-слова, проверка полей и
 *    остальной антиспам остаются.
 *
 * Файл подключает wp-config.php ДО антибота и до WordPress, поэтому на верхнем
 * уровне — ни одной функции WP. Как пользоваться — CLAUDE.md, «Проверка живого сайта».
 */

declare(strict_types=1);

final class Ug_Check_Passed extends RuntimeException
{
}

/** Запрос пришёл с верным секретом. */
function ug_check_passed(): bool
{
    $secret = defined('UG_CHECK_SECRET') ? UG_CHECK_SECRET : '';
    $given = $_SERVER['HTTP_X_TAXLAB_CHECK'] ?? '';
    return is_string($secret) && strlen($secret) >= 32
        && is_string($given) && hash_equals($secret, $given);
}

/**
 * До антибота. POST он не показывает капчу, а сразу редиректит, не доходя до
 * code.php, — поэтому на время его проверок запрос с секретом выглядит как GET.
 */
function ug_check_before_antibot(): void
{
    if (ug_check_passed() && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['UG_CHECK_METHOD'] = 'POST';
    }
}

/** Из protect918/data/code.php: капча вот-вот покажется. */
function ug_check_skip_antibot_captcha(): void
{
    if (ug_check_passed()) {
        throw new Ug_Check_Passed();
    }
}

/** После антибота: вернуть метод и убрать заголовки страницы капчи. */
function ug_check_after_antibot(bool $skipped): void
{
    if (isset($_SERVER['UG_CHECK_METHOD'])) {
        $_SERVER['REQUEST_METHOD'] = $_SERVER['UG_CHECK_METHOD'];
        unset($_SERVER['UG_CHECK_METHOD']);
    }
    if ($skipped) {
        header_remove('X-Robots-Tag');
        header_remove('Status');
    }
}

/** Хуки WordPress; зовёт inc/bootstrap.php. */
function ug_check_register_hooks(): void
{
    if (!ug_check_passed()) {
        return;
    }

    // Страница та же, что у посетителей, но в общий кэш из проверки не пишем.
    add_filter('do_rocket_generate_caching_files', '__return_false', PHP_INT_MAX);

    // 100 — после mu-plugin taxlab-smartcaptcha (99), который ставит свою проверку.
    add_action('init', static function (): void {
        remove_filter('wpcf7_spam', 'wpcf7_recaptcha_verify_response', 9);
        remove_filter('wpcf7_spam', 'taxlab_smartcaptcha_check_submission', 9);
    }, 100);

    // Браузеру — тоже: без ключа скрипт SmartCaptcha не показывает виджет.
    add_filter('rest_pre_dispatch', static function ($result, $server, $request) {
        return $request->get_route() === '/taxlab/v1/smartcaptcha-mode'
            ? new WP_REST_Response(['siteKey' => null], 200, ['Cache-Control' => 'private, no-store'])
            : $result;
    }, 10, 3);

    // Второй заголовок, X-Taxlab-Check-Mail: skip, — заявка без писем менеджерам.
    if (($_SERVER['HTTP_X_TAXLAB_CHECK_MAIL'] ?? '') === 'skip') {
        add_filter('wpcf7_skip_mail', '__return_true', PHP_INT_MAX);
    }
}
