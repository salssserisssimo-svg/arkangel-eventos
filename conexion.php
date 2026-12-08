<?php
$host = "sql201.infinityfree.com";
$usuario = "if0_43649209";
$contrasena = "Gogegi19";
$base_datos = "if0_43649209_arkangel_eventos";

$conexion = new mysqli(
    $host,
    $usuario,
    $contrasena,
    $base_datos
);

if ($conexion->connect_error) {
    http_response_code(500);
    die("Error de conexión a MySQL");
}

$conexion->set_charset("utf8mb4");