# Sistema de inventario de activos

Plan actualizado el 23 de diciembre de 2026. La primera versión y la segunda (roles, datos contables, conteos y reportes) están implementadas. Las secciones siguientes describen la primera versión; lo que cambió después está en «Segunda versión».

## Segunda versión

- **Roles**: Administrador (todo), Operador (activos y conteos, sin bajas ni catálogos) y Consulta (solo lectura). Los permisos de cada rol están en `app/Enums/UserRole.php` y se aplican en `routes/web.php`.
- **Usuarios**: los crea un administrador; la persona define su contraseña desde un enlace enviado por correo. Se desactivan, no se eliminan. El primer administrador de producción se crea con `php artisan inventory:create-admin`.
- **Activos**: categoría, costo de compra en soles, proveedor, factura y fin de garantía. Un número de serie repetido genera un aviso.
- **Excel**: cada fila se guarda entera o se rechaza. Fechas en DD/MM/AAAA. Reimportar una exportación sin cambios no genera movimientos.
- **Fotos**: hasta 8 por activo, de 4 MB cada una. `php.ini` debe admitirlo (ver `.env.example`).
- **Etiquetas QR**: apuntan a la ficha del activo según `APP_URL`, que debe ser la dirección definitiva antes de imprimirlas.
- **Conteos**: al abrir uno se fija la lista esperada; al cerrarlo, lo pendiente queda como faltante. Los traslados de activos fuera de lugar se confirman uno por uno.
- **Reportes**: movimientos con filtros y exportación, y actas imprimibles de entrega y devolución por responsable.
- **Fechas**: se guardan en UTC y los filtros usan `APP_DISPLAY_TIMEZONE` (por defecto `America/Lima`).

## Contexto

El sistema se construye en el proyecto ya creado en `/home/abitae/Proyectos/Inventario/inventarios`.

Decisiones acordadas:

- Inventario de **activos/equipos**: cada ítem tiene código único, responsable, área y sucursal.
- Primera versión **completa**: catálogos, CRUD, login e historial de traslados.
- Frontend: starter kit oficial Vue de Laravel 13 (Inertia 3, Vue 3 Composition API, TypeScript, Tailwind 4, shadcn-vue y Fortify).
- Testing: **Pest** (el kit se generó con Pest 5; PHPUnit queda como motor interno).
- Base de datos de desarrollo: **MySQL** (`inventarios`). Los tests usan SQLite en memoria.

## Estado actual del proyecto

El esqueleto ya está instalado y no hay que volver a ejecutar `laravel new`.

| Pieza                                                          | Estado                             |
| -------------------------------------------------------------- | ---------------------------------- |
| Laravel 13.49, PHP 8.5, Boost, Wayfinder                       | Instalado                          |
| Starter kit Vue (Inertia 3.8, Fortify, shadcn-vue, TypeScript) | Instalado                          |
| Login, logout, recuperación de contraseña, perfil y apariencia | Del kit, en español                |
| Dashboard autenticado                                          | Totales y últimos movimientos      |
| Registro público                                               | Deshabilitado                      |
| Locale                                                         | `APP_LOCALE=es`                    |
| Nombre de la app                                               | `Inventario`                       |
| Modelos, migraciones y páginas de inventario                   | Implementados                      |
| Base MySQL `inventarios`                                       | Creada, migrada y sembrada         |
| SQLite del kit (`database/database.sqlite`)                    | Migrado con tablas del starter kit |

Las rutas actuales están en `routes/web.php` y `routes/settings.php`.

Stack resultante:

- Backend: Laravel + Fortify + Inertia
- Frontend: Vue 3 + TypeScript en `resources/js/`
- UI: layout sidebar del kit y componentes shadcn-vue ya presentes (`Button`, `Input`, `Select`, `Dialog`, `Card`, `Badge`, `Sidebar`, etc.)
- Formularios: componente `<Form>` de Inertia y helpers Wayfinder (`@/actions`, `@/routes`)
- Avisos: flash toast del kit (`Inertia::flash('toast', ...)`)
- Los controladores de inventario devolverán `Inertia::render(...)` con props; las pantallas serán páginas Vue en `resources/js/pages/`

Convenciones a respetar al implementar:

- Modelos con atributos `#[Fillable]` / `#[Hidden]` y `casts()` como `User`.
- Controladores delgados, Form Requests y un servicio de dominio para movimientos.
- Tests Feature en Pest, siguiendo `tests/Feature/DashboardTest.php` y `tests/Pest.php`.
- Enlaces y formularios Vue con Wayfinder, no con URLs escritas a mano.

## Puesta a punto inmediata

Antes de implementar el inventario:

1. Crear la base MySQL `inventarios` y ejecutar `php artisan migrate`.
2. Confirmar que login y dashboard del kit cargan contra MySQL.
3. Cambiar `APP_NAME` a un nombre de producto (por ejemplo `Inventario`).
4. Continuar con las fases de este plan.

Comando de referencia, solo si hubiera que recrear el proyecto desde cero:

```sh
laravel new inventarios --vue --pest --database=mysql --boost --npm --no-interaction
```

## Modelo de datos

Los responsables son un catálogo de personas (empleados), separado de los usuarios que inician sesión. Un área pertenece a una sucursal. El activo guarda su ubicación y responsable actuales; cada cambio queda en el historial.

```mermaid
erDiagram
    Branch ||--o{ Area : tiene
    Branch ||--o{ Responsible : asigna
    Area ||--o{ Responsible : ubica
    Branch ||--o{ Asset : ubica
    Area ||--o{ Asset : ubica
    Responsible ||--o{ Asset : custodia
    Asset ||--o{ AssetMovement : registra
    User ||--o{ AssetMovement : ejecuta
```

Tablas:

- `branches`: `name`, `code` único, `address` opcional, `is_active`, timestamps
- `areas`: `branch_id`, `name`, `code`, `is_active`, timestamps; único `(branch_id, code)`
- `responsibles`: `name`, `email` opcional, `phone` opcional, `branch_id` opcional, `area_id` opcional, `is_active`, timestamps
- `assets`: `code` único, `name`, `description` opcional, `serial_number` opcional, `brand`/`model` opcionales, `status`, `branch_id`, `area_id`, `responsible_id` nullable, `acquired_at` opcional, `notes` opcional, timestamps
- `asset_movements`: `asset_id`, `user_id`, `type`, `from_branch_id`, `to_branch_id`, `from_area_id`, `to_area_id`, `from_responsible_id`, `to_responsible_id`, `from_status`, `to_status`, `notes`, `created_at`

Índices previstos: `assets.status`, `assets.branch_id`, `assets.area_id`, `assets.responsible_id`, y búsqueda por `assets.code` / `assets.name`. Las claves foráneas de catálogo usan `restrictOnDelete`. Los movimientos se conservan aunque el activo cambie de ubicación.

Enums PHP (TitleCase):

- `AssetStatus`: `Disponible`, `Asignado`, `EnReparacion`, `DadoDeBaja` (valores persistidos: `disponible`, `asignado`, `en_reparacion`, `dado_de_baja`)
- `AssetMovementType`: `Alta`, `Asignacion`, `Traslado`, `CambioEstado`, `Baja` (valores: `alta`, `asignacion`, `traslado`, `cambio_estado`, `baja`)

Reglas:

- Código del activo autogenerado (`ACT-000001`) e inmutable; único en base de datos.
- El área debe pertenecer a la sucursal elegida.
- Un activo `asignado` requiere responsable.
- Un activo `dado_de_baja` no admite traslado ni reasignación; solo consulta e historial.
- No se borra una sucursal, área o responsable con activos asociados; se desactiva.
- Los catálogos inactivos no aparecen en altas ni traslados nuevos; sí se muestran en registros históricos.
- El código no se edita después del alta.
- Alta, traslado, asignación, cambio de estado y baja se persisten en una transacción junto con el movimiento.

## Autenticación y acceso

El starter kit Vue ya incluye login, logout, recuperación de contraseña y perfil, usando Fortify. El usuario implementa `MustVerifyEmail`; las rutas de inventario usarán `auth` y `verified`, igual que el dashboard.

Pendiente sobre el kit:

- Deshabilitar `Features::registration()` en `config/fortify.php`.
- Quitar enlaces de registro en `Login.vue` y `Welcome.vue`. Los tests de registro ya se omiten si la feature está apagada.
- Sembrar un administrador verificado: `admin@inventario.local` / `password`.
- Poner locale e interfaz en español (`APP_LOCALE=es`, `APP_FALLBACK_LOCALE=es`, `APP_FAKER_LOCALE=es_ES`).
- Publicar traducciones de Laravel (`lang/es`) y traducir las pantallas del kit: login, recuperar/restablecer contraseña, verificación de correo, dashboard, perfil, seguridad, sidebar y layout de autenticación.
- Sustituir la página `Welcome` por redirección a login o dashboard.
- Quitar del sidebar los enlaces de repositorio y documentación del starter kit.

En la primera versión cualquier usuario autenticado gestionaba catálogos y activos; ahora depende de su rol.

## Funcionalidad

Páginas Vue con el layout autenticado del kit y navegación en el sidebar: Dashboard, Sucursales, Áreas, Responsables y Activos.

- **Dashboard**: totales por estado y por sucursal, últimos movimientos.
- **Sucursales, áreas y responsables**: listado, alta, edición y desactivación. El formulario de área y responsable filtra opciones según la sucursal.
- **Activos**: listado paginado con búsqueda por código/nombre y filtros por sucursal, área, responsable y estado; alta, detalle y edición de datos descriptivos.
- **Traslado / asignación**: formulario en el detalle del activo para cambiar sucursal, área y/o responsable; actualiza el activo y crea el movimiento.
- **Cambio de estado / baja**: acción en el detalle; deja movimiento `cambio_estado` o `baja`.
- **Historial**: línea de tiempo en el detalle del activo, con usuario, fecha, tipo y origen/destino.

Al crear un activo se registra el movimiento `alta`.

Controladores resource, Form Requests para validación, y `AssetMovementService` para altas, traslados y cambios de estado. El filtrado de áreas según sucursal se resuelve en el formulario Vue con las props del controlador. Tras crear rutas nuevas, Wayfinder regenera los helpers TypeScript.

Archivos principales a crear o tocar:

- `routes/web.php`
- `config/fortify.php`, `.env`, `.env.example`
- modelos y enums en `app/Models/` y `app/Enums/`
- migraciones, factories y seeders en `database/`
- `app/Http/Controllers/` y `app/Http/Requests/`
- `app/Services/AssetMovementService.php`
- páginas Vue en `resources/js/pages/`
- `resources/js/components/AppSidebar.vue` y textos del kit
- `database/seeders/DatabaseSeeder.php`
- `lang/es/`
- tests Feature en `tests/Feature/`

## Datos de ejemplo

El seeder creará:

- usuario administrador verificado
- 2 sucursales, varias áreas y responsables
- activos de ejemplo con códigos únicos, estados distintos y al menos un traslado en el historial

## Pruebas y verificación

Tests Feature con Pest e Inertia:

- visitante redirigido al login
- código de activo único y autogenerado
- el área debe pertenecer a la sucursal
- un activo asignado exige responsable
- CRUD de catálogos y activos
- un traslado actualiza el activo y crea el movimiento
- un activo dado de baja no se puede trasladar
- no se elimina un catálogo con activos asociados
- las respuestas Inertia renderizan el componente Vue esperado

Después: `php artisan test --compact`, `vendor/bin/pint --dirty --format agent`, `vendor/bin/phpstan analyse`, `npm run types:check`, `npm run build`, y verificación en el navegador del flujo login → alta de activo → traslado → historial, más filtros del listado.

## Fuera de alcance

Equipos del starter kit, passkeys, 2FA, permisos por sucursal, depreciación, varias monedas y notificaciones.

## Tareas

- [x] Crear el proyecto con starter kit Vue, Pest, Boost y autenticación del kit
- [x] Crear la base MySQL `inventarios`, migrar y comprobar login/dashboard
- [x] Nombrar la aplicación, deshabilitar registro público y poner locale e interfaz en español
- [x] Crear migraciones, modelos, relaciones, factories y enums de estado/movimiento
- [x] CRUD de sucursales, áreas y responsables con validación de pertenencia y desactivación
- [x] CRUD de activos con código único autogenerado, búsqueda, filtros y paginación
- [x] Traslados, asignaciones, cambios de estado, baja e historial transaccional
- [x] Dashboard y páginas Vue del inventario con el layout y el sidebar del kit
- [x] Sembrar admin, catálogos, activos y movimientos de ejemplo
- [x] Tests Feature, Pint, PHPStan y verificación del flujo en el navegador
