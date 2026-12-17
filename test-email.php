<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found. Run this test from the command line.\n");
}

require __DIR__ . '/includes/bootstrap.php';

$required = ['MAIL_HOST', 'MAIL_USERNAME', 'MAIL_PASSWORD', 'CONTACT_EMAIL'];
$missing = array_filter($required, static fn (string $key): bool => env_value($key) === '');
if ($missing) {
    fwrite(STDERR, 'Missing settings in src/.env: ' . implode(', ', $missing) . "\n");
    exit(1);
}

$sender = env_value('MAIL_USERNAME');
$recipient = env_value('CONTACT_EMAIL');
if (!filter_var($sender, FILTER_VALIDATE_EMAIL) || !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "MAIL_USERNAME or CONTACT_EMAIL is not a valid email address.\n");
    exit(1);
}

$sent = send_bakery_email(
    'Fina\'s Bakery SMTP test',
    "This is a test email from the Fina's Bakery website.\n\nIf you received this, SMTP sending is configured.\n",
    $sender,
    'SMTP Test'
);

if (!$sent) {
    fwrite(STDERR, "SMTP send failed. Check the PHP container logs for details.\n");
    exit(1);
}

echo "SMTP test email sent to {$recipient}.\n";
