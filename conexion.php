
<?php
$host = getenv("DB_HOST") ?: "localhost";
$usuario = getenv("DB_USER") ?: "root";
$contrasena = getenv("DB_PASSWORD") ?: "";
$base_datos = getenv("DB_NAME") ?: "arkangel_eventos";

$conexion = new mysqli(
    $host,
    $usuario,
    $contrasena,
    $base_datos
);

if ($conexion->connect_error) {
    http_response_code(500);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode([
        "ok" => false,
        "mensaje" => "Error de conexión a la base de datos."
    ]);
    exit;
}

$conexion->set_charset("utf8mb4");
