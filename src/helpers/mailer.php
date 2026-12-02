<?php
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;

function create_app_mailer(): PHPMailer {
    $host = trim((string) (getenv('SMTP_HOST') ?: ''));
    $from = trim((string) (getenv('MAIL_FROM_ADDRESS') ?: ''));
    $username = (string) (getenv('SMTP_USERNAME') ?: '');
    $password = (string) (getenv('SMTP_PASSWORD') ?: '');
    $encryption = strtolower(trim((string) (getenv('SMTP_ENCRYPTION') ?: 'tls')));
    $portValue = getenv('SMTP_PORT');

    if ($host === '') throw new RuntimeException('SMTP_HOST is not configured');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('MAIL_FROM_ADDRESS must be a valid email address');
    if (($username === '') !== ($password === '')) throw new RuntimeException('SMTP_USERNAME and SMTP_PASSWORD must both be set or both be empty');
    if (!in_array($encryption, ['tls', 'ssl', 'none'], true)) throw new RuntimeException('SMTP_ENCRYPTION must be tls, ssl, or none');

    $port = $portValue === false || $portValue === ''
        ? ($encryption === 'ssl' ? 465 : 587)
        : filter_var($portValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if ($port === false) throw new RuntimeException('SMTP_PORT must be between 1 and 65535');

    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->Host = $host;
    $mailer->Port = $port;
    $mailer->SMTPAuth = $username !== '';
    $mailer->Username = $username;
    $mailer->Password = $password;
    $mailer->SMTPSecure = $encryption === 'tls'
        ? PHPMailer::ENCRYPTION_STARTTLS
        : ($encryption === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : '');
    $mailer->SMTPAutoTLS = $encryption === 'tls';
    $mailer->Timeout = 10;
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->setFrom($from, trim((string) (getenv('MAIL_FROM_NAME') ?: 'Savore')));

    return $mailer;
}

function send_app_email(string $recipient, string $subject, string $htmlBody, string $textBody): void {
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Recipient must be a valid email address');

    $mailer = create_app_mailer();
    $mailer->addAddress($recipient);
    $mailer->Subject = $subject;
    $mailer->isHTML(true);
    $mailer->Body = $htmlBody;
    $mailer->AltBody = $textBody;

    try {
        $mailer->send();
    } catch (MailerException $e) {
        throw new RuntimeException('SMTP delivery failed: ' . $e->getMessage(), 0, $e);
    }
}

function app_absolute_url(string $path): string {
    $base = trim((string) (getenv('APP_URL') ?: ''));
    $parts = $base === '' ? false : parse_url($base);
    if (
        $parts === false
        || empty($parts['host'])
        || !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])
    ) {
        throw new RuntimeException('APP_URL must be an absolute http or https URL without query or fragment');
    }

    return rtrim($base, '/') . '/' . ltrim($path, '/');
}
