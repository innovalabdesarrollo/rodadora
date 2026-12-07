<?php

declare(strict_types=1);

namespace Rodadora;

use RuntimeException;

/**
 * Descarga una fuente configurada (CSV/JSON/API con credenciales) y hace upsert al padrón.
 */
final class FuenteSync
{
    private const NIVELES = [
        'preescolar' => ['PREESCOLAR', 'INICIAL'],
        'primaria' => ['PRIMARIA'],
        'secundaria' => ['SECUNDARIA', 'TELESECUNDARIA'],
    ];

    public function __construct(
        private readonly EscuelaRepository $escuelas,
        private readonly FuenteRepository $fuentes,
    ) {
    }

    /** @return array{inserted_or_updated:int,skipped:int,message:string} */
    public function sync(int $fuenteId): array
    {
        $fuente = $this->fuentes->find($fuenteId);
        if (!$fuente) {
            throw new RuntimeException('Fuente no encontrada');
        }

        try {
            $raw = $this->fetch($fuente);
            $tipo = (string) $fuente['tipo'];
            $fieldMap = $this->asArray($fuente['field_map'] ?? []);
            $filtros = $this->asArray($fuente['filtros_json'] ?? []);

            $stats = $tipo === 'json_api'
                ? $this->ingestJson($raw, $fieldMap, $filtros, (string) ($fuente['codigo'] ?? 'API'))
                : $this->ingestCsv($raw, $fieldMap, $filtros, (string) ($fuente['codigo'] ?? 'CSV'));

            $msg = sprintf(
                'OK: %d upsert, %d omitidas',
                $stats['inserted_or_updated'],
                $stats['skipped']
            );
            $this->fuentes->markSync($fuenteId, true, $msg);
            return $stats + ['message' => $msg];
        } catch (\Throwable $e) {
            $this->fuentes->markSync($fuenteId, false, $e->getMessage());
            throw $e;
        }
    }

    /** @param array<string,mixed> $fuente */
    private function fetch(array $fuente): string
    {
        $tipo = (string) $fuente['tipo'];
        if ($tipo === 'archivo_local') {
            $path = (string) ($fuente['url'] ?? '');
            if ($path === '' || !is_readable($path)) {
                // permitir rutas relativas a app/data
                $alt = dirname(__DIR__) . '/data/' . ltrim($path, '/');
                if (is_readable($alt)) {
                    $path = $alt;
                } else {
                    throw new RuntimeException('Archivo local no legible: ' . ($fuente['url'] ?? ''));
                }
            }
            $data = file_get_contents($path);
            if ($data === false) {
                throw new RuntimeException('No se pudo leer el archivo local');
            }
            return $data;
        }

        $url = (string) ($fuente['url'] ?? '');
        if ($url === '') {
            throw new RuntimeException('La fuente no tiene URL');
        }

        $authTipo = (string) ($fuente['auth_tipo'] ?? 'none');
        if ($authTipo === 'query_param') {
            $param = (string) ($fuente['auth_query_param'] ?? 'api_key');
            $secret = (string) ($fuente['auth_secreto'] ?? '');
            $sep = str_contains($url, '?') ? '&' : '?';
            $url .= $sep . rawurlencode($param) . '=' . rawurlencode($secret);
        }

        $headers = ['Accept: text/csv, application/json, */*'];
        if ($authTipo === 'bearer') {
            $headers[] = 'Authorization: Bearer ' . (string) ($fuente['auth_secreto'] ?? '');
        } elseif ($authTipo === 'api_key_header') {
            $name = (string) ($fuente['auth_header_name'] ?? 'X-API-Key');
            $headers[] = $name . ': ' . (string) ($fuente['auth_secreto'] ?? '');
        } elseif ($authTipo === 'basic') {
            $user = (string) ($fuente['auth_usuario'] ?? '');
            $pass = (string) ($fuente['auth_secreto'] ?? '');
            $headers[] = 'Authorization: Basic ' . base64_encode($user . ':' . $pass);
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new RuntimeException('cURL no disponible');
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => 'RodadoraPadron/1.0',
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            throw new RuntimeException('Error al descargar fuente: ' . $err);
        }
        if ($code >= 400) {
            throw new RuntimeException('HTTP ' . $code . ' al consultar la fuente. Si es datos.gob.mx (403), descarga el CSV a mano y usa tipo archivo_local.');
        }
        return $body;
    }

    /**
     * @param array<string,string> $fieldMap
     * @param array<string,mixed> $filtros
     * @return array{inserted_or_updated:int,skipped:int}
     */
    private function ingestCsv(string $raw, array $fieldMap, array $filtros, string $fuenteCodigo): array
    {
        $fh = fopen('php://temp', 'r+b');
        if ($fh === false) {
            throw new RuntimeException('No se pudo abrir buffer CSV');
        }
        fwrite($fh, $raw);
        rewind($fh);
        $header = fgetcsv($fh);
        if ($header === false) {
            fclose($fh);
            throw new RuntimeException('CSV vacío');
        }
        $header = array_map(static fn ($h) => strtolower(trim((string) $h)), $header);
        $idx = array_flip($header);
        $stats = ['inserted_or_updated' => 0, 'skipped' => 0];

        while (($row = fgetcsv($fh)) !== false) {
            $assoc = [];
            foreach ($idx as $name => $i) {
                $assoc[$name] = trim((string) ($row[$i] ?? ''));
            }
            if ($this->upsertMapped($assoc, $fieldMap, $filtros, $fuenteCodigo)) {
                $stats['inserted_or_updated']++;
            } else {
                $stats['skipped']++;
            }
        }
        fclose($fh);
        return $stats;
    }

    /**
     * @param array<string,string> $fieldMap
     * @param array<string,mixed> $filtros
     * @return array{inserted_or_updated:int,skipped:int}
     */
    private function ingestJson(string $raw, array $fieldMap, array $filtros, string $fuenteCodigo): array
    {
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new RuntimeException('JSON inválido de la API');
        }
        // admite lista directa o { data: [] } / { results: [] }
        $list = $decoded;
        foreach (['data', 'results', 'items', 'records'] as $k) {
            if (isset($decoded[$k]) && is_array($decoded[$k])) {
                $list = $decoded[$k];
                break;
            }
        }
        if (!array_is_list($list)) {
            throw new RuntimeException('La API no devolvió una lista de escuelas');
        }

        $stats = ['inserted_or_updated' => 0, 'skipped' => 0];
        foreach ($list as $item) {
            if (!is_array($item)) {
                $stats['skipped']++;
                continue;
            }
            $flat = [];
            foreach ($item as $k => $v) {
                $flat[strtolower((string) $k)] = is_scalar($v) || $v === null ? (string) ($v ?? '') : json_encode($v);
            }
            if ($this->upsertMapped($flat, $fieldMap, $filtros, $fuenteCodigo)) {
                $stats['inserted_or_updated']++;
            } else {
                $stats['skipped']++;
            }
        }
        return $stats;
    }

    /**
     * @param array<string,string> $assoc keys already lowercased
     * @param array<string,string> $fieldMap
     * @param array<string,mixed> $filtros
     */
    private function upsertMapped(array $assoc, array $fieldMap, array $filtros, string $fuenteCodigo): bool
    {
        $get = static function (string $logical) use ($assoc, $fieldMap): string {
            $remote = strtolower((string) ($fieldMap[$logical] ?? $logical));
            return trim((string) ($assoc[$remote] ?? ''));
        };

        $cct = $get('cct');
        $nombre = $get('nombre');
        if ($cct === '' || $nombre === '') {
            return false;
        }

        $municipio = $get('municipio');
        $munWanted = (string) ($filtros['municipio'] ?? 'Juárez');
        if ($municipio !== '') {
            $norm = $this->fold($municipio);
            $want = $this->fold($munWanted);
            if ($norm !== $want && !str_contains($norm, $want)) {
                return false;
            }
        }

        if (!empty($filtros['solo_publico'])) {
            $sost = $this->fold($get('sostenimiento'));
            if ($sost !== '' && !str_contains($sost, 'public') && !str_contains($sost, 'federal')
                && !str_contains($sost, 'estatal') && !str_contains($sost, 'municipal')) {
                return false;
            }
        }

        $tipoCt = strtoupper($get('tipo_ct'));
        if ($tipoCt !== '' && $tipoCt !== 'ESCUELA') {
            return false;
        }

        $estatus = strtoupper($get('estatus'));
        if ($estatus !== '' && $estatus !== 'ACTIVO') {
            return false;
        }

        $nivelRaw = strtoupper($get('nivel'));
        $nivel = $this->mapNivel($nivelRaw);
        if ($nivel === null) {
            return false;
        }
        $allowed = $filtros['niveles'] ?? ['preescolar', 'primaria', 'secundaria'];
        if (is_array($allowed) && !in_array($nivel, $allowed, true)) {
            return false;
        }

        $lat = $get('latitud');
        $lng = $get('longitud');

        $this->escuelas->upsertByCct([
            'cct' => $cct,
            'nombre' => $nombre,
            'nivel' => $nivel,
            'sostenimiento' => 'público',
            'turno' => $get('turno') ?: null,
            'municipio' => $munWanted,
            'colonia' => $get('colonia') ?: null,
            'domicilio' => $get('domicilio') ?: null,
            'codigo_postal' => $get('codigo_postal') ?: null,
            'latitud' => is_numeric($lat) ? $lat : null,
            'longitud' => is_numeric($lng) ? $lng : null,
            'estatus' => $estatus !== '' ? $estatus : 'ACTIVO',
            'fuente' => $fuenteCodigo,
        ]);
        return true;
    }

    private function mapNivel(string $servicio): ?string
    {
        foreach (self::NIVELES as $nivel => $needles) {
            foreach ($needles as $n) {
                if ($servicio !== '' && str_contains($servicio, $n)) {
                    return $nivel;
                }
            }
        }
        // si ya viene normalizado
        $low = strtolower($servicio);
        if (in_array($low, ['preescolar', 'primaria', 'secundaria'], true)) {
            return $low;
        }
        return null;
    }

    private function fold(string $s): string
    {
        $s = mb_strtoupper($s, 'UTF-8');
        return str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü'], ['A', 'E', 'I', 'O', 'U', 'U'], $s);
    }

    /** @param mixed $v @return array<string,mixed> */
    private function asArray(mixed $v): array
    {
        if (is_array($v)) {
            return $v;
        }
        if (is_string($v) && $v !== '') {
            $d = json_decode($v, true);
            return is_array($d) ? $d : [];
        }
        return [];
    }
}
