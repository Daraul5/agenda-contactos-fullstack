# Agenda de Contactos — Full Stack (Vue 3 + PHP + MySQL)

Aplicación de agenda de contactos con frontend y backend desacoplados en un monorepo.
Cada usuario administra su propia agenda privada: contactos con foto, teléfono, correo,
dirección y notas, además de su perfil y foto personal.

El frontend consume la API mediante una URL definida en `frontend/public/config.json`,
por lo que puede apuntarse a cualquier backend que respete el contrato sin recompilar.

---

## Características

- Registro e inicio de sesión con contraseñas hasheadas (`password_hash`).
- Sesiones con token Bearer de 64 caracteres y expiración de 24 horas.
- CRUD completo de contactos aislado por `usuario_id`.
- Subida de imágenes JPG, PNG y WEBP (máximo 5 MB) con validación de extensión y MIME real.
- URLs públicas absolutas para las imágenes, calculadas dinámicamente.
- Perfil editable: nombre de usuario, contraseña opcional y foto.
- Búsqueda local por nombre, apellido, teléfono, correo o dirección.
- Diseño responsive con Tailwind CSS 4.
- Rutas protegidas con Navigation Guards de Vue Router.
- Frontend preparado para GitHub Pages (`base: './'` + hash history).

---

## Estructura del proyecto

```text
agenda-contactos-fullstack/
├── README.md
├── .gitignore
├── backend/
│   ├── schema.sql
│   └── api/
│       ├── auth/
│       │   ├── login.php
│       │   ├── registrar.php
│       │   ├── perfil.php
│       │   ├── editar.php
│       │   └── logout.php
│       ├── contactos/
│       │   ├── listar.php
│       │   ├── detalle.php
│       │   ├── crear.php
│       │   ├── actualizar.php
│       │   └── eliminar.php
│       ├── config/
│       │   ├── database.php
│       │   ├── cors.php
│       │   └── auth.php
│       └── uploads/
│           ├── usuarios/
│           └── contactos/
└── frontend/
    ├── index.html
    ├── package.json
    ├── vite.config.js
    ├── public/
    │   ├── config.json
    │   └── favicon.svg
    └── src/
        ├── main.js
        ├── App.vue
        ├── style.css
        ├── config/api.js
        ├── router/index.js
        ├── stores/auth.js
        ├── services/
        │   ├── authService.js
        │   └── contactService.js
        ├── utils/texto.js
        ├── components/Navbar.vue
        └── views/
            ├── LoginView.vue
            ├── RegisterView.vue
            ├── ContactsListView.vue
            ├── ContactFormView.vue
            ├── ContactDetailView.vue
            └── ProfileView.vue
```

---

## Requisitos

| Herramienta | Versión recomendada |
| --- | --- |
| PHP | 8.0 o superior (extensiones `pdo_mysql` y `fileinfo`) |
| MySQL / MariaDB | MySQL 5.7+ / MariaDB 10.4+ |
| Node.js | 18 o superior |
| npm | 9 o superior |

Comprueba las extensiones de PHP:

```bash
php -m | grep -Ei 'pdo|mysql|fileinfo'
```

---

## 1. Base de datos

Importa el esquema (crea la base `agenda_contactos` y las tablas `usuarios` y `contactos`):

```bash
mysql -u root -p < backend/schema.sql
```

Si prefieres hacerlo desde phpMyAdmin, importa el archivo `backend/schema.sql`.

---

## 2. Backend (PHP nativo)

### 2.1 Conexión a la base de datos

`backend/api/config/database.php` usa estos valores por defecto:

```text
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=agenda_contactos
DB_USER=root
DB_PASS=(vacío)
```

Puedes sobreescribirlos con variables de entorno (recomendado en producción) sin editar el código:

```bash
export DB_HOST=127.0.0.1
export DB_NAME=agenda_contactos
export DB_USER=agenda_user
export DB_PASS=una_clave_segura
```

### 2.2 Servir la API

**Opción A — Servidor integrado de PHP (desarrollo):**

```bash
php -S 127.0.0.1:8000 -t backend
```

La API queda en `http://127.0.0.1:8000/api`.

**Opción B — Apache / XAMPP:**

Copia la carpeta `backend` dentro del document root (por ejemplo `htdocs/backend`).
La API queda en `http://localhost/backend/api`.

**Opción C — Nginx + PHP-FPM:**

Configura el `root` hacia la carpeta `backend` y pasa las peticiones `.php` a PHP-FPM.
La API queda en `https://tu-dominio.com/api`.

### 2.3 Permisos de subida

El proceso de PHP debe poder escribir en:

```bash
chmod -R 775 backend/api/uploads
# En Linux con Apache/PHP-FPM:
sudo chown -R www-data:www-data backend/api/uploads
```

### 2.4 Nota sobre el header `Authorization`

Si tu Apache elimina el header `Authorization`, crea `backend/api/.htaccess` con:

```apache
RewriteEngine On
RewriteCond %{HTTP:Authorization} .
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```

El middleware `config/auth.php` ya contempla `getallheaders()`, `HTTP_AUTHORIZATION`
y `REDIRECT_HTTP_AUTHORIZATION`.

### 2.5 Prueba rápida con curl

```bash
# Registro (multipart/form-data)
curl -X POST http://127.0.0.1:8000/api/auth/registrar.php \
  -F "nombre_de_usuario=ana" \
  -F "password=secreto123"

# Login (application/json)
curl -X POST http://127.0.0.1:8000/api/auth/login.php \
  -H "Content-Type: application/json" \
  -d '{"nombre_de_usuario":"ana","password":"secreto123"}'

# Perfil (Bearer token)
curl http://127.0.0.1:8000/api/auth/perfil.php \
  -H "Authorization: Bearer TU_TOKEN"
```

---

## 3. Frontend (Vue 3 + Vite)

```bash
cd frontend
npm install
```

Edita `frontend/public/config.json` y apunta `API_URL` a tu backend:

```json
{
  "API_URL": "http://localhost/backend/api"
}
```

Valores según el entorno:

| Backend | `API_URL` |
| --- | --- |
| Apache/XAMPP en `htdocs/backend` | `http://localhost/backend/api` |
| Servidor integrado de PHP | `http://localhost:8000/api` |
| Producción | `https://api.tudominio.com/api` |

> No incluyas la barra final; si la incluyes, el cliente la elimina automáticamente.
> `config.json` se lee en tiempo de ejecución: cambiarlo no requiere recompilar.

Inicia el servidor de desarrollo:

```bash
npm run dev
```

Abre `http://localhost:5173`, crea una cuenta y empieza a agregar contactos.

### Compilar para producción

```bash
npm run build
npm run preview   # prueba local del build
```

El resultado queda en `frontend/dist`.

---

## 4. Contrato de la API

Base: `<API_URL>` (por ejemplo `http://localhost/backend/api`).
Todas las respuestas son JSON con la forma `{ "success": boolean, ... }`.

### Autenticación

| Método | Ruta | Auth | Body | Respuesta |
| --- | --- | --- | --- | --- |
| `POST` | `/auth/registrar.php` | No | `multipart/form-data`: `nombre_de_usuario`, `password`, `foto` (opc.) | `{"success":true,"message":"Usuario registrado correctamente"}` |
| `POST` | `/auth/login.php` | No | JSON: `nombre_de_usuario`, `password` | `{"success":true,"message":"Inicio de sesión exitoso","token":"...","usuario":{"id":1,"nombre_de_usuario":"...","foto":"..."}}` |
| `GET` | `/auth/perfil.php` | Bearer | — | `{"success":true,"data":{"id":1,"nombre_de_usuario":"...","foto":"..."}}` |
| `POST` | `/auth/editar.php` | Bearer | `multipart/form-data`: `nombre_de_usuario` (req.), `password` (opc.), `foto` (opc.) | `{"success":true,"message":"Perfil actualizado correctamente"}` |
| `POST` | `/auth/logout.php` | Bearer | JSON (opcional) | `{"success":true,"message":"Sesión cerrada correctamente"}` |

### Contactos

| Método | Ruta | Auth | Body | Respuesta |
| --- | --- | --- | --- | --- |
| `GET` | `/contactos/listar.php` | Bearer | — | `{"success":true,"data":[...]}` |
| `GET` | `/contactos/detalle.php?id=1` | Bearer | — | `{"success":true,"data":{...}}` |
| `POST` | `/contactos/crear.php` | Bearer | `multipart/form-data`: `nombre`, `telefono`, `foto` (req.); `apellido`, `email`, `direccion`, `notas` (opc.) | `{"success":true,"message":"Contacto creado correctamente"}` |
| `POST` | `/contactos/actualizar.php` | Bearer | `multipart/form-data`: `id`, `nombre`, `telefono` (req.); `foto`, `apellido`, `email`, `direccion`, `notas` (opc.) | `{"success":true,"message":"Contacto actualizado correctamente"}` |
| `POST` | `/contactos/eliminar.php` | Bearer | JSON: `{"id":1}` | `{"success":true,"message":"Contacto eliminado correctamente"}` |

### Reglas del contrato

- Header protegido: `Authorization: Bearer <TOKEN>`.
- Token inválido o expirado → HTTP `401` con
  `{"success":false,"message":"No autorizado o token expirado"}`.
- Los contactos siempre se filtran por el `usuario_id` del token.
- Las fotos se devuelven como URL pública absoluta
  (`http(s)://host/.../api/uploads/contactos/archivo.png`).
- En peticiones `FormData` el navegador establece el `Content-Type` con su `boundary`;
  el frontend nunca lo define manualmente.

---

## 5. Publicar el proyecto en internet

El proyecto tiene dos partes que se despliegan por separado:

| Parte | Qué necesita | Dónde puede vivir |
| --- | --- | --- |
| Frontend | Solo archivos estáticos | GitHub Pages (gratis) |
| Backend | PHP 8+, MySQL y escritura en `uploads` | Hosting compartido, VPS o plataforma con Docker |

> GitHub Pages **no ejecuta PHP ni MySQL**. El backend debe estar en un hosting con PHP.

### 5.1 Crear el repositorio en GitHub

1. Crea un repositorio **vacío** en GitHub (sin README ni `.gitignore`).
2. Conecta este proyecto y sube la rama `main`:

   ```bash
   cd agenda-contactos-fullstack
   git remote add origin https://github.com/TU_USUARIO/TU_REPO.git
   git push -u origin main
   ```

   El repositorio local ya está inicializado con su primer commit.

### 5.2 Publicar el backend (PHP + MySQL)

Opciones habituales:

- **Hosting compartido con cPanel/phpMyAdmin** (lo más sencillo para un proyecto académico).
- **VPS** con Apache/Nginx + PHP-FPM + MySQL.
- **Plataforma con Docker** (Railway, Render, Fly.io) con una base MySQL externa.

Pasos generales:

1. Crea la base de datos en el panel del hosting y anota:
   host, puerto, nombre de la base, usuario y contraseña.
2. Importa `backend/schema.sql`.
   En hostings compartidos la base ya está creada y normalmente no tienes permiso para
   `CREATE DATABASE`: importa solo los `CREATE TABLE` o elimina las dos primeras líneas
   del script.
3. Configura las credenciales. Puedes editar los valores por defecto de
   `backend/api/config/database.php` o definir las variables de entorno
   `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS`.
4. Sube el contenido de `backend/` al hosting. La API debe quedar accesible en una URL
   como `https://tudominio.com/backend/api`.
5. Da permisos de escritura a `backend/api/uploads` (`755` o `775`).
6. Comprueba en el navegador:
   `https://tudominio.com/backend/api/auth/login.php` debe devolver un JSON de
   “Método no permitido” al abrirlo con GET. Eso confirma que PHP responde.
7. Si Apache no recibe el header `Authorization`, aplica el `.htaccess` de la sección 2.4.
8. Usa **HTTPS** en el backend: GitHub Pages se sirve por HTTPS y el navegador bloquearía
   una API HTTP por contenido mixto.

### 5.3 Publicar el frontend en GitHub Pages (automático)

El workflow `.github/workflows/deploy.yml` ya está incluido. Compila el frontend y
publica `dist` en Pages en cada push a `main`.

1. En GitHub: **Settings → Pages → Source: GitHub Actions**.
2. En **Settings → Secrets and variables → Actions → Variables**, crea la variable:
   - **Nombre:** `API_URL`
   - **Valor:** `https://tudominio.com/backend/api`
3. Haz push a `main` o ejecuta el workflow manualmente desde
   **Actions → Deploy frontend to GitHub Pages → Run workflow**.
4. La URL pública aparece en **Settings → Pages**
   (`https://TU_USUARIO.github.io/TU_REPO/`).

El workflow escribe `API_URL` en `dist/config.json` durante el build, así que no hace
falta cambiar `frontend/public/config.json` para producción. Para desarrollo local, ese
archivo puede seguir apuntando a `http://127.0.0.1:8000/api`.

### 5.4 Alternativa manual (sin GitHub Actions)

1. Edita `frontend/public/config.json` con la URL pública **HTTPS** de tu backend.
2. Compila:

   ```bash
   cd frontend
   npm run build
   ```

3. Publica el contenido de `frontend/dist` en la rama `gh-pages`:

   ```bash
   cd dist
   git init
   git add -A
   git commit -m "deploy frontend"
   git branch -M gh-pages
   git remote add origin https://github.com/TU_USUARIO/TU_REPO.git
   git push -f origin gh-pages
   ```

4. En GitHub: **Settings → Pages → Source: Deploy from a branch → `gh-pages` / `root`**.

> GitHub Pages solo aloja el frontend estático. El backend PHP + MySQL debe desplegarse
> en un hosting con PHP (Apache/Nginx, hosting compartido, VPS, etc.).


---

## 6. Seguridad y decisiones de implementación

- **Contraseñas:** `password_hash()` / `password_verify()` con `PASSWORD_DEFAULT`.
- **Tokens:** `bin2hex(random_bytes(32))`, expiración de 24 h y revocación en logout.
- **SQL:** PDO con sentencias preparadas y `PDO::ATTR_EMULATE_PREPARES => false`.
- **Aislamiento:** toda consulta de contactos incluye `usuario_id = ?`.
- **Subidas:** validación de extensión, MIME real con `finfo` y coherencia entre ambos;
  límite de 5 MB; nombres únicos con `uniqid()`.
- **Limpieza:** al reemplazar o eliminar una imagen se borra el archivo anterior.
- **Sanitización:** los textos de contacto se guardan con `htmlspecialchars()` según el
  contrato; el frontend decodifica las entidades solo para mostrarlas y Vue las vuelve
  a escapar al renderizar, evitando XSS.
- **Errores internos:** los detalles de SQL se registran en el log del servidor; al
  cliente solo se devuelve un mensaje genérico.
- **CORS:** `Access-Control-Allow-Origin: *` y preflight `OPTIONS` atendido en `cors.php`.

---

## 7. Solución de problemas

| Problema | Causa probable | Solución |
| --- | --- | --- |
| `Error de conexión` | Credenciales o base incorrectas | Revisa las variables `DB_*` y que `schema.sql` esté importado |
| `401 No autorizado o token expirado` | Token vencido, logout o header eliminado por Apache | Vuelve a iniciar sesión; aplica el `.htaccess` de la sección 2.4 |
| `No se pudo cargar config.json` | `config.json` no existe en el build o la ruta es incorrecta | Verifica `frontend/public/config.json` y vuelve a compilar |
| Error de CORS | Backend sin `cors.php` o URL equivocada | Confirma que todos los endpoints incluyen `config/cors.php` |
| Las imágenes no cargan | `uploads` sin permisos o URL base mal calculada | Revisa permisos y que la API se sirva desde `.../api` |
| `404` al recargar una ruta en producción | Se está usando history mode sin rewrites | El proyecto usa hash history (`/#/contactos`), no requiere rewrites |
| Contenido mixto en GitHub Pages | API en HTTP | Usa HTTPS en el backend |

---

## 8. Flujo de uso

1. Abre el frontend y pulsa **Regístrate gratis**.
2. Crea una cuenta (la foto es opcional).
3. Inicia sesión.
4. En **Contactos**, usa **Nuevo contacto** para agregar una ficha con foto obligatoria.
5. Busca, consulta el detalle, edita o elimina contactos.
6. En **Mi perfil**, actualiza tu nombre de usuario, contraseña y foto.
7. Usa **Salir** para revocar el token en el servidor.

---

## Scripts útiles

```bash
# Backend (desde la raíz)
php -S 127.0.0.1:8000 -t backend

# Frontend
cd frontend
npm run dev
npm run build
npm run preview
```

---

Proyecto académico Full Stack — Vue 3 · PHP · MySQL.
