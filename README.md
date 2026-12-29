# Día de Monte: API

API REST para gestionar fincas cinegéticas y vender plazas en sus jornadas de caza. La usan dos clientes:

- [Web](https://github.com/PedritoSerrano/dia-de-monte-web) (Angular)
- [App móvil](https://github.com/PedritoSerrano/dia-de-monte-app) para clientes y organizadores (Flutter)

**Tecnologías:** PHP 8.2, Laravel 12, Sanctum, MySQL o MariaDB, PHPUnit.

## Qué resuelve

- **Sin sobreventa.** Al reservar, una transacción bloquea la finca y comprueba las plazas libres. Si dos personas piden la última a la vez, solo entra una.
- **Precios que no cambian después.** Cada reserva guarda su total al crearse; subir el precio de la finca no altera lo ya reservado.
- **Permisos por rol.** Cada organizador solo alcanza sus fincas, jornadas y reservas. Nadie puede registrarse como administrador ni tocar datos ajenos, y suspender una cuenta corta su acceso al momento.
- **Condiciones fijas.** La señal y el plazo de cancelación se guardan con la reserva: si la finca los cambia, no afectan a las anteriores.
- **Datos personales.** El DNI, la licencia y el seguro de los asistentes se guardan cifrados, no salen en los listados y se borran un año después de la jornada.
- **Avisos por correo** al pedir, aceptar o cancelar una reserva, al cambiar las condiciones de una jornada, y un recordatorio antes de la jornada.
- **Fotos comprobadas.** Se valida el contenido real de cada imagen, no solo su extensión.

## Instalación

Necesitas PHP 8.2 o superior, Composer y MySQL o MariaDB.

```bash
git clone https://github.com/PedritoSerrano/dia-de-monte-api.git
cd dia-de-monte-api/laravel-api
composer install
cp .env.example .env
php artisan key:generate
```

Crea una base de datos llamada `fuerza_natural`, ajusta los datos `DB_*` de `.env` si hace falta y termina con:

```bash
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

La API queda en `http://localhost:8000/api`.

`--seed` carga fincas, jornadas y reservas de ejemplo con estas cuentas:

| Rol | Email | Contraseña |
| --- | --- | --- |
| Administrador | admin@example.com | admin123 |
| Cazador | cazador@example.com | cazador123 |
| Organizador | propietario@example.com | propietario123 |

Para dar permisos de administrador a una cuenta propia: `php artisan usuario:hacer-admin email@ejemplo.com`.

## Correos y tareas diarias

Con `MAIL_MAILER=log` los correos se escriben en el registro. Para enviarlos, rellena los datos `MAIL_*` con los de tu proveedor SMTP. `FRONTEND_URL` es la dirección de la web a la que enlazan.

Los recordatorios, el cierre de las jornadas pasadas y el borrado de datos personales los hace `reservas:diario`. En el servidor hace falta esta línea de cron:

```
* * * * * cd /ruta/a/laravel-api && php artisan schedule:run
```

El plan gratuito de Render no la ejecuta.

## Rutas principales

Las rutas con sesión esperan la cabecera `Authorization: Bearer <token>`.

| Método | Ruta | Acceso | Qué hace |
| --- | --- | --- | --- |
| POST | `/register`, `/login` | Público | Crea la cuenta o inicia sesión y devuelve el token |
| GET | `/fincas` | Público | Fincas activas. Admite `search`, `provincia`, `page` y `per_page` |
| GET | `/fincas/{id}`, `/fincas/{id}/resenas` | Público | Detalle y reseñas |
| GET | `/fincas/{id}/jornadas` | Público | Jornadas abiertas con sus plazas libres y su ficha (cupo, especies, terreno, garantía...), sin datos de quien ha reservado |
| GET | `/jornadas`, `/organizadores/{id}` | Público | Jornadas abiertas de todas las fincas o de un organizador, con su WhatsApp si lo ha puesto |
| POST | `/forgot-password`, `/reset-password` | Público | Cambio de contraseña por correo |
| GET, PATCH, DELETE | `/user`, `/mi-perfil` | Con sesión | Consulta, edita o borra la cuenta propia |
| GET, POST | `/mis-reservas` | Con sesión | Lista las reservas propias o crea una |
| POST, PATCH | `/mis-reservas/{id}/cancelar`, `/mis-reservas/{id}/asistentes` | Con sesión | Cancela la reserva o guarda quién viene |
| GET, POST | `/mis-valoraciones` | Con sesión | Reseñas propias |
| GET, POST, PATCH, DELETE | `/mis-fincas` | Con sesión | Gestiona las fincas propias y sus fotos |
| CRUD | `/eventos`, `/reservas` | Organizador | Jornadas y reservas de sus fincas. Borrar reservas, solo el administrador |
| POST | `/eventos/importar` | Organizador | Publica la temporada entera y da de alta las fincas nuevas. Con `comprobar`, solo dice qué pasaría con cada fila |
| POST, GET | `/eventos/{id}/cancelar`, `/asistentes`, `/sorteo` | Organizador | Suspende y avisa, da la lista del día o reparte puestos |
| CRUD | `/usuarios`, `/fincas`, `/valoraciones`, `/comprovantes` | Administrador | Gestión completa |

Ejemplo:

```bash
curl -X POST http://localhost:8000/api/mis-reservas \
  -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -d finca_id=1 -d fecha=2027-02-14 -d tipo_reserva=rececho -d numero_personas=3
```

Si no quedan plazas, responde `422` con el motivo.

## Tests

```bash
php artisan test
```

Usan SQLite en memoria, así que no necesitan base de datos ni archivo `.env`. En cada cambio, GitHub Actions los pasa con PHP 8.2 y 8.4, prueba las migraciones en MariaDB y comprueba que el contenedor arranca.

## Demo en Render

`render.yaml` describe dos servicios gratuitos con Docker: esta API, con SQLite, y la [web](https://github.com/PedritoSerrano/dia-de-monte-web). En Render: **New > Blueprint**, elige este repositorio y confirma. Si alguna dirección cambia, corrige `CORS_ALLOWED_ORIGINS`, `FRONTEND_URL` y `API_URL`.

El plan gratuito se duerme tras 15 minutos sin visitas, por lo que la primera petición puede tardar cerca de un minuto. Cada arranque borra los cambios y vuelve a cargar los datos de ejemplo.

Para producción hace falta una base de datos persistente y dejar `APP_DEMO` sin definir.

## Fotos de ejemplo

Las de `public/ejemplo` son de Wikimedia Commons. Autores y licencias, en [CREDITOS.md](laravel-api/public/ejemplo/CREDITOS.md).

## Autor

Pedro Serrano Romero
