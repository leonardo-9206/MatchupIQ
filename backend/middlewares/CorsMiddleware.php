<?php
/**
 * Applies strict CORS headers and handles OPTIONS preflight requests using an explicit origin allowlist.
 */

class CorsMiddleware
{
    /**
     * Exact fallback origins used when CORS_ALLOWED_ORIGINS is not configured.
     */
    private static array $defaultAllowedOrigins = [
        'http://localhost:5173',
        'http://localhost:3000',
        'http://127.0.0.1:5173',
        'http://127.0.0.1:3000',
        'https://matchupiq-isc.vercel.app',
    ];

    /**
     * Resolves the exact list of allowed origins from environment or fallback defaults.
     *
     * @return string[]
     */
    private static function getAllowedOrigins(): array
    {
        $raw = getenv('CORS_ALLOWED_ORIGINS');

        if ($raw === false || trim($raw) === '') {
            $raw = self::readEnvVar('CORS_ALLOWED_ORIGINS');
        }

        if ($raw !== null && trim($raw) !== '') {
            $origins = [];
            foreach (explode(',', $raw) as $entry) {
                $normalized = rtrim(trim($entry), '/');
                // Reject empty values and wildcards to prevent unsafe credentialed CORS
                if ($normalized !== '' && $normalized !== '*') {
                    $origins[] = $normalized;
                }
            }

            if (!empty($origins)) {
                return array_values(array_unique($origins));
            }
        }

        return self::$defaultAllowedOrigins;
    }

    /**
     * Reads a specific key from backend/.env if not already present in the OS environment.
     */
    private static function readEnvVar(string $targetKey): ?string
    {
        $envPath = __DIR__ . '/../.env';
        if (!is_readable($envPath)) {
            return null;
        }

        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return null;
        }

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            if (trim($key) === $targetKey) {
                return trim($value, " \t\n\r\0\x0B\"'");
            }
        }

        return null;
    }

    /**
     * Applies strict CORS headers and handles preflight OPTIONS requests.
     */
    public static function handle(): void
    {
        $origin = isset($_SERVER['HTTP_ORIGIN']) ? rtrim(trim((string) $_SERVER['HTTP_ORIGIN']), '/') : '';
        $allowedOrigins = self::getAllowedOrigins();
        $isAllowedOrigin = $origin !== '' && in_array($origin, $allowedOrigins, true);

        if (!headers_sent()) {
            if ($isAllowedOrigin) {
                header("Access-Control-Allow-Origin: {$origin}");
                header('Vary: Origin');
                header('Access-Control-Allow-Credentials: true');
            }

            header('Access-Control-Max-Age: 86400'); // Cache preflight for 24 hours
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, PATCH, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, Accept, Origin');
        }

        // Handle preflight OPTIONS request
        if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            $status = ($origin !== '' && !$isAllowedOrigin) ? 403 : 200;
            if (class_exists('Response') && Response::$throwOnSend) {
                throw new ResponseSentException($status, ['allowed' => $isAllowedOrigin]);
            }

            http_response_code($status);
            exit();
        }
    }
}
