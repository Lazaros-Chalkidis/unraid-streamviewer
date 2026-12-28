<?php
/* ============================================================================
   STREAM VIEWER
   Copyright (C) 2026-27 Lazaros Chalkidis
   License: GPLv3
   ========================================================================= */

function sv_i18n_init($locale) {
    global $sv_i18n_messages, $sv_i18n_locale;
    static $done = null;
    if ($done === $locale) return;
    $done = $locale;
    $sv_i18n_messages = [];
    $sv_i18n_locale   = '';
    if (!is_string($locale) || !preg_match('/^[a-z]{2,3}_[A-Z]{2}$/D', $locale)) return;
    $file = dirname(__DIR__) . '/languages/' . $locale . '.js';
    if (!is_file($file) || !is_readable($file)) return;
    $raw  = (string)@file_get_contents($file);
    $from = strpos($raw, '{');
    $to   = strrpos($raw, '}');
    if ($from === false || $to === false || $to < $from) return;
    $messages = json_decode(substr($raw, $from, $to - $from + 1), true);
    if (!is_array($messages)) return;
    $sv_i18n_messages = array_filter($messages, 'is_string');
    if ($sv_i18n_messages) $sv_i18n_locale = $locale;
}

function sv_fill($text, array $params) {
    $pairs = [];
    foreach ($params as $key => $value) $pairs['{' . $key . '}'] = (string)$value;
    return strtr($text, $pairs);
}

function sv_t($message, array $params = []) {
    global $sv_i18n_messages;
    return sv_fill($sv_i18n_messages[$message] ?? $message, $params);
}

function sv_e($message, array $params = []) {
    return htmlspecialchars(sv_t($message, $params), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sv_h($message, array $params = []) {
    return sv_fill(sv_e($message), $params);
}

function sv_option($message) {
    global $sv_i18n_messages;
    return isset($sv_i18n_messages[$message]) ? sv_e($message) : _($message);
}

function sv_lang() {
    global $sv_i18n_locale;
    return empty($sv_i18n_locale) ? '' : ' lang="' . str_replace('_', '-', $sv_i18n_locale) . '"';
}

function sv_i18n_script($ver) {
    global $sv_i18n_locale;
    static $printed = false;
    if ($printed) return '';
    $printed = true;
    $base    = '/plugins/streamviewer/';
    return (empty($sv_i18n_locale) ? '' : '<script src="' . $base . 'languages/' . $sv_i18n_locale . '.js' . $ver . '"></script>')
        . '<script src="' . $base . 'js/streamviewer-i18n.js' . $ver . '"' . sv_lang() . '></script>';
}
