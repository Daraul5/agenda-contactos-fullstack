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
- Almacenamiento de imágenes en disco (`filesystem`) o en la base de datos (`database`),
  para hostings sin disco persistente.
- Perfil editable: nombre de usuario, contraseña opcional y foto.
- Búsqueda combinada por todos los campos, sin distinguir mayúsculas, acentos ni orden
  de las palabras.
- Diseño responsive con Tailwind CSS 4.
- Rutas protegidas con Navigation Guards de Vue Router.
- Frontend preparado para GitHub Pages (`base: './'` + hash history).
- Despliegue gratuito documentado: Render (Docker) + TiDB Cloud Starter + GitHub Pages.

---

## Estructura del proyecto

```text
agenda-contactos-fullstack/
├── README.md
├── .gitignore
├── render.yaml
├── .github/
│   └── workflows/
│       └── deploy.yml
├── backend/
│   ├── Dockerfile
│   ├── docker-entrypoint.sh
│   ├── .dockerignore
│   ├── index.php
│   ├── schema.sql
│   └── api/
│       ├── imagen.php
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

Importa el esquema (crea la base `agenda_contactos` y las tablas `usuarios`,
`contactos` e `imagenes`):

```bash
mysql -u root -p < backend/schema.sql
```

Si prefieres hacerlo desde phpMyAdmin, importa el archivo `backend/schema.sql`.

> La tabla `imagenes` solo se usa cuando `IMAGE_STORAGE=database`. En modo
> `filesystem` (por defecto) las fotos se guardan en `backend/api/uploads`.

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

Variables adicionales:

| Variable | Valores | Uso |
| --- | --- | --- |
| `DB_SSL` | `true` / `false` | Activa TLS hacia MySQL (TiDB Cloud lo exige) |
| `DB_SSL_CA` | ruta al CA | Por defecto `/etc/ssl/certs/ca-certificates.crt` |
| `DB_SSL_VERIFY` | `true` / `false` | Verifica el certificado del servidor |
| `IMAGE_STORAGE` | `filesystem` / `database` | Dónde guardar las fotos |
| `FORCE_HTTPS` | `true` / `false` | Fuerza URLs `https://` detrás de un proxy |
| `APP_URL` | URL completa | Sobreescribe la URL base calculada (ej. `https://api.tudominio.com/api`) |

Ejemplo para un MySQL gestionado con TLS y fotos en la base de datos:

```bash
export DB_HOST=gateway01.us-east-1.prod.aws.tidbcloud.com
export DB_PORT=4000
export DB_NAME=agenda_contactos
export DB_USER=tu_usuario
export DB_PASS=tu_password
export DB_SSL=true
export IMAGE_STORAGE=database
export FORCE_HTTPS=true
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

**Opción D — Docker (Render):**

El repositorio incluye `backend/Dockerfile` y `render.yaml`. La imagen usa Apache +
PHP 8.3, escucha en la variable `PORT` y conserva el header `Authorization`.
Consulta la sección 5.3.

### 2.3 Almacenamiento de imágenes

Con el modo por defecto (`filesystem`), el proceso de PHP debe poder escribir en:

```bash
chmod -R 775 backend/api/uploads
# En Linux con Apache/PHP-FPM:
sudo chown -R www-data:www-data backend/api/uploads
```

Si el hosting no tiene disco persistente (por ejemplo, Render Free), usa
`IMAGE_STORAGE=database`. Las fotos se guardan en la tabla `imagenes` y se sirven
desde `backend/api/imagen.php`; no hace falta dar permisos a `uploads`.

### 2.4 Nota sobre el header `Authorization`

Si tu Apache elimina el header `Authorization`, crea `backend/api/.htaccess` con:

```apache
RewriteEngine On
RewriteCond %{HTTP:Authorization} .
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```

El middleware `config/auth.php` ya contempla `getallheaders()`, `HTTP_AUTHORIZATION`
y `REDIRECT_HTTP_AUTHORIZATION`. La imagen Docker de Render ya aplica esta regla.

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
- Las fotos se devuelven como URL pública absoluta:
  `http(s)://host/.../api/uploads/contactos/archivo.png` en modo `filesystem`, o
  `http(s)://host/.../api/imagen.php?archivo=NOMBRE.png` en modo `database`.
- En peticiones `FormData` el navegador establece el `Content-Type` con su `boundary`;
  el frontend nunca lo define manualmente.

---

## 5. Publicar el proyecto en internet

El proyecto tiene dos partes que se despliegan por separado:

| Parte | Qué necesita | Dónde puede vivir |
| --- | --- | --- |
| Frontend | Solo archivos estáticos | GitHub Pages (gratis) |
| Backend | PHP 8+, MySQL y almacenamiento de fotos | Render (Docker) + TiDB Cloud |

> GitHub Pages **no ejecuta PHP ni MySQL**. El backend va en Render y la base de datos
> MySQL compatible en TiDB Cloud. Ambos tienen planes gratuitos.

### 5.1 Crear el repositorio en GitHub

1. Crea un repositorio **vacío** en GitHub (sin README ni `.gitignore`).
2. Conecta este proyecto y sube la rama `main`:

   ```bash
   cd agenda-contactos-fullstack
   git remote add origin https://github.com/TU_USUARIO/TU_REPO.git
   git push -u origin main
   ```

   El repositorio local ya está inicializado con su primer commit.

### 5.2 Crear la base de datos gratuita en TiDB Cloud

TiDB Cloud Starter es MySQL compatible y su plan gratuito incluye 5 GiB de
almacenamiento y 50 millones de Request Units al mes. No tiene coste.

1. Crea una cuenta en <https://tidbcloud.com> y entra en **Create Instance**.
2. Elige **Starter** y la región más cercana a Render (por ejemplo, AWS `us-west-2`
   si Render está en Oregon).
3. Cuando esté lista, pulsa **Connect** → **Public** y genera una contraseña.
   Guarda estos datos:

   | Dato | Ejemplo |
   | --- | --- |
   | Host | `gateway01.us-west-2.prod.aws.tidbcloud.com` |
   | Puerto | `4000` |
   | Usuario | `3Cq5...root` (incluye el prefijo) |
   | Contraseña | la que generaste |
   | Base de datos | `test` por defecto, o `agenda_contactos` |

4. Importa el esquema. Puedes usar el **SQL Editor** del panel de TiDB y pegar el
   contenido de `backend/schema.sql`, o el cliente de MySQL:

   ```bash
   mysql -h TU_HOST -P 4000 -u TU_USUARIO -p \
     --ssl-mode=VERIFY_IDENTITY < backend/schema.sql
   ```

   Si el proveedor no permite `CREATE DATABASE`, crea la base desde el panel y ejecuta
   solo los `CREATE TABLE` del archivo. La tabla `imagenes` es necesaria porque en
   Render Free las fotos se guardan en la base de datos.

5. Comprueba que existen las tablas `usuarios`, `contactos` e `imagenes`.

> El endpoint público de TiDB permite todas las IPs por defecto. Si lo restringes,
> permite las IPs de salida de Render o vuelve a **Allow all public connections**.

> TiDB Starter escala a cero cuando está inactivo. La primera consulta después de un
> rato puede tardar unos segundos; es normal.

### 5.3 Publicar el backend en Render (gratis)

El repositorio incluye `render.yaml`, que crea el servicio con Docker, plan Free,
`rootDir: backend` y las variables necesarias.

1. Entra en <https://dashboard.render.com>, pulsa **New → Blueprint** y conecta tu
   repositorio de GitHub.
2. Render detecta `render.yaml` y crea el servicio `agenda-contactos-daraul`.
3. Te pedirá los valores marcados con `sync: false`:
   - `DB_HOST`: host de TiDB.
   - `DB_NAME`: `agenda_contactos` o `test`.
   - `DB_USER`: usuario completo de TiDB (con prefijo).
   - `DB_PASS`: contraseña de TiDB.
4. El resto ya viene configurado:
   - `DB_PORT=4000`
   - `DB_SSL=true`
   - `DB_SSL_VERIFY=true`
   - `IMAGE_STORAGE=database`
   - `FORCE_HTTPS=true`
5. Pulsa **Apply** y espera a que termine el build. La URL será similar a:

   ```text
   https://agenda-contactos-daraul.onrender.com
   ```

   Si el nombre ya está ocupado, Render añadirá un sufijo; usa la URL real que muestra
   el panel.

6. Comprueba el backend:

   ```bash
   curl https://TU_SERVICIO.onrender.com/
   # {"success":true,"message":"API de Agenda de Contactos","api":"/api"}

   curl https://TU_SERVICIO.onrender.com/api/auth/login.php
   # {"success":false,"message":"Método no permitido"}
   ```

7. Registra un usuario de prueba y comprueba que la foto se sirve como
   `https://TU_SERVICIO.onrender.com/api/imagen.php?archivo=...`.

**Límites del plan Free de Render:**

- El servicio se duerme tras 15 minutos sin tráfico; la primera petición tarda ~1 minuto.
- 750 horas de instancia al mes.
- El sistema de archivos es efímero. Por eso `IMAGE_STORAGE=database` guarda las fotos
  en TiDB y no en `uploads`.
- Render puede reiniciar el servicio en cualquier momento.

**Si prefieres disco persistente (plan de pago):** cambia el plan del servicio a uno
pago, añade un disco montado en `/var/www/html/api/uploads` y define
`IMAGE_STORAGE=filesystem`. El plan Free no permite discos.

### 5.4 Publicar el frontend en GitHub Pages (automático)

El workflow `.github/workflows/deploy.yml` compila el frontend y publica `dist` en
Pages en cada push a `main`.

1. En GitHub: **Settings → Pages → Source: GitHub Actions**.
2. En **Settings → Secrets and variables → Actions → Variables**, crea:
   - **Nombre:** `API_URL`
   - **Valor:** `https://TU_SERVICIO.onrender.com/api`
3. Haz push a `main` o ejecuta el workflow desde
   **Actions → Deploy frontend to GitHub Pages → Run workflow**.
4. La URL pública aparece en **Settings → Pages**:
   `https://TU_USUARIO.github.io/TU_REPO/`.

El workflow escribe `API_URL` en `dist/config.json` durante el build. Para desarrollo
local, `frontend/public/config.json` puede seguir apuntando a
`http://127.0.0.1:8000/api`.

> GitHub Pages sirve por HTTPS; `API_URL` debe ser HTTPS. Render proporciona TLS
> automáticamente, así que no hay contenido mixto.

### 5.5 Alternativa manual (sin GitHub Actions)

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

### 5.6 Alternativa: hosting compartido o VPS

Si prefieres no usar Render:

1. Crea la base de datos en el panel del hosting y anota host, puerto, nombre, usuario
   y contraseña.
2. Importa `backend/schema.sql`. Si no tienes permiso para `CREATE DATABASE`, crea la
   base desde el panel e importa solo los `CREATE TABLE`.
3. Configura `DB_*` y usa `IMAGE_STORAGE=filesystem` (con permisos de escritura en
   `backend/api/uploads`) o `IMAGE_STORAGE=database` (sin permisos de disco).
4. Sube el contenido de `backend/` al hosting. La API debe quedar en una URL como
   `https://tudominio.com/backend/api`.
5. Comprueba `https://tudominio.com/backend/api/auth/login.php` con GET: debe devolver
   “Método no permitido”.
6. Si Apache no recibe el header `Authorization`, aplica el `.htaccess` de la sección 2.4.
7. Usa **HTTPS** en el backend para evitar contenido mixto en GitHub Pages.


---

## 6. Seguridad y decisiones de implementación

- **Contraseñas:** `password_hash()` / `password_verify()` con `PASSWORD_DEFAULT`.
- **Tokens:** `bin2hex(random_bytes(32))`, expiración de 24 h y revocación en logout.
- **SQL:** PDO con sentencias preparadas y `PDO::ATTR_EMULATE_PREPARES => false`.
- **Aislamiento:** toda consulta de contactos incluye `usuario_id = ?`.
- **Subidas:** validación de extensión, MIME real con `finfo` y coherencia entre ambos;
  límite de 5 MB; nombres únicos con `uniqid()`.
- **Limpieza:** al reemplazar o eliminar una imagen se borra el archivo anterior o su
  fila en la tabla `imagenes`.
- **Imágenes en base de datos:** se guardan como `LONGBLOB` y se sirven desde
  `api/imagen.php`, que valida el nombre, el MIME y usa `X-Content-Type-Options: nosniff`.
- **TLS:** `DB_SSL` activa la conexión cifrada con MySQL gestionado (TiDB Cloud) y
  `FORCE_HTTPS` garantiza URLs `https://` detrás del proxy de Render.
- **Docker:** Apache escucha en la variable `PORT`, conserva el header `Authorization`
  y no expone archivos fuera de `backend/`.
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
| `Error de conexión` | Credenciales, base o TLS incorrectos | Revisa `DB_*`; en TiDB usa `DB_PORT=4000` y `DB_SSL=true` |
| `SSL connection error` en Render | El CA del sistema no coincide | Prueba `DB_SSL_VERIFY=false` (sigue cifrado) o define `DB_SSL_CA` con el certificado ISRG Root X1 |
| `401 No autorizado o token expirado` | Token vencido, logout o header eliminado | Vuelve a iniciar sesión; en Apache aplica el `.htaccess` de la sección 2.4 |
| `No se pudo cargar config.json` | `config.json` no existe en el build o la ruta es incorrecta | Verifica `frontend/public/config.json` y vuelve a compilar |
| Error de CORS | Backend sin `cors.php` o URL equivocada | Confirma que todos los endpoints incluyen `config/cors.php` |
| Las imágenes no cargan | `IMAGE_STORAGE` no coincide con el almacenamiento o falta la tabla | Usa `filesystem` con permisos en `uploads`, o `database` con la tabla `imagenes` |
| `404` al abrir una foto en modo database | La tabla `imagenes` está vacía o el archivo se borró | Importa `schema.sql` y vuelve a subir la foto |
| `404` al recargar una ruta en producción | Se está usando history mode sin rewrites | El proyecto usa hash history (`/#/contactos`), no requiere rewrites |
| El servicio tarda ~1 minuto | Render Free se durmió por inactividad | Es normal; la siguiente petición lo despierta |
| Contenido mixto en GitHub Pages | API en HTTP | Usa HTTPS en el backend (Render ya lo hace) |
| `413` al subir una foto | Límite de PHP menor a 5 MB | Ajusta `upload_max_filesize` y `post_max_size` en PHP |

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
