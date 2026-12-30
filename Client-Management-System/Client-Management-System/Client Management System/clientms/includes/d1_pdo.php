<?php
/**
 * Cloudflare D1 PDO-compatible adapter for PHP.
 * Drop-in replacement for MySQL PDO using the Cloudflare D1 REST API.
 */

if (!function_exists('cms_load_dotenv')) {
    function cms_load_dotenv(): void
    {
        $candidates = [
            dirname(__DIR__) . '/.env',
            dirname(__DIR__, 5) . '/.env',
        ];
        foreach ($candidates as $envFile) {
            if (!is_file($envFile) || !is_readable($envFile)) {
                continue;
            }
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if ($lines === false) {
                continue;
            }
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                $pos = strpos($line, '=');
                if ($pos === false) {
                    continue;
                }
                $key = trim(substr($line, 0, $pos));
                $val = trim(substr($line, $pos + 1));
                if (
                    (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
                    (str_starts_with($val, "'") && str_ends_with($val, "'"))
                ) {
                    $val = substr($val, 1, -1);
                }
                if ($key !== '' && getenv($key) === false) {
                    putenv("$key=$val");
                    $_ENV[$key] = $val;
                    $_SERVER[$key] = $val;
                }
            }
            break;
        }
    }
}

if (!function_exists('cms_env')) {
    function cms_env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string)$val;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string)$_ENV[$key];
        }
        if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return (string)$_SERVER[$key];
        }
        return $default;
    }
}

class D1PDOStatement
{
    private D1PDO $pdo;
    private string $sql;
    /** @var array<string|int, mixed> */
    private array $boundRefs = [];
    /** @var array<string|int, mixed> */
    private array $boundValues = [];
    /** @var array<string|int, int> */
    private array $boundTypes = [];
    /** @var array<int, array<string, mixed>> */
    private array $results = [];
    /** @var array<string, mixed> */
    private array $meta = [];
    private int $cursor = 0;

    public function __construct(D1PDO $pdo, string $sql)
    {
        $this->pdo = $pdo;
        $this->sql = $sql;
    }

    public function bindParam(string|int $param, mixed &$var, int $type = PDO::PARAM_STR): bool
    {
        $key = $this->normalizeParamKey($param);
        unset($this->boundValues[$key]);
        $this->boundRefs[$key] = &$var;
        $this->boundTypes[$key] = $type;
        return true;
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $key = $this->normalizeParamKey($param);
        unset($this->boundRefs[$key]);
        $this->boundValues[$key] = $value;
        $this->boundTypes[$key] = $type;
        return true;
    }

    public function execute(?array $params = null): bool
    {
        $this->cursor = 0;
        $this->results = [];
        $this->meta = [];

        [$compiledSql, $positionalParams] = $this->compileSql($params);
        $queryResult = $this->pdo->executeQuery($compiledSql, $positionalParams);

        $this->results = $queryResult['results'] ?? [];
        $this->meta = $queryResult['meta'] ?? [];
        return true;
    }

    /**
     * @return array<int, mixed>
     */
    public function fetchAll(int $mode = PDO::FETCH_OBJ): array
    {
        $rows = [];
        foreach ($this->results as $row) {
            $rows[] = $this->formatRow($row, $mode);
        }
        $this->cursor = count($this->results);
        return $rows;
    }

    public function fetch(int $mode = PDO::FETCH_OBJ): mixed
    {
        if (!isset($this->results[$this->cursor])) {
            return false;
        }
        $row = $this->results[$this->cursor];
        $this->cursor++;
        return $this->formatRow($row, $mode);
    }

    public function fetchColumn(int $column = 0): mixed
    {
        $row = $this->fetch(PDO::FETCH_NUM);
        if ($row === false) {
            return false;
        }
        return $row[$column] ?? false;
    }

    public function rowCount(): int
    {
        if (preg_match('/^\s*(SELECT|WITH|PRAGMA|EXPLAIN)\b/i', $this->sql)) {
            return count($this->results);
        }
        return (int)($this->meta['changes'] ?? 0);
    }

    private function normalizeParamKey(string|int $param): string|int
    {
        if (is_int($param)) {
            return $param;
        }
        return str_starts_with($param, ':') ? $param : ':' . $param;
    }

    private function castValue(mixed $val, int $type): mixed
    {
        if ($val === null || $type === PDO::PARAM_NULL) {
            return null;
        }
        if ($type === PDO::PARAM_INT) {
            return (int)$val;
        }
        if ($type === PDO::PARAM_BOOL) {
            return (bool)$val ? 1 : 0;
        }
        return (string)$val;
    }

    /**
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function compileSql(?array $inputParams): array
    {
        $values = [];
        foreach ($this->boundValues as $k => $v) {
            $values[$k] = $this->castValue($v, $this->boundTypes[$k] ?? PDO::PARAM_STR);
        }
        foreach ($this->boundRefs as $k => &$ref) {
            $values[$k] = $this->castValue($ref, $this->boundTypes[$k] ?? PDO::PARAM_STR);
        }
        unset($ref);

        if ($inputParams !== null) {
            foreach ($inputParams as $k => $v) {
                $key = is_int($k) ? ($k + 1) : $this->normalizeParamKey($k);
                $values[$key] = $v;
            }
        }

        $sql = $this->sql;
        $len = strlen($sql);
        $out = '';
        $positional = [];
        $qIndex = 1;
        $inSingle = false;
        $inDouble = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            if ($ch === "'" && !$inDouble) {
                if ($inSingle && $i + 1 < $len && $sql[$i + 1] === "'") {
                    $out .= "''";
                    $i++;
                    continue;
                }
                $inSingle = !$inSingle;
                $out .= $ch;
                continue;
            }
            if ($ch === '"' && !$inSingle) {
                if ($inDouble && $i + 1 < $len && $sql[$i + 1] === '"') {
                    $out .= '""';
                    $i++;
                    continue;
                }
                $inDouble = !$inDouble;
                $out .= $ch;
                continue;
            }

            if (!$inSingle && !$inDouble) {
                if ($ch === '?') {
                    $out .= '?';
                    $positional[] = $values[$qIndex] ?? null;
                    $qIndex++;
                    continue;
                }
                if ($ch === ':' && $i + 1 < $len && preg_match('/[A-Za-z0-9_]/', $sql[$i + 1])) {
                    $j = $i + 1;
                    while ($j < $len && preg_match('/[A-Za-z0-9_]/', $sql[$j])) {
                        $j++;
                    }
                    $name = substr($sql, $i, $j - $i);
                    $out .= '?';
                    if (!array_key_exists($name, $values)) {
                        throw new PDOException("Missing bound parameter: $name");
                    }
                    $positional[] = $values[$name];
                    $i = $j - 1;
                    continue;
                }
            }

            $out .= $ch;
        }

        return [$out, $positional];
    }

    private function formatRow(array $row, int $mode): mixed
    {
        return match ($mode) {
            PDO::FETCH_ASSOC => $row,
            PDO::FETCH_NUM => array_values($row),
            PDO::FETCH_BOTH => array_merge($row, array_values($row)),
            default => (object)$row,
        };
    }
}

class D1PDO
{
    private string $accountId;
    private string $databaseId;
    private string $apiToken;
    private int|string $lastInsertId = 0;

    public function __construct(string $accountId, string $databaseId, string $apiToken)
    {
        $this->accountId = $accountId;
        $this->databaseId = $databaseId;
        $this->apiToken = $apiToken;
    }

    public function prepare(string $sql): D1PDOStatement
    {
        return new D1PDOStatement($this, $sql);
    }

    public function query(string $sql): D1PDOStatement
    {
        $stmt = $this->prepare($sql);
        $stmt->execute();
        return $stmt;
    }

    public function exec(string $sql): int
    {
        $stmt = $this->prepare($sql);
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function lastInsertId(?string $name = null): string
    {
        return (string)$this->lastInsertId;
    }

    /**
     * @param array<int, mixed> $params
     * @return array<string, mixed>
     */
    public function executeQuery(string $sql, array $params = []): array
    {
        $url = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );

        $payload = ['sql' => $sql];
        if (!empty($params)) {
            $payload['params'] = array_values($params);
        }

        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE);
        if ($jsonBody === false) {
            throw new PDOException('Failed to encode D1 query payload.');
        }

        [$statusCode, $rawResponse] = $this->postJson($url, $jsonBody);
        $decoded = json_decode($rawResponse, true);

        if (!is_array($decoded) || empty($decoded['success']) || $statusCode >= 400) {
            $errMsg = 'Cloudflare D1 request failed';
            if (is_array($decoded) && !empty($decoded['errors'][0]['message'])) {
                $errMsg .= ': ' . $decoded['errors'][0]['message'];
            } elseif ($rawResponse !== '') {
                $errMsg .= " (HTTP $statusCode): $rawResponse";
            }
            throw new PDOException($errMsg);
        }

        $firstResult = $decoded['result'][0] ?? [];
        if (isset($firstResult['meta']['last_row_id']) && (int)$firstResult['meta']['last_row_id'] > 0) {
            $this->lastInsertId = (int)$firstResult['meta']['last_row_id'];
        }

        return $firstResult;
    }

    /**
     * @return array{0: int, 1: string}
     */
    private function postJson(string $url, string $jsonBody): array
    {
        $headers = [
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
        ];

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $jsonBody,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 20,
            ]);
            $response = curl_exec($ch);
            if ($response === false) {
                $err = curl_error($ch);
                curl_close($ch);
                throw new PDOException('Cloudflare D1 cURL error: ' . $err);
            }
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return [$status, (string)$response];
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers) . "\r\n",
                'content' => $jsonBody,
                'timeout' => 20,
                'ignore_errors' => true,
            ],
        ]);
        $response = @file_get_contents($url, false, $context);
        if ($response === false) {
            throw new PDOException('Cloudflare D1 HTTP request failed.');
        }
        $status = 200;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $status = (int)$m[1];
        }
        return [$status, (string)$response];
    }
}
