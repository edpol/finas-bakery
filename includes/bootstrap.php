<?php
declare(strict_types=1);

// Loaded only when the order form is submitted (see public/index.php).

require_once __DIR__ . '/common.php';

foreach (['/opt/php-deps/vendor/autoload.php', __DIR__ . '/../vendor/autoload.php'] as $composerAutoload) {
    if (is_file($composerAutoload)) {
        require_once $composerAutoload;
        break;
    }
}
/** Create or return the local SQLite database connection and orders table. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . storage_dir() . '/bakery.sqlite', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS orders (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            name        TEXT NOT NULL,
            email       TEXT NOT NULL,
            phone       TEXT,
            items       TEXT NOT NULL,
            pickup_date TEXT NOT NULL,
            notes       TEXT,
            status      TEXT NOT NULL DEFAULT \'pending\',
            created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS messages (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            name        TEXT NOT NULL,
            email       TEXT NOT NULL,
            message     TEXT NOT NULL,
            created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    return $pdo;
}

/** Send mail through the configured Hostinger SMTP account. */
function send_bakery_email(string $subject, string $body, string $replyTo, string $replyName = ''): bool
{
    $host = env_value('MAIL_HOST');
    $username = env_value('MAIL_USERNAME');
    $password = env_value('MAIL_PASSWORD');
    $from = env_value('MAIL_FROM') ?: $username;
    $to = env_value('CONTACT_EMAIL');

    if (!class_exists(\PHPMailer\PHPMailer\PHPMailer::class)) {
        error_log('Email dependency is missing; rebuild the PHP image.');
        return false;
    }
    if ($host === '' || $username === '' || $password === ''
        || !filter_var($from, FILTER_VALIDATE_EMAIL) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log('SMTP configuration is missing or invalid in src/.env');
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->SMTPAuth = true;
        $mail->Username = $username;
        $mail->Password = $password;
        $mail->Port = (int) (env_value('MAIL_PORT') ?: '465');

        $encryption = strtolower(env_value('MAIL_ENCRYPTION') ?: 'ssl');
        if ($encryption === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'tls') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            throw new RuntimeException('MAIL_ENCRYPTION must be ssl or tls.');
        }

        $mail->CharSet = 'UTF-8';
        $mail->setFrom($from, "Fina's Bakery & Treats");
        $mail->addAddress($to);
        $mail->addReplyTo($replyTo, $replyName);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->send();
        return true;
    } catch (Throwable $ex) {
        error_log('SMTP email failed: ' . $ex->getMessage());
        return false;
    }
}

/** Email a contact-form message to the bakery. */
function send_contact_email(string $name, string $email, string $message): bool
{
    return send_bakery_email(
        'New message from the website',
        "Name: $name\nEmail: $email\n\n$message\n",
        $email,
        $name
    );
}

/** Email a submitted order to the bakery. */
function send_order_email(array $order): bool
{
    $body = "New website order\n\n"
        . "Name: {$order['name']}\n"
        . "Email: {$order['email']}\n"
        . "Phone: " . ($order['phone'] ?: 'Not provided') . "\n"
        . "Pickup date: {$order['pickup']}\n\n"
        . "Order:\n{$order['items']}\n\n"
        . "Notes:\n" . ($order['notes'] ?: 'None') . "\n";

    return send_bakery_email('New bakery order', $body, $order['email'], $order['name']);
}
