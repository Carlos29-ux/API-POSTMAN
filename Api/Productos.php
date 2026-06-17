<?php
// =============================================================
// api/productos.php — CRUD completo de productos
// Solo llega aquí si el token fue validado en index.php
// =============================================================
require_once __DIR__ . '/../Config.php';

// Conexión a la base de datos
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
        DB_USER,
        DB_PASS
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Error de conexión: " . $e->getMessage()]);
    exit;
}

$metodo = $_SERVER['REQUEST_METHOD'];
$id     = $_GET['id'] ?? null;

switch ($metodo) {

    // ── GET — Listar todos o buscar por ID ────────────────
    case 'GET':
        if ($id) {
            $stmt = $pdo->prepare("SELECT * FROM productos WHERE id = :id");
            $stmt->execute([':id' => intval($id)]);
            $producto = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($producto) {
                http_response_code(200);
                echo json_encode(["success" => true, "datos" => $producto]);
            } else {
                http_response_code(404);
                echo json_encode(["success" => false, "message" => "Producto no encontrado."]);
            }
        } else {
            $stmt = $pdo->query("SELECT * FROM productos ORDER BY id DESC");
            $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);
            http_response_code(200);
            echo json_encode(["success" => true, "datos" => $productos]);
        }
        break;

    // ── POST — Crear producto ─────────────────────────────
    case 'POST':
        $datos = json_decode(file_get_contents("php://input"), true);

        if (empty($datos['codigo']) || empty($datos['producto']) ||
            empty($datos['precio']) || empty($datos['cantidad'])) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "Todos los campos son obligatorios."]);
            exit;
        }

        $stmt = $pdo->prepare("INSERT INTO productos (codigo, producto, precio, cantidad)
                                VALUES (:codigo, :producto, :precio, :cantidad)");
        $stmt->execute([
            ':codigo'   => $datos['codigo'],
            ':producto' => $datos['producto'],
            ':precio'   => $datos['precio'],
            ':cantidad' => $datos['cantidad']
        ]);

        http_response_code(201);
        echo json_encode(["success" => true, "message" => "Producto creado.", "id" => $pdo->lastInsertId()]);
        break;

    // ── PUT — Actualizar producto ─────────────────────────
    case 'PUT':
        $datos = json_decode(file_get_contents("php://input"), true);

        if (!$id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "ID requerido para actualizar."]);
            exit;
        }

        $stmt = $pdo->prepare("UPDATE productos
                                SET codigo=:codigo, producto=:producto,
                                    precio=:precio, cantidad=:cantidad
                                WHERE id=:id");
        $stmt->execute([
            ':codigo'   => $datos['codigo'],
            ':producto' => $datos['producto'],
            ':precio'   => $datos['precio'],
            ':cantidad' => $datos['cantidad'],
            ':id'       => intval($id)
        ]);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Producto actualizado."]);
        break;

    // ── DELETE — Eliminar producto ────────────────────────
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(["success" => false, "message" => "ID requerido para eliminar."]);
            exit;
        }

        $stmt = $pdo->prepare("DELETE FROM productos WHERE id = :id");
        $stmt->execute([':id' => intval($id)]);

        http_response_code(200);
        echo json_encode(["success" => true, "message" => "Producto eliminado."]);
        break;

    default:
        http_response_code(405);
        echo json_encode(["success" => false, "message" => "Método no permitido."]);
        break;
}