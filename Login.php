<?php
// =============================================================
// login.php — Interfaz y lógica de autenticación
// El hash de la contraseña se almacena en la BD (no en texto plano)
// Se usa password_verify() para comparar con el hash guardado
// =============================================================
session_start();

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/Config.php';

use Conce\ApiPostman\Seguridad;

$mensaje = '';
$token   = '';

// Si viene de POST, procesar y redirigir (patrón PRG)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = $_POST['usuario'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8",
            DB_USER,
            DB_PASS
        );
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT `password` FROM usuarios WHERE usuario = :usuario");
        $stmt->execute([':usuario' => $usuario]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila && password_verify($contrasena, $fila['password'])) {
            $seguridad = new Seguridad();
            $_SESSION['jwt_token'] = $seguridad->generarToken($usuario);
            $_SESSION['login_ok']  = true;
        } else {
            $_SESSION['login_error'] = true;
        }

    } catch (PDOException $e) {
        $_SESSION['db_error'] = $e->getMessage();
    }

    // Redirigir para evitar reenvío al refrescar
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit;
}

// Leer y limpiar sesión
if (!empty($_SESSION['login_ok'])) {
    $mensaje = 'success';
    $token   = $_SESSION['jwt_token'];
    unset($_SESSION['login_ok'], $_SESSION['jwt_token']);
} elseif (!empty($_SESSION['login_error'])) {
    $mensaje = 'error';
    unset($_SESSION['login_error']);
} elseif (!empty($_SESSION['db_error'])) {
    $mensaje  = 'db_error';
    unset($_SESSION['db_error']);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API JWT — Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            background: #0d0d0d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Inter', sans-serif;
            padding: 20px;
        }

        /* Fondo con grid sutil */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image:
                linear-gradient(rgba(99,102,241,.06) 1px, transparent 1px),
                linear-gradient(90deg, rgba(99,102,241,.06) 1px, transparent 1px);
            background-size: 40px 40px;
            pointer-events: none;
        }

        .card {
            width: 100%;
            max-width: 420px;
            background: #141414;
            border: 1px solid #262626;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 0 60px rgba(99,102,241,.12), 0 24px 48px rgba(0,0,0,.6);
            position: relative;
        }

        /* Línea de acento superior */
        .card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 2px;
            background: linear-gradient(90deg, #6366f1, #a855f7, #6366f1);
        }

        .card-header {
            padding: 32px 32px 24px;
            text-align: center;
            border-bottom: 1px solid #1f1f1f;
        }

        .logo {
            width: 48px; height: 48px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px;
            margin: 0 auto 16px;
            box-shadow: 0 0 20px rgba(99,102,241,.4);
        }

        .card-header h1 {
            font-size: 18px;
            font-weight: 600;
            color: #f5f5f5;
            letter-spacing: -0.3px;
        }

        .card-header p {
            font-size: 13px;
            color: #555;
            margin-top: 4px;
            font-family: 'JetBrains Mono', monospace;
        }

        .card-body {
            padding: 28px 32px 32px;
        }

        /* Alertas */
        .alert {
            padding: 12px 16px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
        }

        .alert-error {
            background: rgba(239,68,68,.1);
            border: 1px solid rgba(239,68,68,.25);
            color: #f87171;
        }

        .alert-db {
            background: rgba(234,179,8,.1);
            border: 1px solid rgba(234,179,8,.25);
            color: #fbbf24;
        }

        /* Formulario */
        .field { margin-bottom: 18px; }

        .field label {
            display: block;
            font-size: 12px;
            font-weight: 500;
            color: #888;
            text-transform: uppercase;
            letter-spacing: .8px;
            margin-bottom: 8px;
        }

        .field input {
            width: 100%;
            background: #0d0d0d;
            border: 1px solid #262626;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            color: #f5f5f5;
            font-family: 'Inter', sans-serif;
            transition: border-color .2s, box-shadow .2s;
            outline: none;
        }

        .field input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,.15);
        }

        .field input::placeholder { color: #3a3a3a; }

        .btn {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #6366f1, #a855f7);
            border: none;
            border-radius: 10px;
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            margin-top: 8px;
            transition: opacity .2s, transform .1s;
            letter-spacing: .3px;
        }

        .btn:hover { opacity: .9; }
        .btn:active { transform: scale(.99); }

        /* Sección del token */
        .token-section {
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #1f1f1f;
        }

        .token-label {
            font-size: 11px;
            font-weight: 500;
            color: #6366f1;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .token-label::before {
            content: '';
            width: 6px; height: 6px;
            background: #6366f1;
            border-radius: 50%;
            box-shadow: 0 0 8px #6366f1;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: .3; }
        }

        .token-box {
            background: #0a0a0a;
            border: 1px solid #1f1f1f;
            border-radius: 10px;
            padding: 14px 16px;
            position: relative;
        }

        .token-text {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            color: #a3e635;
            word-break: break-all;
            line-height: 1.6;
        }

        .copy-btn {
            margin-top: 12px;
            width: 100%;
            padding: 10px;
            background: transparent;
            border: 1px solid #262626;
            border-radius: 8px;
            color: #888;
            font-size: 12px;
            font-family: 'Inter', sans-serif;
            cursor: pointer;
            transition: all .2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .copy-btn:hover {
            border-color: #6366f1;
            color: #6366f1;
            background: rgba(99,102,241,.05);
        }

        .hint {
            font-size: 11px;
            color: #444;
            margin-top: 10px;
            text-align: center;
            font-family: 'JetBrains Mono', monospace;
        }
    </style>
</head>
<body>
<div class="card">
    <div class="card-header">
        <div class="logo">🔐</div>
        <h1>API REST — JWT</h1>
        <p>Desarrollo de Software VII · UTP</p>
    </div>

    <div class="card-body">

        <?php if ($mensaje === 'error'): ?>
            <div class="alert alert-error">
                <span>⚠</span>
                <span>Usuario o contraseña incorrectos.</span>
            </div>
        <?php endif; ?>

        <?php if ($mensaje === 'db_error'): ?>
            <div class="alert alert-db">
                <span>⚠</span>
                <span>Error de conexión a la base de datos.</span>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="field">
                <label>Usuario</label>
                <input type="text" name="usuario" placeholder="Ingresa tu usuario" required>
            </div>
            <div class="field">
                <label>Contraseña</label>
                <input type="password" name="contrasena" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn">Iniciar Sesión</button>
        </form>

        <?php if ($mensaje === 'success'): ?>
        <div class="token-section">
            <div class="token-label">Token generado</div>
            <div class="token-box">
                <div class="token-text" id="tokenText"><?= htmlspecialchars($token) ?></div>
            </div>
            <button class="copy-btn" onclick="copiarToken()">
                <span>📋</span> Copiar token
            </button>
            <p class="hint">Úsalo en Postman como Bearer Token</p>
        </div>
        <?php endif; ?>

    </div>
</div>

<script>
function copiarToken() {
    const text = document.getElementById('tokenText').innerText;
    navigator.clipboard.writeText(text).then(() => {
        const btn = document.querySelector('.copy-btn');
        btn.innerHTML = '<span>✅</span> ¡Copiado!';
        btn.style.color = '#a3e635';
        btn.style.borderColor = '#a3e635';
        setTimeout(() => {
            btn.innerHTML = '<span>📋</span> Copiar token';
            btn.style.color = '';
            btn.style.borderColor = '';
        }, 2000);
    });
}
</script>
</body>
</html>