<?php
/*
============================================
DOKO INA MAFITA
Environment configuration loader

Reads .env (in the project root) and exposes every value as a
constant. No Composer package is needed just for this — it's a
handful of lines and keeping it dependency-free means the site's
database connection never depends on whether `composer install`
has been run.

Never edit the values here directly — edit the real .env file.
config.php will always look for it at PROJECT_ROOT/.env.
============================================
*/

define('PROJECT_ROOT', dirname(__DIR__));

function loadEnv(string $path): void
{
    if (!file_exists($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);

        // Strip a single layer of matching quotes, e.g. MAIL_FROM_NAME="Doko Ina Mafita"
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

loadEnv(PROJECT_ROOT . '/.env');

function env(string $key, $default = null)
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// ---------- Database ----------
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_USERNAME', env('DB_USERNAME', 'root')); 
define('DB_PASSWORD', env('DB_PASSWORD', ''));
define('DB_DATABASE', env('DB_DATABASE', 'doko_initiative'));

// ---------- SMTP / Mail ----------
define('SMTP_HOST', env('SMTP_HOST', ''));
define('SMTP_USERNAME', env('SMTP_USERNAME', ''));
define('SMTP_PASSWORD', env('SMTP_PASSWORD', ''));
define('SMTP_PORT', (int) env('SMTP_PORT', 587));
define('SMTP_ENCRYPTION', env('SMTP_ENCRYPTION', 'tls'));
define('MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS', 'noreply@example.com'));
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'Doko Ina Mafita'));
define('ADMIN_NOTIFICATION_EMAIL', env('ADMIN_NOTIFICATION_EMAIL', ''));

// ---------- App ----------
/**
 * Fallback used only when APP_URL is left blank in .env: builds the
 * base URL from the current request, so it works both in the domain
 * root and inside a subdirectory. Setting APP_URL explicitly is still
 * recommended, because emails are often generated from pages whose
 * request host is not the public one.
 */
function detectAppUrl(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Only keep characters that are valid in a host name (with optional port).
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', $host);

    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $dir = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');

    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

define('APP_URL', rtrim(env('APP_URL', '') ?: detectAppUrl(), '/'));

// Is SMTP actually configured? Used to decide whether to attempt sending at all.
define('MAIL_IS_CONFIGURED', SMTP_HOST !== '' && SMTP_USERNAME !== '' && SMTP_PASSWORD !== '');
?>
