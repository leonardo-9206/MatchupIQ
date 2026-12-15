<?php
/**
 * Response Helper
 * Provides standardized JSON responses and HTTP status codes for the MatchupIQ API.
 */

class ResponseSentException extends RuntimeException
{
    public int $statusCode;
    public mixed $payload;

    public function __construct(int $statusCode, mixed $payload)
    {
        parent::__construct("Response sent with status {$statusCode}", $statusCode);
        $this->statusCode = $statusCode;
        $this->payload = $payload;
    }
}

class Response
{
    public static bool $throwOnSend = false;
    public static ?string $rawInputOverride = null;

    /** Reads the raw request body (or test override when configured in unit tests). */
    public static function readRawInput(): string
    {
        if (self::$rawInputOverride !== null) {
            return self::$rawInputOverride;
        }
        $raw = file_get_contents('php://input');
        return is_string($raw) ? $raw : '';
    }

    /** Sends a JSON response with the given HTTP status code and terminates execution. */
    public static function json(mixed $data, int $statusCode = 200): void
    {
        if (self::$throwOnSend) {
            throw new ResponseSentException($statusCode, $data);
        }

        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit();
    }

    /**
     * Convenience method for successful operations.
     */
    public static function success(string $message, mixed $data = null, int $statusCode = 200): void
    {
        $payload = ['status' => 'success', 'message' => $message];
        if ($data !== null) {
            $payload['data'] = $data;
        }
        self::json($payload, $statusCode);
    }

    /**
     * Convenience method for errors.
     */
    public static function error(string $message, int $statusCode = 400, mixed $errors = null): void
    {
        $payload = ['status' => 'error', 'message' => $message];
        if ($errors !== null) {
            $payload['errors'] = $errors;
        }
        self::json($payload, $statusCode);
    }
}
