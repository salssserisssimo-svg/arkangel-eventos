<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

if (empty($_SESSION["admin_autenticado"])) {
    http_response_code(401);
    echo json_encode(["ok" => false, "mensaje" => "Acceso no autorizado."]);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode(["ok" => false, "mensaje" => "Método no permitido."]);
    exit;
}

require_once "conexion.php";

$sql = "SELECT id, nombre, correo, telefono, tipo_evento, fecha_evento, invitados, detalles, fecha_registro
        FROM clientes
        ORDER BY id DESC";

$resultado = $conexion->query($sql);
if (!$resultado) {
    http_response_code(500);
    echo json_encode(["ok" => false, "mensaje" => "Error al consultar los clientes."]);
    $conexion->close();
    exit;
}

$clientes = [];
while ($fila = $resultado->fetch_assoc()) {
    $fila["id"] = (int)$fila["id"];
    $fila["invitados"] = ($fila["invitados"] !== null) ? (int)$fila["invitados"] : null;
    $clientes[] = $fila;
}

$resultado->free();
$conexion->close();

echo json_encode(["ok" => true, "clientes" => $clientes]);