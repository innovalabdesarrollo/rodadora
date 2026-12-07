#!/bin/sh
set -eu

cd /var/www/app

# Genera config/env.php desde variables de entorno (Render)
php -r '
$path = "config/env.php";
if (is_file($path) && getenv("RENDER") !== "true" && getenv("FORCE_ENV_FROM_PROCESS") !== "1") {
    // En local con archivo ya presente, no sobrescribir
    exit(0);
}
$required = ["SUPABASE_URL", "SUPABASE_SERVICE_ROLE_KEY"];
foreach ($required as $k) {
    if (!getenv($k)) {
        fwrite(STDERR, "Falta variable de entorno: {$k}\n");
        exit(1);
    }
}
$config = [
    "driver" => getenv("DB_DRIVER") ?: "supabase",
    "supabase" => [
        "url" => rtrim((string) getenv("SUPABASE_URL"), "/"),
        "anon_key" => (string) (getenv("SUPABASE_ANON_KEY") ?: ""),
        "service_role_key" => (string) getenv("SUPABASE_SERVICE_ROLE_KEY"),
        "database_url" => (string) (getenv("DATABASE_URL") ?: getenv("SUPABASE_DB_URL") ?: ""),
    ],
    "mysql" => [
        "host" => (string) (getenv("MYSQL_HOST") ?: "localhost"),
        "port" => (int) (getenv("MYSQL_PORT") ?: 3306),
        "name" => (string) (getenv("MYSQL_DATABASE") ?: ""),
        "user" => (string) (getenv("MYSQL_USER") ?: ""),
        "pass" => (string) (getenv("MYSQL_PASSWORD") ?: ""),
        "charset" => "utf8mb4",
    ],
    "app" => [
        "name" => "La Rodadora — Padrón de escuelas",
        "municipio" => "Juárez",
        "entidad" => "Chihuahua",
        "timezone" => (string) (getenv("APP_TIMEZONE") ?: "America/Ciudad_Juarez"),
        "session_name" => (string) (getenv("SESSION_NAME") ?: "rodadora_sess"),
        "cors_origins" => (string) (getenv("CORS_ORIGINS") ?: "*"),
    ],
];
$code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($config, true) . ";\n";
if (file_put_contents($path, $code) === false) {
    fwrite(STDERR, "No se pudo escribir config/env.php\n");
    exit(1);
}
'

PORT="${PORT:-10000}"
exec php -S "0.0.0.0:${PORT}" -t public
