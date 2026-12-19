# Train & Rescue

Aplicación web de entrenamientos de salvamento y socorrismo, hecha con Laravel, Inertia y Vue.

Esta guía explica cómo instalar y arrancar el proyecto en local con Docker (Laravel Sail). Los pasos están probados en Windows con WSL2, y en Linux o macOS son los mismos.

## Requisitos

- **Git**
- **Docker Desktop** ([descargar](https://www.docker.com/products/docker-desktop/))
- **Solo en Windows: WSL2** con una distribución Linux, por ejemplo Ubuntu. Se instala abriendo PowerShell como administrador y ejecutando:

  ```powershell
  wsl --install
  ```

  En Docker Desktop, activa *Settings > Resources > WSL Integration* para tu distribución.

> Puede hacer falta reiniciar el ordenador después de instalar WSL2 y Docker Desktop.

No hace falta tener PHP, Composer ni Node instalados en tu equipo: todo se ejecuta dentro de los contenedores.

En Windows, ejecuta todos los comandos siguientes desde la terminal de WSL (Ubuntu), no desde PowerShell ni CMD.

## Instalación

### 1. Clonar el repositorio

```bash
git clone https://github.com/adriandieste/trainrescue.git
cd trainrescue
```

### 2. Crear el archivo `.env`

```bash
cp .env.example .env
```

Abre `.env` y cambia estas variables para que apunten a los contenedores de Docker:

```env
DB_CONNECTION=mariadb
DB_HOST=mariadb
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

Las líneas de base de datos vienen comentadas con `#` en `.env.example`: quita el `#` al editarlas.

### 3. Instalar las dependencias de PHP (Composer)

Como todavía no existe la carpeta `vendor`, se usa un contenedor temporal con Composer:

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs
```

### 4. Arrancar los contenedores

```bash
./vendor/bin/sail up -d
```

La primera vez tarda varios minutos porque construye la imagen. Si prefieres, `docker compose up -d` hace lo mismo.

Para no tener que escribir `./vendor/bin/sail` cada vez, puedes crear un alias:

```bash
alias sail='sh $([ -f sail ] && echo sail || echo vendor/bin/sail)'
```

### 5. Generar la clave de la aplicación

```bash
./vendor/bin/sail artisan key:generate
```

### 6. Crear las tablas de la base de datos

```bash
./vendor/bin/sail artisan migrate
```

### 7. Cargar los datos iniciales

```bash
./vendor/bin/sail artisan db:seed --class=PredefinedExerciseSeeder
./vendor/bin/sail artisan db:seed --class=PerformanceTestSeeder
```

> No ejecutes `db:seed` sin `--class`: el seeder por defecto intenta crear usuarios en un club que no existe y falla.

### 8. Instalar las dependencias de JavaScript y arrancar Vite

```bash
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Deja esta terminal abierta mientras trabajas: `npm run dev` recompila el front al guardar cambios.

### 9. Abrir la aplicación

- **Aplicación:** http://localhost
- **Mailpit** (bandeja donde llegan los correos que envía la app en local): http://localhost:8025

Al principio no hay ningún usuario: regístrate desde la propia aplicación para crear tu cuenta.

## Inicio de sesión con Google (opcional)

El login con Google solo funciona si añades tus credenciales de Google Cloud en `.env`:

```env
GOOGLE_CLIENT_ID=tu-client-id
GOOGLE_CLIENT_SECRET=tu-client-secret
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

En la consola de Google Cloud, añade `http://localhost/auth/google/callback` como URI de redirección autorizada.

## Instalar la app en el móvil (PWA)

Train & Rescue se puede instalar como app en el iPhone o en Android. Para eso el móvil tiene que abrir la web por **HTTPS**, así que en local se usa un túnel temporal de Cloudflare (gratis y sin cuenta).

1. Compila los recursos (el túnel no sirve el servidor de desarrollo de Vite, y el service worker solo se activa con la versión compilada):

   ```bash
   sail npm run build
   ```

   Si tienes `npm run dev` en marcha, páralo antes: mientras exista `public/hot`, Laravel carga los recursos desde Vite.

2. Arranca el túnel:

   ```bash
   docker compose --profile tunnel up --no-deps cloudflared
   ```

   En la salida aparece una dirección del tipo `https://algo-aleatorio.trycloudflare.com`.

3. En el iPhone, abre esa dirección en **Safari**, pulsa **Compartir > Añadir a pantalla de inicio** y confirma. En Android, Chrome ofrece **Instalar app**.

La dirección del túnel cambia cada vez que lo arrancas y deja de funcionar al pararlo (`Ctrl+C`), así que la app instalada solo sirve mientras el túnel esté activo. Para usarla a diario hace falta publicar la web en un hosting con dominio y HTTPS.

El inicio de sesión con Google no funciona a través del túnel, porque Google solo acepta las direcciones de retorno registradas. Usa email y contraseña para probar.

## Arrancar el proyecto otra vez

Una vez instalado, para volver a trabajar con él basta con:

```bash
docker compose up -d
docker compose exec -u sail laravel.test npm run dev
```

Para pararlo:

```bash
docker compose down
```

## Comandos útiles

| Acción | Comando |
| --- | --- |
| Ejecutar los tests | `./vendor/bin/sail artisan test` |
| Ver los logs de los contenedores | `./vendor/bin/sail logs -f` |
| Abrir una terminal en el contenedor | `./vendor/bin/sail shell` |
| Recrear la base de datos desde cero | `./vendor/bin/sail artisan migrate:fresh` |
| Compilar el front para producción | `./vendor/bin/sail npm run build` |

## Problemas frecuentes

- **El puerto 80 o 3306 ya está en uso:** cierra el programa que lo usa (XAMPP, otro MySQL...) o cambia `APP_PORT` o `FORWARD_DB_PORT` en `.env`.
- **`docker: command not found` en WSL:** comprueba que Docker Desktop está abierto y que la integración con WSL está activada para tu distribución.
- **Errores de permisos en `storage` o `bootstrap/cache`:** ejecuta `./vendor/bin/sail root-shell` y dentro `chmod -R 777 storage bootstrap/cache`.

## Licencia

Construido sobre el framework [Laravel](https://laravel.com), con licencia [MIT](https://opensource.org/licenses/MIT).
