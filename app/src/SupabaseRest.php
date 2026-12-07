<?php

declare(strict_types=1);

namespace Rodadora;

use RuntimeException;

/**
 * Cliente mínimo PostgREST (Supabase). Sirve en cPanel sin extensión pgsql.
 */
final class SupabaseRest
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $serviceKey,
    ) {
    }

    /**
     * @param array<string, string|int|bool> $query
     * @return list<array<string, mixed>>|array<string, mixed>
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        array $extraHeaders = [],
    ): array {
        $url = rtrim($this->baseUrl, '/') . '/rest/v1/' . ltrim($path, '/');
        if ($query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $headers = array_merge([
            'apikey: ' . $this->serviceKey,
            'Authorization: Bearer ' . $this->serviceKey,
            'Content-Type: application/json',
            'Accept: application/json',
        ], $extraHeaders);

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('No se pudo iniciar cURL');
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 60,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE);
        }
        curl_setopt_array($ch, $opts);

        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Error cURL Supabase: ' . $err);
        }

        $decoded = json_decode($raw, true);
        if ($code >= 400) {
            $msg = is_array($decoded) ? ($decoded['message'] ?? $decoded['error'] ?? $raw) : $raw;
            throw new RuntimeException('Supabase HTTP ' . $code . ': ' . $msg);
        }

        if ($decoded === null && $raw !== '' && $raw !== 'null') {
            throw new RuntimeException('Respuesta JSON inválida de Supabase');
        }

        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, string|int|bool> $query */
    public function get(string $table, array $query = [], array $headers = []): array
    {
        $rows = $this->request('GET', $table, $query, null, $headers);
        return array_is_list($rows) ? $rows : [$rows];
    }

    /** @param array<string, mixed>|list<array<string, mixed>> $row */
    public function upsert(string $table, array $row, string $onConflict): array
    {
        $payload = array_is_list($row) ? $row : [$row];
        return $this->request(
            'POST',
            $table,
            ['on_conflict' => $onConflict],
            $payload,
            ['Prefer: resolution=merge-duplicates,return=representation'],
        );
    }

    /** @param array<string, mixed> $row */
    public function insert(string $table, array $row): array
    {
        return $this->request('POST', $table, [], [$row], [
            'Prefer: return=representation',
        ]);
    }

    /**
     * Conteo exacto vía Prefer: count=exact (PostgREST).
     * @param array<string, string|int|bool> $query
     */
    public function count(string $table, array $query = []): int
    {
        // Usar "*" (no asumir columna "id": p.ej. escuela_problematica es PK compuesta)
        $query = array_merge(['select' => '*'], $query);
        $url = rtrim($this->baseUrl, '/') . '/rest/v1/' . ltrim($table, '/')
            . '?' . http_build_query($query);

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('No se pudo iniciar cURL');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_NOBODY => false,
            CURLOPT_CUSTOMREQUEST => 'HEAD',
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $this->serviceKey,
                'Authorization: Bearer ' . $this->serviceKey,
                'Prefer: count=exact',
                'Range: 0-0',
            ],
            CURLOPT_TIMEOUT => 30,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        if (is_string($raw) && preg_match('/content-range:\s*(?:\d+-\d+|\*)\/(\d+|\*)/i', $raw, $m)) {
            return $m[1] === '*' ? 0 : (int) $m[1];
        }
        return $this->countViaGet($table, $query);
    }

    /** @param array<string, string|int|bool> $query */
    private function countViaGet(string $table, array $query): int
    {
        $url = rtrim($this->baseUrl, '/') . '/rest/v1/' . ltrim($table, '/')
            . '?' . http_build_query(array_merge($query, ['select' => '*', 'limit' => 1]));
        $ch = curl_init($url);
        if ($ch === false) {
            return 0;
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_HTTPHEADER => [
                'apikey: ' . $this->serviceKey,
                'Authorization: Bearer ' . $this->serviceKey,
                'Prefer: count=exact',
                'Range: 0-0',
            ],
            CURLOPT_TIMEOUT => 30,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        if (is_string($raw) && preg_match('/content-range:\s*(?:\d+-\d+|\*)\/(\d+|\*)/i', $raw, $m)) {
            return $m[1] === '*' ? 0 : (int) $m[1];
        }
        return 0;
    }
}

