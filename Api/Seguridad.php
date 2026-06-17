<?php
// =============================================================
// src/Seguridad.php — Clase que maneja la autenticación JWT
// =============================================================

namespace Conce\ApiPostman;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class Seguridad {

    // Genera un token JWT para el usuario autenticado
    public function generarToken($usuario) {
        $payload = [
            'iat'  => time(),
            'exp'  => time() + JWT_EXPIRATION,
            'data' => ['usuario' => $usuario]
        ];

        return JWT::encode($payload, JWT_SECRET_KEY, 'HS256');
    }

    // Valida el token que viene en el header Authorization
    public function validarToken() {
        $encabezado_auth = null;

        if (isset($_SERVER['Authorization'])) {
            $encabezado_auth = trim($_SERVER['Authorization']);
        } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $encabezado_auth = trim($_SERVER['HTTP_AUTHORIZATION']);
        } elseif (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (isset($headers['Authorization'])) {
                $encabezado_auth = trim($headers['Authorization']);
            }
        }

        $token = null;
        if (!empty($encabezado_auth) && preg_match('/Bearer\s(\S+)/', $encabezado_auth, $matches)) {
            $token = $matches[1];
        }

        if (!$token) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Token no proporcionado."]);
            exit;
        }

        try {
            $decoded = JWT::decode($token, new Key(JWT_SECRET_KEY, 'HS256'));
            return $decoded;
        } catch (\Firebase\JWT\ExpiredException $e) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Token expirado."]);
            exit;
        } catch (\Firebase\JWT\SignatureInvalidException $e) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Firma inválida."]);
            exit;
        } catch (\Exception $e) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Token inválido."]);
            exit;
        }
    }
}