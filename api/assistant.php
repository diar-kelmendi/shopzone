<?php
// The chat box sends its messages here. Only this server talks to NVIDIA, so the key
// never reaches the browser. Answers are JSON and shown as plain text.
require_once '../config/database.php';
require_once '../includes/auth_check.php';
require_once '../includes/assistant.php';

function reply($status, $data) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    reply(405, ['error' => 'Please use the chat box on the shop pages.']);
}
if (!assistant_enabled()) {
    reply(503, ['error' => 'The assistant is switched off.']);
}
if (!hash_equals(csrf_token(), input($_POST, 'csrf_token'))) {
    reply(403, ['error' => 'This page has expired. Please reload it and try again.']);
}

if (input($_POST, 'action') === 'clear') {
    assistant_clear();
    reply(200, ['cleared' => true]);
}

$message = trim(input($_POST, 'message'));
if ($message === '') {
    reply(400, ['error' => 'Please type a question.']);
}
if (mb_strlen($message) > ASSISTANT_MAX_LENGTH) {
    reply(400, ['error' => 'Please keep your message under ' . ASSISTANT_MAX_LENGTH . ' characters.']);
}
if (!assistant_allowed()) {
    reply(429, ['error' => 'You have sent ' . ASSISTANT_PER_HOUR . ' messages in the last hour. Please try again later, or use the contact form.']);
}

$message = assistant_clean_message($message);
$history = [];
$previous = ''; // the visitor's last question, for follow-ups like "which one is cheaper?"
foreach (assistant_chat() as $earlier) {
    $history[] = ['role' => $earlier['role'], 'content' => $earlier['model']];
    if ($earlier['role'] === 'user') {
        $previous = $earlier['model'];
    }
}
$messages = [['role' => 'system', 'content' => assistant_system_prompt($message, $previous)], ...$history];
$messages[] = ['role' => 'user', 'content' => $message];
$owner = $_SESSION['assistant']['owner'];

// Other pages of this visitor shouldn't wait for NVIDIA, so the session is closed meanwhile
session_write_close();
[$answer, $error] = assistant_ask($messages);
session_start();

if ($error !== null) {
    reply(502, ['error' => $error]);
}
if (!isset($_SESSION['assistant']['owner']) || $_SESSION['assistant']['owner'] !== $owner) {
    reply(409, ['error' => 'You logged in or out meanwhile. Please ask again.']);
}

// The model only says that the visitor asks about their orders; PHP shows them
if (str_contains($answer, ASSISTANT_ORDERS_MARKER)) {
    $answer = ASSISTANT_ORDERS_MARKER;
    $shown = assistant_orders_text();
} else {
    $answer = assistant_tidy($answer);
    $shown = $answer;
}
assistant_remember($message, $answer, $shown);
reply(200, ['question' => $message, 'answer' => $shown]);
