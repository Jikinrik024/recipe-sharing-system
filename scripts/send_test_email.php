<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$recipient = $argv[1] ?? '';
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/send_test_email.php recipient@example.com\n");
    exit(2);
}

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/src/helpers/mailer.php';

try {
    send_app_email(
        $recipient,
        'Savore SMTP configuration test',
        '<p>This test message confirms Savore can send email through the configured SMTP server.</p>',
        'This test message confirms Savore can send email through the configured SMTP server.'
    );
    fwrite(STDOUT, "SMTP test email sent successfully.\n");
} catch (Throwable $e) {
    error_log('SMTP test email failed: ' . $e->getMessage());
    fwrite(STDERR, "SMTP test failed. Check the SMTP environment variables and server logs.\n");
    exit(1);
}
