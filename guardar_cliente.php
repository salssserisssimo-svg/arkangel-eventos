<?php
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["ok" => false, "mensaje" => "Método no permitido."]);
    exit;
}

$host = "localhost";
$usuario = "root";
$contrasena = "";
$base_datos = "gran_dia_eventos";

$conexion = new mysqli($host, $usuario, $contrasena, $base_datos);
if ($conexion->connect_error) {
    http_response_code(500);
    echo json_encode(["ok" => false, "mensaje" => "Error de conexión a MySQL: " . $conexion->connect_error]);
    exit;
}

$conexion->set_charset("utf8mb4");

$nombre = trim($_POST["nombre"] ?? "");
$correo = trim($_POST["correo"] ?? "");
$telefono = trim($_POST["telefono"] ?? "");
$tipo_evento = trim($_POST["tipo_evento"] ?? "");
$fecha_evento = trim($_POST["fecha_evento"] ?? "");
$invitados_raw = trim($_POST["invitados"] ?? "");
$detalles = trim($_POST["detalles"] ?? "");

if ($nombre === "" || $correo === "" || $tipo_evento === "") {
    echo json_encode(["ok" => false, "mensaje" => "Por favor, completa nombre, correo y tipo de evento."]);
    $conexion->close();
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["ok" => false, "mensaje" => "Por favor, introduce un correo electrónico válido."]);
    $conexion->close();
    exit;
}

$fecha_sql = ($fecha_evento !== "") ? $fecha_evento : null;
$invitados_sql = ($invitados_raw !== "" && is_numeric($invitados_raw) && (int)$invitados_raw > 0) ? (int)$invitados_raw : null;
$telefono_sql = ($telefono !== "") ? $telefono : null;
$detalles_sql = ($detalles !== "") ? $detalles : null;

$sql = "INSERT INTO clientes (nombre, correo, telefono, tipo_evento, fecha_evento, invitados, detalles)
        VALUES (?, ?, ?, ?, ?, ?, ?)";

$stmt = $conexion->prepare($sql);
if (!$stmt) {
    http_response_code(500);
    echo json_encode(["ok" => false, "mensaje" => "Error al preparar la consulta: " . $conexion->error]);
    $conexion->close();
    exit;
}

$stmt->bind_param(
    "sssssis",
    $nombre,
    $correo,
    $telefono_sql,
    $tipo_evento,
    $fecha_sql,
    $invitados_sql,
    $detalles_sql
);

if ($stmt->execute()) {
    echo json_encode([
        "ok" => true,
        "mensaje" => "¡Cliente \"$nombre\" guardado en la base de datos!",
        "cliente" => [
            "id" => $stmt->insert_id,
            "nombre" => $nombre,
            "correo" => $correo,
            "telefono" => $telefono_sql,
            "tipo_evento" => $tipo_evento,
            "fecha_evento" => $fecha_sql,
            "invitados" => $invitados_sql,
            "detalles" => $detalles_sql
        ]
    ]);
} else {
    http_response_code(500);
    echo json_encode(["ok" => false, "mensaje" => "Error al guardar el cliente: " . $stmt->error]);
}

$stmt->close();
$conexion->close();