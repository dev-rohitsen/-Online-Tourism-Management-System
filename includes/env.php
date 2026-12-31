<?php
/**
 * Environment Loader
 *
 * Loads variables from the project root .env file without overwriting
 * existing process/server environment variables (e.g. Render Docker env vars).
 * Supports both CF_* and CLOUDFLARE_* variable naming conventions.
 */

if (!function_exists('tms_load_env')) {
    function tms_load_env(?string $envPath = null): void
    {
        static $loaded = false;
        if ($loaded) {
            return;
        }
        $loaded = true;

        if ($envPath === null) {
            $envPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        }

        if (is_file($envPath)) {
            $lines = @file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines !== false) {
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#') {
                        continue;
                    }
                    if (stripos($line, 'export ') === 0) {
                        $line = trim(substr($line, 7));
                    }
                    $pos = strpos($line, '=');
                    if ($pos === false) {
                        continue;
                    }

                    $key = trim(substr($line, 0, $pos));
                    $val = trim(substr($line, $pos + 1));

                    if ($key === '') {
                        continue;
                    }

                    // Strip surrounding quotes or unquoted inline comments
                    $len = strlen($val);
                    if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
                        $val = substr($val, 1, -1);
                    } else {
                        $commentPos = strpos($val, ' #');
                        if ($commentPos !== false) {
                            $val = trim(substr($val, 0, $commentPos));
                        }
                    }

                    // Never overwrite existing environment variables
                    $existing = getenv($key);
                    if ($existing === false && !array_key_exists($key, $_ENV) && !array_key_exists($key, $_SERVER)) {
                        putenv($key . '=' . $val);
                        $_ENV[$key] = $val;
                        $_SERVER[$key] = $val;
                    }
                }
            }
        }

        // Normalize aliases between CF_* and CLOUDFLARE_*
        $aliases = [
            ['CF_ACCOUNT_ID', 'CLOUDFLARE_ACCOUNT_ID'],
            ['CF_API_TOKEN', 'CLOUDFLARE_API_TOKEN'],
            ['CF_D1_DATABASE_ID', 'CLOUDFLARE_D1_DATABASE_ID'],
            ['CF_D1_DATABASE_ID', 'CF_DATABASE_ID'],
            ['CLOUDFLARE_D1_DATABASE_ID', 'CLOUDFLARE_DATABASE_ID'],
        ];

        foreach ($aliases as [$a, $b]) {
            $va = tms_env($a);
            $vb = tms_env($b);
            if ($va !== null && $va !== '' && ($vb === null || $vb === '')) {
                putenv($b . '=' . $va);
                $_ENV[$b] = $va;
                $_SERVER[$b] = $va;
            } elseif ($vb !== null && $vb !== '' && ($va === null || $va === '')) {
                putenv($a . '=' . $vb);
                $_ENV[$a] = $vb;
                $_SERVER[$a] = $vb;
            }
        }
    }
}

if (!function_exists('tms_env')) {
    function tms_env(string $key, ?string $default = null): ?string
    {
        if (array_key_exists($key, $_ENV) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (array_key_exists($key, $_SERVER) && $_SERVER[$key] !== '') {
            return (string) $_SERVER[$key];
        }
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string) $val;
        }
        return $default;
    }
}

tms_load_env();
