<?php

declare(strict_types=1);

/**
 * Copia a config/env.php (no subir a git).
 *
 * driver:
 *   - supabase  → ahora (PostgREST; no requiere pdo_pgsql en cPanel)
 *   - mysql     → migración futura al MariaDB/MySQL del control panel
 */
return [
    'driver' => 'supabase',

    'supabase' => [
        // Project Settings → API
        'url' => 'https://TU_PROJECT_REF.supabase.co',
        'anon_key' => 'eyJ...',
        // Preferible en servidor (bypass RLS). Nunca en el navegador.
        'service_role_key' => 'eyJ...',
        // Opcional: conexión directa Postgres (solo si tienes pdo_pgsql)
        // 'database_url' => 'postgresql://postgres.TU_REF:PASSWORD@aws-0-us-west-1.pooler.supabase.com:5432/postgres',
    ],

    // Para cuando migren al hosting (mismo modelo de tablas)
    'mysql' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'rodadora_padron',
        'user' => 'usuario_cpanel',
        'pass' => 'cambia_esto',
        'charset' => 'utf8mb4',
    ],

    'app' => [
        'name' => 'La Rodadora — Padrón de escuelas',
        'municipio' => 'Juárez',
        'entidad' => 'Chihuahua',
        'timezone' => 'America/Ciudad_Juarez',
    ],
];
