# 🔐 API REST con PHP + JWT — Seguridad Stateless

> **Laboratorio:** Desarrollo y Pruebas de una API REST con PHP y Postman  
> **Curso:** Desarrollo de Software VII · Universidad Tecnológica de Panamá  
> **Instructor:** Ing. Irina Fong  
> **Semestre:** I Semestre 2026  
> **Grupo:** 1GS131 / 1GS132 / 1GS133

---

## 👥 Estudiantes

| Campo | Detalle |
|-------|---------|
| **Nombre** | Carlos Concepción |
| **Correo** | carlos.concepcion2@utp.ac.pa |
| **Grupo** | 1GS131 |
| **Fecha de Entrega** | 17 de junio de 2026 |

---

## 📌 Descripción

API REST construida en **PHP puro** con arquitectura **stateless** protegida mediante **JSON Web Tokens (JWT)**. Implementa un CRUD completo de productos con autenticación segura, contraseñas hasheadas con BCrypt y un único punto de entrada controlado.

---

## 🎯 Objetivos

- Comprender la estructura básica de una API REST
- Implementar métodos HTTP: `GET`, `POST`, `PUT` y `DELETE`
- Aplicar seguridad con tokens JWT usando `firebase/php-jwt`
- Hashear contraseñas con `PASSWORD_BCRYPT` y verificarlas con `password_verify()`
- Utilizar Postman para probar endpoints con y sin token

---

## ⚙️ Requisitos Previos

| Herramienta | Versión mínima |
|-------------|----------------|
| PHP | 7.4 o superior |
| MySQL | 5.7 o superior |
| Apache | WampServer / XAMPP |
| Composer | Cualquier versión estable |
| Postman | Cualquier versión |

---

## 🚀 Instalación y Configuración

### 1. Clonar o copiar el proyecto

Coloca la carpeta dentro del servidor local:

```
C:/wamp64/www/API-POSTMAN/
```

### 2. Crear la base de datos

Abre **phpMyAdmin** (`http://localhost/phpmyadmin`) y ejecuta:

```sql
CREATE DATABASE productosdb;
USE productosdb;

-- Tabla de productos
CREATE TABLE productos (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  codigo   VARCHAR(20)   NOT NULL,
  producto VARCHAR(100)  NOT NULL,
  precio   DECIMAL(10,2) NOT NULL,
  cantidad INT           NOT NULL
);

-- Tabla de usuarios (contraseña almacenada como hash BCrypt)
CREATE TABLE usuarios (
  id       INT AUTO_INCREMENT PRIMARY KEY,
  usuario  VARCHAR(50)  NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);
```

### 3. Crear el usuario admin con contraseña hasheada

Ejecuta el script `crear_admin.php` en el navegador UNA sola vez:

```
http://localhost/API-POSTMAN/crear_admin.php
```

Esto guarda la contraseña del administrador con `password_hash()` + `PASSWORD_BCRYPT` en la base de datos. **Elimina ese archivo después de usarlo.**

### 4. Instalar dependencias con Composer

Desde la raíz del proyecto en la terminal:

```bash
composer install
```

Esto descarga `firebase/php-jwt` y genera el autoloader en `vendor/`.

### 5. Configurar credenciales

Abre `Config.php` y ajusta según tu entorno:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'productosdb');
define('DB_USER', 'root');
define('DB_PASS', 'tu_contraseña');
define('JWT_SECRET_KEY', 'tu_clave_secreta');
define('JWT_EXPIRATION', 3600); // 1 hora
```

> ⚠️ **Este archivo está en `.gitignore` y nunca debe subirse al repositorio.**

---

## 📁 Estructura del Proyecto

```
API-POSTMAN/
│
├── Api/
│   ├── Productos.php        # CRUD completo: GET, POST, PUT, DELETE
│   └── Seguridad.php        # Clase AuthService — genera y valida JWT
│
├── vendor/                  # Dependencias de Composer (no subir a GitHub)
│   └── autoload.php
│
├── Config.php               # Credenciales de BD y JWT (no subir a GitHub)
├── index.php                # Front Controller — punto de entrada único
├── Login.php                # Interfaz de login + generación de token
├── composer.json            # Definición del proyecto y dependencias
├── composer.lock            # Versiones exactas instaladas
└── .gitignore               # Excluye Config.php y vendor/
```

---

## 🛡️ Arquitectura de Seguridad

```
Cliente (Postman / Navegador)
        │
        ▼
   Login.php  ──► Verifica usuario con password_verify()
        │          Genera JWT con firebase/php-jwt
        ▼
   Token JWT
        │
        ▼
   index.php  ──► Front Controller
        │          Valida token con Seguridad::validarToken()
        │          Si token inválido → 401 Unauthorized
        ▼
   switch($metodo)
     ├── GET    → Productos.php → Listar / Buscar por ID
     ├── POST   → Productos.php → Crear producto
     ├── PUT    → Productos.php → Actualizar producto
     └── DELETE → Productos.php → Eliminar producto
```

---

## 🔑 Actividades Implementadas

### Actividad 0 — Blindaje de Credenciales
`Config.php` almacena la `JWT_SECRET_KEY` y credenciales de BD. El archivo está declarado en `.gitignore` para que nunca llegue al repositorio.

### Actividad 1 — Clase AuthService (Seguridad.php)
Centraliza la autenticación JWT con dos métodos:
- `generarToken($usuario)` — crea y firma el JWT con `HS256`
- `validarToken()` — extrae y valida el Bearer Token del header `Authorization`

Maneja tres tipos de excepción: token expirado, firma inválida y token genérico inválido.

### Actividad 2 — Hashing de Contraseñas
Las contraseñas **nunca se guardan en texto plano**. Se aplica:
- `password_hash($pass, PASSWORD_BCRYPT)` al crear el usuario admin
- `password_verify($pass, $hash)` al momento del login

La interfaz de login (`Login.php`) muestra el token generado y permite copiarlo para usarlo en Postman.

### Actividad 3 — Front Controller (index.php)
`index.php` actúa como único punto de entrada. Instancia `Seguridad`, valida el token y solo si es válido deriva la petición al controlador mediante un `switch` por método HTTP.

### Actividad 4 — CRUD Seguro (Productos.php)
Todos los endpoints requieren token JWT válido:

| Método | URL | Acción |
|--------|-----|--------|
| `GET` | `/index.php` | Lista todos los productos |
| `GET` | `/index.php?id=1` | Busca producto por ID |
| `POST` | `/index.php` | Crea un producto nuevo |
| `PUT` | `/index.php?id=1` | Actualiza un producto |
| `DELETE` | `/index.php?id=1` | Elimina un producto |

### Actividad 5 — Auditoría con Postman
Se demuestran dos escenarios:
1. **Escenario Negativo:** petición sin token → responde `401 Unauthorized`
2. **Escenario Positivo:** token válido obtenido del login → CRUD completo funcional

---

## 🧪 Pruebas con Postman

### Paso 1 — Obtener el Token

Navega a `http://localhost/API-POSTMAN/Login.php`, ingresa las credenciales del admin y copia el token generado.

### Paso 2 — Configurar el Token en Postman

En cada request ve a la pestaña **Authorization → Bearer Token** y pega el token.

### Paso 3 — Escenario Negativo (sin token)

```
GET http://localhost/API-POSTMAN/index.php
```
**Respuesta esperada:**
```json
{
  "success": false,
  "message": "Token no proporcionado."
}
```
**Código HTTP:** `401 Unauthorized`

### Paso 4 — Escenario Positivo

**GET — Listar productos**
```
GET http://localhost/API-POSTMAN/index.php
Authorization: Bearer <token>
```

**POST — Crear producto**
```
POST http://localhost/API-POSTMAN/index.php
Authorization: Bearer <token>
Content-Type: application/json

{
  "codigo": "A001",
  "producto": "Mouse óptico",
  "precio": 10.50,
  "cantidad": 5
}
```
**Código HTTP:** `201 Created`

**PUT — Actualizar producto**
```
PUT http://localhost/API-POSTMAN/index.php?id=1
Authorization: Bearer <token>
Content-Type: application/json

{
  "codigo": "A001",
  "producto": "Mouse inalámbrico",
  "precio": 15.00,
  "cantidad": 10
}
```

**DELETE — Eliminar producto**
```
DELETE http://localhost/API-POSTMAN/index.php?id=1
Authorization: Bearer <token>
```

---

## 📊 Códigos HTTP Utilizados

| Código | Significado | Cuándo se usa |
|--------|-------------|---------------|
| `200` | OK | GET, PUT, DELETE exitosos |
| `201` | Created | POST exitoso |
| `400` | Bad Request | Campos faltantes o inválidos |
| `401` | Unauthorized | Sin token o token inválido |
| `404` | Not Found | Producto no encontrado |
| `405` | Method Not Allowed | Método HTTP no soportado |
| `500` | Internal Server Error | Error de base de datos |

---

## 🧩 Estructura del JSON de respuesta

```json
{
  "success": true,
  "message": "Producto creado.",
  "id": 5
}
```

```json
{
  "success": false,
  "message": "Token expirado."
}
```

---

## 📦 Dependencias

| Paquete | Versión | Uso |
|---------|---------|-----|
| `firebase/php-jwt` | `^7.1` | Generación y validación de tokens JWT |

Instaladas con:
```bash
composer require firebase/php-jwt
```

---

## 🔒 Seguridad implementada

- Contraseñas hasheadas con **BCrypt** (`password_hash` / `password_verify`)
- Tokens firmados con **HS256** y expiración de 1 hora
- Credenciales sensibles fuera del repositorio (`.gitignore`)
- Consultas SQL con **PDO y sentencias preparadas** (prevención de SQL Injection)
- Respuestas siempre en **JSON** con códigos HTTP correctos
- Validación del header `Authorization` con soporte para Apache y otros servidores

---

## 📚 Recursos

- 📹 [Tutorial YouTube](https://www.youtube.com/watch?v=Y9jkkfGjbzQ)
- 📦 [Repositorio base del docente](https://github.com/Salomon2514/JWT_API)
- 📖 [Documentación firebase/php-jwt](https://github.com/firebase/php-jwt)
- 🔧 [Packagist — firebase/php-jwt](https://packagist.org/packages/firebase/php-jwt)