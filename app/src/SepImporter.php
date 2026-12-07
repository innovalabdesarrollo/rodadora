<?php

declare(strict_types=1);

namespace Rodadora;

/**
 * Importa CSV del Catálogo de Centros de Trabajo SEP (Chihuahua).
 * Filtra: Juárez + público + escuela + preescolar/primaria/secundaria + CCT único.
 */
final class SepImporter
{
    private const NIVELES = [
        'preescolar' => ['PREESCOLAR', 'INICIAL'],
        'primaria' => ['PRIMARIA'],
        'secundaria' => ['SECUNDARIA', 'TELESECUNDARIA'],
    ];

    public function __construct(private readonly EscuelaRepository $escuelas)
    {
    }

    /**
     * @return array{inserted_or_updated:int,skipped:int,reasons:array<string,int>}
     */
    public function importFile(string $csvPath): array
    {
        if (!is_readable($csvPath)) {
            throw new \InvalidArgumentException("No se puede leer: {$csvPath}");
        }

        $fh = fopen($csvPath, 'rb');
        if ($fh === false) {
            throw new \RuntimeException('No se abrió el CSV');
        }

        $header = fgetcsv($fh, 0, ',', '"', '\\');
        if ($header === false) {
            fclose($fh);
            throw new \RuntimeException('CSV vacío');
        }
        $header = array_map(static fn ($h) => strtolower(trim((string) $h)), $header);
        $idx = array_flip($header);

        $stats = [
            'inserted_or_updated' => 0,
            'skipped' => 0,
            'reasons' => [
                'no_juarez' => 0,
                'no_publico' => 0,
                'nivel' => 0,
                'no_escuela' => 0,
                'inactivo' => 0,
                'sin_cct' => 0,
            ],
        ];

        $batch = [];
        $useOrm = false;
        try {
            Orm::pdo();
            $useOrm = true;
        } catch (\Throwable) {
            $useOrm = false;
        }

        $flush = function () use (&$batch, &$stats, $useOrm): void {
            if ($batch === []) {
                return;
            }
            if ($useOrm) {
                Orm::db()->table('escuelas')->upsert(
                    $batch,
                    ['cct'],
                    [
                        'nombre', 'nivel', 'sostenimiento', 'turno', 'municipio', 'colonia',
                        'domicilio', 'codigo_postal', 'latitud', 'longitud', 'estatus', 'fuente', 'updated_at',
                    ]
                );
                $stats['inserted_or_updated'] += count($batch);
            } else {
                foreach ($batch as $row) {
                    $this->escuelas->upsertByCct($row);
                    $stats['inserted_or_updated']++;
                }
            }
            $batch = [];
        };

        while (($row = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
            if (count($row) < 3) {
                continue;
            }
            $get = static function (string $key) use ($idx, $row): string {
                if (!isset($idx[$key])) {
                    return '';
                }
                return trim((string) ($row[$idx[$key]] ?? ''));
            };

            $cct = $get('cv_cct');
            if ($cct === '') {
                $stats['skipped']++;
                $stats['reasons']['sin_cct']++;
                continue;
            }

            $mun = mb_strtoupper($get('inmueble_c_nom_mun'), 'UTF-8');
            $munNorm = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú'], ['A', 'E', 'I', 'O', 'U'], $mun);
            if ($munNorm !== 'JUAREZ' && !str_contains($munNorm, 'JUAREZ')) {
                $stats['skipped']++;
                $stats['reasons']['no_juarez']++;
                continue;
            }

            $estatus = mb_strtoupper($get('c_estatus'), 'UTF-8');
            if ($estatus !== '' && $estatus !== 'ACTIVO') {
                $stats['skipped']++;
                $stats['reasons']['inactivo']++;
                continue;
            }

            $tipo = mb_strtoupper($get('c_tipo'), 'UTF-8');
            if ($tipo !== '' && $tipo !== 'ESCUELA') {
                $stats['skipped']++;
                $stats['reasons']['no_escuela']++;
                continue;
            }

            $sost = mb_strtolower($get('sostenimiento_c_control'), 'UTF-8');
            if ($sost === '') {
                $sost = mb_strtolower($get('sostenimiento_c_subcontrol'), 'UTF-8');
            }
            if ($sost !== '' && !str_contains($sost, 'public') && !str_contains($sost, 'públi') && !str_contains($sost, 'publi')) {
                $okPublic = str_contains($sost, 'federal')
                    || str_contains($sost, 'estatal')
                    || str_contains($sost, 'autonom')
                    || str_contains($sost, 'municipal');
                if (!$okPublic) {
                    $stats['skipped']++;
                    $stats['reasons']['no_publico']++;
                    continue;
                }
            }

            // Catálogo nuevo: nivel en servicion1. Catálogo planeación: BÁSICA en n1 y detalle en n2/n3.
            $nivel = $this->mapNivel(
                $get('tiponivelsub_c_servicion2')
                . ' ' . $get('tiponivelsub_c_servicion3')
                . ' ' . $get('tiponivelsub_c_servicion1')
                . ' ' . $get('sostenimiento_c_servicio')
            );
            if ($nivel === null) {
                $stats['skipped']++;
                $stats['reasons']['nivel']++;
                continue;
            }

            $lat = $get('latitud') !== '' ? $get('latitud') : $get('inmueble_latitud');
            $lng = $get('longitud') !== '' ? $get('longitud') : $get('inmueble_longitud');
            $calle = $get('inmueble_c_vialidad_principal');
            $num = $get('inmueble_n_extnum');
            $domicilio = trim($calle . ($num !== '' ? ' ' . $num : ''));
            $turno = $get('c_tuno_01') ?: ($get('c_turno_01') ?: ($get('c_turno_1') ?: null));

            $batch[] = [
                'cct' => $cct,
                'nombre' => $get('c_nombre') ?: $cct,
                'nivel' => $nivel,
                'sostenimiento' => 'público',
                'turno' => $turno,
                'municipio' => 'Juárez',
                'colonia' => $get('inmueble_c_nom_asen') ?: null,
                'domicilio' => $domicilio !== '' ? $domicilio : null,
                'codigo_postal' => $get('inmueble_cv_codigo_postal') ?: null,
                'latitud' => is_numeric($lat) ? (float) $lat : null,
                'longitud' => is_numeric($lng) ? (float) $lng : null,
                'estatus' => $estatus !== '' ? $estatus : 'ACTIVO',
                'fuente' => 'SEP',
                'updated_at' => date('c'),
            ];

            if (count($batch) >= 150) {
                $flush();
            }
        }

        fclose($fh);
        $flush();
        return $stats;
    }

    private function mapNivel(string $servicio): ?string
    {
        $servicio = mb_strtoupper($servicio, 'UTF-8');
        foreach (self::NIVELES as $nivel => $needles) {
            foreach ($needles as $n) {
                if ($servicio !== '' && str_contains($servicio, $n)) {
                    return $nivel;
                }
            }
        }
        return null;
    }
}
