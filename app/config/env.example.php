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
        // Obligatorio para migraciones (php bin/migrate.php) y Orm/Capsule.
        // Settings → Database → Connection string → URI (pooler, modo Session, puerto 5432).
        'database_url' => 'postgresql://postgres.TU_REF:PASSWORD@aws-1-REGION.pooler.supabase.com:5432/postgres?sslmode=require',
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
        'session_name' => 'rodadora_sess',
        // Render: pon tu URL https://xxx.onrender.com (o *). Varias: separadas por coma.
        'cors_origins' => '*',
    ],
];

/*
 * Variables de entorno en Render (el entrypoint genera config/env.php):
 *   SUPABASE_URL
 *   SUPABASE_ANON_KEY
 *   SUPABASE_SERVICE_ROLE_KEY
 *   DATABASE_URL          (URI pooler session :5432)
 *   CORS_ORIGINS          (ej. https://rodadora-padron.onrender.com)
 *   DB_DRIVER=supabase
 *   APP_TIMEZONE=America/Ciudad_Juarez
 */
