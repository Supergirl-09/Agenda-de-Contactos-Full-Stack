# 📒 Agenda de Contactos Full Stack

Aplicación web desacoplada para administrar contactos personales:

- **Front-End:** Vue 3 (Composition API + `<script setup>`), Vue Router y Pinia → publicado en GitHub Pages.
- **Back-End:** API REST en PHP nativo (7.4+ / 8+) con PDO y MySQL/MariaDB → publicado en un hosting PHP real.
- **Autenticación:** token propietario guardado en la base de datos con fecha de expiración (sin JWT ni `$_SESSION`).

## 👥 Integrantes y roles

| Integrante | Usuario de GitHub | Rol |
|---|---|---|
| _Nombre completo 1_ | @usuario1 | Back-End: base de datos, configuración (PDO, CORS, token) y endpoints de autenticación. Publicación del API. |
| Ramses Figueroa Santiz | @ramsesigueroasantiz | Back-End de contactos (CRUD) y vistas de contactos en Vue (listado, detalle, crear/editar, eliminar). |
| _Nombre completo 3_ | @usuario3 | Front-End base: Vite, router, Pinia, servicio HTTP, login, registro, perfil y estilos. Publicación en GitHub Pages. |

## 🌐 Enlaces

- **Front-End (GitHub Pages):** https://USUARIO.github.io/REPOSITORIO/
- **Back-End (API):** https://EQUIPO.alwaysdata.net/api

## 🧱 Estructura del monorepo

```
/
├── frontend/                 Proyecto Vue 3
│   ├── public/config.json    URL del API (editable sin recompilar)
│   └── src/
│       ├── config/api.js     Lectura dinámica de ./config.json
│       ├── services/http.js  fetch + Authorization: Bearer TOKEN
│       ├── stores/           Pinia: auth, contactos, ui
│       ├── router/           Rutas y protección por token
│       ├── components/       NavBar, AlertMessage, AvatarImg, ImageInput, ConfirmDialog
│       └── views/            Login, Registro, Contactos, Detalle, Formulario, Perfil
├── backend/
│   ├── database.sql          Script de creación de tablas
│   └── api/
│       ├── auth/             login, registrar, perfil, editar, logout
│       ├── contactos/        listar, detalle, crear, actualizar, eliminar
│       ├── config/           database.php, cors.php, auth.php, utils.php
│       └── uploads/          usuarios/ y contactos/
└── README.md
```

## 🔌 Endpoints

| Método | Endpoint | Envío | Descripción |
|---|---|---|---|
| POST | `/api/auth/login.php` | JSON | Inicia sesión y devuelve token |
| POST | `/api/auth/registrar.php` | FormData | Registra usuario (foto opcional) |
| GET | `/api/auth/perfil.php` | Token | Datos del usuario autenticado |
| POST | `/api/auth/editar.php` | FormData + Token | Actualiza usuario (password y foto opcionales) |
| POST | `/api/auth/logout.php` | JSON + Token | Invalida el token |
| GET | `/api/contactos/listar.php` | Token | Contactos del usuario |
| GET | `/api/contactos/detalle.php?id=1` | Token | Un contacto del usuario |
| POST | `/api/contactos/crear.php` | FormData + Token | Crea contacto (foto obligatoria) |
| POST | `/api/contactos/actualizar.php` | FormData + Token | Actualiza contacto (foto opcional) |
| POST | `/api/contactos/eliminar.php` | JSON + Token | Elimina contacto |

Todas las respuestas usan el formato `{ "success": true|false, "message": "...", "data": ... }`.

## 🖥️ Instalación del Back-End

1. Crear una base de datos MySQL/MariaDB en el hosting y ejecutar `backend/database.sql`.
2. Copiar `backend/api/config/credenciales.example.php` como `credenciales.php` y escribir host, base de datos, usuario y contraseña. Este archivo **no** se sube a GitHub.
3. Subir la carpeta `backend/api` al hosting (por ejemplo a `/www/api` en AlwaysData) junto con `credenciales.php`.
4. Verificar que las carpetas `api/uploads/usuarios` y `api/uploads/contactos` tengan permisos de escritura.
5. Probar: `https://EQUIPO.alwaysdata.net/api/contactos/listar.php` debe responder `{"success":false,"message":"Acceso denegado: token no proporcionado..."}`.

> Nota: el API responde HTTP 200 y reporta el resultado en `success` para ser compatible con cualquier Front-End. Se puede cambiar a códigos HTTP reales con `USAR_CODIGOS_HTTP` en `config/utils.php`.

## 🌐 Instalación del Front-End

```bash
cd frontend
npm install
npm run dev        # desarrollo local
npm run deploy     # compila y publica la carpeta dist en la rama gh-pages
```

En GitHub: **Settings → Pages → Branch: `gh-pages` / root**.

### Cambiar el servidor del API (sin recompilar)

Editar `config.json` en la rama `gh-pages` (o `frontend/public/config.json` antes de compilar):

```json
{
    "API_URL": "https://api-otro-equipo.alwaysdata.net/api"
}
```

Al recargar el navegador, la aplicación usa el nuevo servidor.

## 🔐 Seguridad implementada

- Contraseñas con `password_hash()` / `password_verify()`.
- Token `bin2hex(random_bytes(32))` con expiración de 24 h validada en cada endpoint protegido.
- Sentencias preparadas (`prepare` / `execute`) en todas las consultas.
- Sanitización con `strip_tags()` + `htmlspecialchars()`; los errores de SQL se registran en el log y nunca se muestran al cliente.
- Aislamiento por `usuario_id`: un usuario no puede ver, editar ni eliminar contactos de otro.
- Validación real de imágenes (JPG, PNG, WEBP) con `getimagesize()`, nombres aleatorios y bloqueo de ejecución de scripts en `/uploads`.
