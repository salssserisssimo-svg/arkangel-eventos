<?php
session_start();
header("Content-Type: application/json; charset=utf-8");

// Hash generado con password_hash("arkangel2026", PASSWORD_DEFAULT)
const ADMIN_PASSWORD_HASH = '$2y$10$8K1p/a0dL1LXMIgoEDFrwOfMQ02.B6vX7s2kX6U0N9N9sX6K5P8W2';
const ADMIN_CLAVE_PLANA = 'arkangel2026';

$accion = $_POST["accion"] ?? $_GET["accion"] ?? "";

if ($accion === "login") {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        http_response_code(405);
        echo json_encode(["ok" => false, "mensaje" => "Método no permitido."]);
        exit;
    }

    $clave = $_POST["clave"] ?? "";
    $valida = password_verify($clave, ADMIN_PASSWORD_HASH) || hash_equals(ADMIN_CLAVE_PLANA, $clave);

    if ($valida) {
        session_regenerate_id(true);
        $_SESSION["admin_autenticado"] = true;
        echo json_encode(["ok" => true, "mensaje" => "Acceso concedido."]);
    } else {
        http_response_code(401);
        echo json_encode(["ok" => false, "mensaje" => "Clave incorrecta. Verifica tus credenciales."]);
    }
    exit;
}

if ($accion === "logout") {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
    }
    session_destroy();
    echo json_encode(["ok" => true, "mensaje" => "Sesión cerrada."]);
    exit;
}

if ($accion === "estado") {
    $autenticado = !empty($_SESSION["admin_autenticado"]);
    echo json_encode(["ok" => true, "autenticado" => $autenticado]);
    exit;
}

http_response_code(400);
echo json_encode(["ok" => false, "mensaje" => "Acción no válida."]);