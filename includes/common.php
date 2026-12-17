<?php
declare(strict_types=1);

// Lightweight helpers loaded on every request. No session, no database.
// The heavier bootstrap.php is only loaded when the order form is submitted.

date_default_timezone_set('America/New_York');

const STORAGE_DIR   = __DIR__ . '/../storage';
const PHONE_DISPLAY = '(754) 275-7237';

/** Pickup must be at least this many days out: 2 full days in between + the pickup day. */
const MIN_LEAD_DAYS = 3;

/** Form tokens are valid for this many seconds. */
const CSRF_TTL = 14400;

/** Read a value from the .env file, which lives outside the web root. */
function env_value(string $key): string
{
    static $env = null;
    if ($env === null) {
        $file = __DIR__ . '/../.env';
        $env  = is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW) ?: []) : [];
    }

    return trim((string) ($env[$key] ?? ''));
}

/** HTML-escape untrusted text before rendering it. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Make sure the storage directory exists and return its path. */
function storage_dir(): string
{
    if (!is_dir(STORAGE_DIR) && !mkdir(STORAGE_DIR, 0775, true) && !is_dir(STORAGE_DIR)) {
        throw new RuntimeException('Could not create the storage directory.');
    }

    return STORAGE_DIR;
}

/** Secret used to sign form tokens; created on first use. */
function csrf_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }

    $file = storage_dir() . '/csrf.key';
    if (is_file($file)) {
        $existing = trim((string) file_get_contents($file));
        if (strlen($existing) >= 64) {
            return $key = $existing;
        }
    }

    $new = bin2hex(random_bytes(32));
    if (file_put_contents($file, $new, LOCK_EX) === false) {
        throw new RuntimeException('Could not write the CSRF key.');
    }
    @chmod($file, 0600);

    return $key = $new;
}

/** Stateless, signed, time-limited form token (no session or cookie needed). */
function csrf_token(): string
{
    $ts = (string) time();

    return $ts . '.' . hash_hmac('sha256', 'csrf|' . $ts, csrf_key());
}

function csrf_valid(string $token): bool
{
    $parts = explode('.', $token, 2);
    if (count($parts) !== 2 || !ctype_digit($parts[0])) {
        return false;
    }

    $age = time() - (int) $parts[0];
    if ($age < 0 || $age > CSRF_TTL) {
        return false;
    }

    return hash_equals(hash_hmac('sha256', 'csrf|' . $parts[0], csrf_key()), $parts[1]);
}
