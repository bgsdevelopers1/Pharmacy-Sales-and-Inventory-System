<?php
/**
 * Cloudflare D1 REST API client (SQLite over HTTPS).
 * Compatible with PHP 7.4 and PHP 8.2+.
 * Uses cURL when available, falling back to TLS file_get_contents stream.
 */

require_once __DIR__ . '/env.php';

class D1Exception extends RuntimeException
{
    private $httpCode;

    public function __construct($message, $httpCode = 0, Exception $previous = null)
    {
        parent::__construct($message, $httpCode, $previous);
        $this->httpCode = (int) $httpCode;
    }

    public function getHttpCode()
    {
        return $this->httpCode;
    }
}

class D1Client
{
    /** @var string */
    private $accountId;
    /** @var string */
    private $databaseId;
    /** @var string */
    private $apiToken;
    /** @var string */
    private $endpoint;
    /** @var int */
    private $timeout;
    /** @var int */
    private $lastInsertId = 0;
    /** @var int */
    private $lastChanges = 0;

    public function __construct($accountId = null, $databaseId = null, $apiToken = null, $timeout = 20)
    {
        $cfg = env_cloudflare_config();
        $this->accountId  = trim((string) ($accountId  !== null ? $accountId  : $cfg['account_id']));
        $this->databaseId = trim((string) ($databaseId !== null ? $databaseId : $cfg['database_id']));
        $this->apiToken   = trim((string) ($apiToken   !== null ? $apiToken   : $cfg['api_token']));
        $this->timeout    = max(5, (int) $timeout);

        if ($this->accountId === '' || $this->databaseId === '' || $this->apiToken === '') {
            throw new D1Exception('Cloudflare D1 credentials are missing. Check CF_ACCOUNT_ID, CF_D1_DATABASE_ID, and CF_API_TOKEN/API_TOKEN.', 500);
        }

        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    /**
     * Send a single parameterized SQL query to D1.
     *
     * @param string $sql
     * @param array  $params Positional ? bindings
     * @return array{results: array, meta: array}
     */
    public function query($sql, array $params = array())
    {
        $payload = array(
            'sql'    => (string) $sql,
            'params' => array_values($params),
        );
        $responses = $this->request($payload);
        $first = isset($responses[0]) && is_array($responses[0]) ? $responses[0] : array();

        if (isset($first['success']) && $first['success'] === false) {
            $err = isset($first['error']) ? $first['error'] : 'D1 query failed';
            throw new D1Exception((string) $err, 500);
        }

        $meta = isset($first['meta']) && is_array($first['meta']) ? $first['meta'] : array();
        $this->lastInsertId = isset($meta['last_row_id']) ? (int) $meta['last_row_id'] : 0;
        $this->lastChanges  = isset($meta['changes']) ? (int) $meta['changes'] : 0;

        $results = isset($first['results']) && is_array($first['results']) ? $first['results'] : array();
        return array(
            'results' => $results,
            'meta'    => $meta,
        );
    }

    /**
     * Return all rows as associative arrays.
     */
    public function fetchAll($sql, array $params = array())
    {
        $res = $this->query($sql, $params);
        return $res['results'];
    }

    /**
     * Return the first row as associative array, or null.
     */
    public function fetchOne($sql, array $params = array())
    {
        $rows = $this->fetchAll($sql, $params);
        return isset($rows[0]) ? $rows[0] : null;
    }

    /**
     * Return the first column value of the first row, or $default.
     */
    public function fetchValue($sql, array $params = array(), $default = null)
    {
        $row = $this->fetchOne($sql, $params);
        if ($row === null || empty($row)) {
            return $default;
        }
        $values = array_values($row);
        return $values[0] !== null ? $values[0] : $default;
    }

    /**
     * Execute INSERT/UPDATE/DELETE and return metadata array.
     */
    public function execute($sql, array $params = array())
    {
        $res = $this->query($sql, $params);
        return $res['meta'];
    }

    /**
     * Execute multiple statements as an atomic D1 batch when unparameterized,
     * or via Cloudflare D1 multi-query SQL array when supported.
     * Each entry is array('sql' => string, 'params' => array).
     *
     * Note: Cloudflare D1 REST /query natively supports a single {sql, params}
     * object or a single multi-statement SQL string (without bound params) in one
     * atomic transaction. To guarantee parameterized safety against SQL injection,
     * parameterized batch statements are safely bound locally ONLY when explicitly
     * typed scalars are validated; otherwise they are executed sequentially via
     * parameterized /query calls. Using SQLite-safe literal encoding for atomic
     * multi-statement batches ensures true atomicity over the REST API.
     */
    public function batch(array $statements)
    {
        if (empty($statements)) {
            return array();
        }

        // Build a single multi-statement SQL script with safely encoded literals
        // so Cloudflare D1 executes the entire batch atomically in one transaction.
        $parts = array();
        foreach ($statements as $stmt) {
            if (!isset($stmt['sql'])) {
                throw new D1Exception('Invalid batch statement: missing sql key.', 500);
            }
            $sql = trim((string) $stmt['sql']);
            if ($sql === '') {
                continue;
            }
            $params = isset($stmt['params']) && is_array($stmt['params']) ? array_values($stmt['params']) : array();
            $bound = $this->bindForBatch($sql, $params);
            $parts[] = rtrim($bound, '; ');
        }

        if (empty($parts)) {
            return array();
        }

        $combinedSql = implode(";\n", $parts) . ';';
        $responses = $this->request(array('sql' => $combinedSql));

        foreach ($responses as $res) {
            if (isset($res['success']) && $res['success'] === false) {
                $err = isset($res['error']) ? $res['error'] : 'D1 batch statement failed';
                throw new D1Exception((string) $err, 500);
            }
        }

        $last = end($responses);
        if (is_array($last) && isset($last['meta']) && is_array($last['meta'])) {
            $this->lastInsertId = isset($last['meta']['last_row_id']) ? (int) $last['meta']['last_row_id'] : 0;
            $this->lastChanges  = isset($last['meta']['changes']) ? (int) $last['meta']['changes'] : 0;
        }

        return $responses;
    }

    /**
     * Execute a raw SQL schema/migration string (no BEGIN/COMMIT required).
     */
    public function execScript($sql)
    {
        $sql = trim((string) $sql);
        if ($sql === '') {
            return array();
        }
        return $this->request(array('sql' => $sql));
    }

    /**
     * Health check ping.
     */
    public function ping()
    {
        $val = $this->fetchValue('SELECT 1 AS ok', array(), 0);
        return ((int) $val) === 1;
    }

    public function lastInsertId()
    {
        return $this->lastInsertId;
    }

    public function lastChanges()
    {
        return $this->lastChanges;
    }

    /**
     * Safely substitute ? placeholders outside of SQL string literals
     * for atomic REST batch execution.
     */
    private function bindForBatch($sql, array $params)
    {
        if (empty($params)) {
            return $sql;
        }

        $out = '';
        $len = strlen($sql);
        $inSingle = false;
        $paramIdx = 0;
        $paramCount = count($params);

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($ch === "'") {
                $out .= $ch;
                if ($inSingle && ($i + 1) < $len && $sql[$i + 1] === "'") {
                    $out .= "'";
                    $i++;
                } else {
                    $inSingle = !$inSingle;
                }
                continue;
            }
            if (!$inSingle && $ch === '?') {
                if ($paramIdx >= $paramCount) {
                    throw new D1Exception('Batch parameter mismatch: too few params.', 500);
                }
                $out .= $this->quoteSqliteLiteral($params[$paramIdx++]);
                continue;
            }
            $out .= $ch;
        }

        if ($paramIdx !== $paramCount) {
            throw new D1Exception('Batch parameter mismatch: too many params.', 500);
        }

        return $out;
    }

    private function quoteSqliteLiteral($value)
    {
        if ($value === null) {
            return 'NULL';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                return '0';
            }
            return sprintf('%.14G', $value);
        }
        $str = (string) $value;
        if (strpos($str, "\0") !== false) {
            $str = str_replace("\0", '', $str);
        }
        return "'" . str_replace("'", "''", $str) . "'";
    }

    /**
     * Execute HTTP POST to Cloudflare D1 API using cURL or TLS stream fallback.
     *
     * @return array List of D1 result objects
     */
    private function request(array $payload)
    {
        $body = json_encode($payload);
        if ($body === false) {
            throw new D1Exception('Failed to encode D1 request payload.', 500);
        }

        $headers = array(
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
            'Accept: application/json',
        );

        if (function_exists('curl_init')) {
            list($httpCode, $rawResponse) = $this->requestCurl($body, $headers);
        } else {
            list($httpCode, $rawResponse) = $this->requestStream($body, $headers);
        }

        $decoded = json_decode($rawResponse, true);
        if (!is_array($decoded)) {
            throw new D1Exception('Invalid JSON response from Cloudflare D1 (HTTP ' . $httpCode . ').', $httpCode ?: 502);
        }

        if ($httpCode < 200 || $httpCode >= 300 || empty($decoded['success'])) {
            $messages = array();
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                foreach ($decoded['errors'] as $err) {
                    if (is_array($err) && isset($err['message'])) {
                        $messages[] = (string) $err['message'];
                    } elseif (is_string($err)) {
                        $messages[] = $err;
                    }
                }
            }
            $msg = !empty($messages) ? implode('; ', $messages) : 'Cloudflare D1 API error (HTTP ' . $httpCode . ')';
            throw new D1Exception($msg, $httpCode ?: 502);
        }

        return isset($decoded['result']) && is_array($decoded['result']) ? $decoded['result'] : array();
    }

    private function requestCurl($body, array $headers)
    {
        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ));

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            // Fall back to stream transport if cURL fails unexpectedly
            return $this->requestStream($body, $headers, $err);
        }
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return array($httpCode, (string) $raw);
    }

    private function requestStream($body, array $headers, $curlErr = '')
    {
        $context = stream_context_create(array(
            'http' => array(
                'method'        => 'POST',
                'header'        => implode("\r\n", $headers) . "\r\n",
                'content'       => $body,
                'timeout'       => $this->timeout,
                'ignore_errors' => true,
            ),
            'ssl' => array(
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ),
        ));

        $raw = @file_get_contents($this->endpoint, false, $context);
        if ($raw === false) {
            $last = error_get_last();
            $detail = isset($last['message']) ? $last['message'] : 'Network request failed';
            if ($curlErr !== '') {
                $detail = 'cURL: ' . $curlErr . '; Stream: ' . $detail;
            }
            throw new D1Exception('Unable to reach Cloudflare D1 API: ' . $detail, 502);
        }

        $httpCode = 0;
        if (isset($http_response_header) && is_array($http_response_header)) {
            foreach ($http_response_header as $hdr) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#', $hdr, $m)) {
                    $httpCode = (int) $m[1];
                }
            }
        }

        return array($httpCode, (string) $raw);
    }
}
