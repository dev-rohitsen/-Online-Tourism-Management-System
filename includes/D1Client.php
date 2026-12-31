<?php
/**
 * Cloudflare D1 REST API Client
 *
 * Connects to Cloudflare D1 via the v4 REST /query endpoint using parameterized
 * `?` bindings, atomic batch() requests, curl with TLS stream fallback, and ping().
 */

require_once __DIR__ . '/env.php';

class D1Client
{
    private string $accountId;
    private string $apiToken;
    private string $databaseId;
    private string $endpoint;
    private int|string $lastInsertId = 0;
    private ?string $lastError = null;
    private int $timeoutSeconds = 20;

    public function __construct(?string $accountId = null, ?string $apiToken = null, ?string $databaseId = null)
    {
        $this->accountId = trim((string) ($accountId ?? tms_env('CF_ACCOUNT_ID', tms_env('CLOUDFLARE_ACCOUNT_ID', ''))));
        $this->apiToken = trim((string) ($apiToken ?? tms_env('CF_API_TOKEN', tms_env('CLOUDFLARE_API_TOKEN', ''))));
        $this->databaseId = trim((string) ($databaseId ?? tms_env('CF_D1_DATABASE_ID', tms_env('CLOUDFLARE_D1_DATABASE_ID', ''))));

        if ($this->accountId === '' || $this->apiToken === '' || $this->databaseId === '') {
            throw new RuntimeException('Cloudflare D1 credentials are missing. Check CF_ACCOUNT_ID, CF_API_TOKEN, and CF_D1_DATABASE_ID.');
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Execute a single parameterized SQL query against Cloudflare D1.
     *
     * @param string $sql SQL statement with optional `?` placeholders.
     * @param array $params Positional parameters bound to `?` placeholders.
     * @return array{rows: array<int, array<string, mixed>>, meta: array<string, mixed>, last_insert_id: int|string, changes: int}
     */
    public function query(string $sql, array $params = []): array
    {
        $this->lastError = null;
        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = $this->normalizeParams($params);
        }

        $decoded = $this->request($payload);
        $first = $decoded['result'][0] ?? [];

        if (isset($first['success']) && $first['success'] === false) {
            $msg = $first['error'] ?? 'D1 query execution failed.';
            $this->lastError = $msg;
            throw new RuntimeException($msg);
        }

        $meta = is_array($first['meta'] ?? null) ? $first['meta'] : [];
        if (isset($meta['last_row_id'])) {
            $this->lastInsertId = $meta['last_row_id'];
        }

        return [
            'rows' => is_array($first['results'] ?? null) ? $first['results'] : [],
            'meta' => $meta,
            'last_insert_id' => $meta['last_row_id'] ?? 0,
            'changes' => (int) ($meta['changes'] ?? 0),
        ];
    }

    /**
     * Execute multiple parameterized statements atomically in a single D1 batch call.
     *
     * @param array<int, array{sql: string, params?: array<int, mixed>}> $statements
     * @return array<int, array{rows: array<int, array<string, mixed>>, meta: array<string, mixed>, last_insert_id: int|string, changes: int}>
     */
    public function batch(array $statements): array
    {
        $this->lastError = null;
        if (empty($statements)) {
            return [];
        }

        $batchPayload = [];
        foreach ($statements as $stmt) {
            $entry = ['sql' => (string) ($stmt['sql'] ?? '')];
            if (!empty($stmt['params']) && is_array($stmt['params'])) {
                $entry['params'] = $this->normalizeParams($stmt['params']);
            }
            $batchPayload[] = $entry;
        }

        $decoded = $this->request(['batch' => $batchPayload]);
        $results = [];
        foreach (($decoded['result'] ?? []) as $item) {
            $meta = is_array($item['meta'] ?? null) ? $item['meta'] : [];
            if (isset($meta['last_row_id'])) {
                $this->lastInsertId = $meta['last_row_id'];
            }
            $results[] = [
                'rows' => is_array($item['results'] ?? null) ? $item['results'] : [],
                'meta' => $meta,
                'last_insert_id' => $meta['last_row_id'] ?? 0,
                'changes' => (int) ($meta['changes'] ?? 0),
            ];
        }

        return $results;
    }

    public function fetchAll(string $sql, array $params = []): array
    {
        return $this->query($sql, $params)['rows'];
    }

    public function fetchOne(string $sql, array $params = []): ?array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? null;
    }

    public function execute(string $sql, array $params = []): bool
    {
        $this->query($sql, $params);
        return true;
    }

    public function lastInsertId(): int|string
    {
        return $this->lastInsertId;
    }

    public function getLastError(): ?string
    {
        return $this->lastError;
    }

    public function ping(): bool
    {
        try {
            $row = $this->fetchOne('SELECT 1 AS ok');
            return isset($row['ok']) && (int) $row['ok'] === 1;
        } catch (Throwable $e) {
            $this->lastError = $e->getMessage();
            return false;
        }
    }

    private function normalizeParams(array $params): array
    {
        $normalized = [];
        foreach (array_values($params) as $value) {
            if (is_bool($value)) {
                $normalized[] = $value ? 1 : 0;
            } elseif (is_int($value) || is_float($value) || $value === null) {
                $normalized[] = $value;
            } else {
                $normalized[] = (string) $value;
            }
        }
        return $normalized;
    }

    private function request(array $payload): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($body === false) {
            throw new RuntimeException('Failed to encode D1 request payload: ' . json_last_error_msg());
        }

        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        if (function_exists('curl_init') && extension_loaded('curl')) {
            [$statusCode, $rawResponse] = $this->sendWithCurl($body, $headers);
        } else {
            [$statusCode, $rawResponse] = $this->sendWithStream($body, $headers);
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            $this->lastError = "Invalid JSON response from Cloudflare D1 (HTTP {$statusCode}).";
            throw new RuntimeException($this->lastError);
        }

        if ($statusCode < 200 || $statusCode >= 300 || empty($decoded['success'])) {
            $errors = [];
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                foreach ($decoded['errors'] as $err) {
                    if (is_array($err) && isset($err['message'])) {
                        $errors[] = $err['message'];
                    } elseif (is_string($err)) {
                        $errors[] = $err;
                    }
                }
            }
            $msg = !empty($errors) ? implode('; ', $errors) : "Cloudflare D1 API error (HTTP {$statusCode}).";
            $this->lastError = $msg;
            throw new RuntimeException($msg);
        }

        return $decoded;
    }

    private function sendWithCurl(string $body, array $headers): array
    {
        $ch = curl_init($this->endpoint);
        if ($ch === false) {
            throw new RuntimeException('Failed to initialize cURL session.');
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $response = curl_exec($ch);
        if ($response === false) {
            $err = curl_error($ch);
            curl_close($ch);
            $this->lastError = 'D1 cURL request failed: ' . $err;
            throw new RuntimeException($this->lastError);
        }

        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$statusCode, $response];
    }

    private function sendWithStream(string $body, array $headers): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers) . "\r\nContent-Length: " . strlen($body),
                'content' => $body,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $response = @file_get_contents($this->endpoint, false, $context);
        if ($response === false) {
            $err = error_get_last()['message'] ?? 'Unknown stream error';
            $this->lastError = 'D1 HTTPS stream request failed: ' . $err;
            throw new RuntimeException($this->lastError);
        }

        $statusCode = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $headerLine) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $headerLine, $m)) {
                    $statusCode = (int) $m[1];
                }
            }
        }

        return [$statusCode, $response];
    }
}
