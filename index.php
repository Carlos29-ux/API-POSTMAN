<?php
// =============================================================
// index.php — Front Controller (punto de entrada único)
// Verifica el token JWT antes de derivar al controlador
// =============================================================
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/Config.php';

use Conce\ApiPostman\Seguridad;

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

// Verificar el token antes de cualquier cosa
$seguridad = new Seguridad();
$seguridad->validarToken();

// Si el token es válido, derivar según el método HTTP
$metodo = $_SERVER['REQUEST_METHOD'];

switch ($metodo) {
    case 'GET':
        require_once __DIR__ . '/Api/productos.php';
        break;

    case 'POST':
        require_once __DIR__ . '/Api/productos.php';
        break;

    case 'PUT':
        require_once __DIR__ . '/Api/productos.php';
        break;

    case 'DELETE':
        require_once __DIR__ . '/Api/productos.php';
        break;

    default:
        http_response_code(405);
        echo json_encode([
            "success" => false,
            "message" => "Método no permitido."
        ]);
        break;
}