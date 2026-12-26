<?php
/* Localized Stream Viewer interface messages, selected by Unraid's WebGUI locale. */
function sv_i18n_init($locale) {
    global $sv_i18n_messages;
    $sv_i18n_messages = [];
    if (!is_string($locale) || !preg_match('/^[a-z]{2,3}_[A-Z]{2}$/D', $locale)) return;
    $file = dirname(__DIR__) . '/locales/' . $locale . '.json';
    if (!is_readable($file)) return;
    $messages = json_decode(file_get_contents($file), true);
    if (is_array($messages)) $sv_i18n_messages = array_filter($messages, 'is_string');
}

function sv_t($message, array $params = []) {
    global $sv_i18n_messages;
    $translated = $sv_i18n_messages[$message] ?? $message;
    $replacements = [];
    foreach ($params as $key => $value) $replacements['{' . $key . '}'] = (string)$value;
    return strtr($translated, $replacements);
}

function sv_e($message, array $params = []) {
    return htmlspecialchars(sv_t($message, $params), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sv_option($message) {
    global $sv_i18n_messages;
    return $sv_i18n_messages[$message] ?? _($message);
}

function sv_i18n_script() {
    global $sv_i18n_messages;
    $json = json_encode((object)($sv_i18n_messages ?? []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
    $version = rawurlencode(trim((string)@file_get_contents(dirname(__DIR__) . '/VERSION')) ?: 'dev');
    return '<script>window.svI18nMessages = ' . ($json ?: '{}') . ';</script>'
        . '<script src="/plugins/streamviewer/js/streamviewer-i18n.js?v=' . $version . '"></script>';
}
