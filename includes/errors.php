<?php
// Error handling: details go to logs/error.log, visitors only see a friendly page.
require_once __DIR__ . '/site.php';

ini_set('display_errors', '0');
ini_set('log_errors', '0'); // replaced by log_error() below, which hides private data
error_reporting(E_ALL);
ob_start(); // lets a half-built page be replaced by the error page

// Path from the current script back to the project folder ('' or '../')
function app_prefix() {
    $root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    $script = str_replace('\\', '/', (string)realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    if (stripos($script, $root . '/') !== 0) {
        return '';
    }
    return str_repeat('../', substr_count(substr($script, strlen($root) + 1), '/'));
}

// Writes only the error, file and line. Values that could be private are removed.
function log_error($message, $file, $line) {
    $message = preg_replace('/sess_[A-Za-z0-9,-]+/', 'sess_[hidden]', $message);
    $message = preg_replace('/[^\s<>"\'(]+@[^\s<>"\')]+/', '[email]', $message);
    $message = substr(trim(preg_replace('/\s+/', ' ', $message)), 0, 300);
    $file = str_replace(realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR, '', $file);
    $entry = '[' . date('Y-m-d H:i:s') . "] $message in $file:$line" . PHP_EOL;
    @file_put_contents(__DIR__ . '/../logs/error.log', $entry, FILE_APPEND | LOCK_EX);
}

function log_exception($e) {
    $message = $e->getMessage();
    if ($e instanceof mysqli_sql_exception) {
        // MySQL quotes the submitted values in its messages, so cut them out
        $message = 'MySQL ' . $e->getCode() . ': ' . preg_replace("/'.*'/s", "'...'", $message);
    }
    log_error(get_class($e) . ': ' . $message, $e->getFile(), $e->getLine());
}

// Shows a simple page and stops
function show_error_page($status, $title, $message) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $home = app_prefix() . 'index.php';
    echo "<!DOCTYPE html><html lang=\"en\"><head><meta charset=\"UTF-8\">"
        . "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"><title>$title - " . SHOP_NAME . "</title></head>"
        . "<body style=\"font-family: system-ui, sans-serif; background: #fff1f2; color: #4c0519; text-align: center; padding: 15vh 1.5rem;\">"
        . "<main><h1>$title</h1><p>$message</p><p><a href=\"$home\" style=\"color: #be123c; font-weight: 700;\">Back to the shop</a></p></main>"
        . "</body></html>";
    exit();
}

function show_server_error() {
    show_error_page(500, 'Something went wrong', 'Sorry, we could not finish that. Please try again in a few minutes.');
}

set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) {
        log_error('PHP: ' . $message, $file, $line);
    }
    return true;
});

set_exception_handler(function ($e) {
    log_exception($e);
    show_server_error();
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        log_error('Fatal: ' . $error['message'], $error['file'], $error['line']);
        show_server_error();
    }
});
