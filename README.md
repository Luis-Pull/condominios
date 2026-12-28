# Condominios

Backend de la plataforma de administración de condominios: padrón de unidades y residentes, liquidación de gastos comunes, cobranza, avisos, reclamos, mantenimiento y los demás módulos del diseño de base de datos.

Parte de la plantilla Back__Core: Laravel 13 con Pest, Pint, Larastan, L5-Swagger, Laravel Boost y Laravel Pennant.

## Base de datos local

El entorno local usa PostgreSQL 15 o posterior. Crea un usuario y la base de datos, y dale al usuario `CREATEDB`: cada tenant tiene su propia base de datos, que la aplicación crea junto con él.

```sh
psql -U postgres -c "CREATE ROLE condominios WITH LOGIN PASSWORD 'secret' CREATEDB;"
psql -U postgres -c "CREATE DATABASE condominios OWNER condominios;"
```

Para un usuario que ya existe, otórgalo con `ALTER ROLE condominios CREATEDB;`. Las credenciales van en `DB_USERNAME` y `DB_PASSWORD` del `.env`, antes de correr las migraciones; el orden completo está en "Puesta en marcha". Las pruebas siguen usando la configuración de `phpunit.xml`, que es SQLite en memoria.

Para correr las pruebas con PostgreSQL, crea una vez una base de datos solo para ellas, porque borran sus tablas, y nómbrala en el comando:

```sh
psql -U postgres -c "CREATE DATABASE condominios_test OWNER condominios;"
DB_CONNECTION=pgsql DB_DATABASE=condominios_test php artisan test
```

Sin `DB_DATABASE`, la ejecución hereda `:memory:` de `phpunit.xml` y crea en PostgreSQL una base de datos con ese nombre.

## Puesta en marcha

Requisitos: PHP 8.5, Composer, Node.js y PostgreSQL 15 o posterior.

```bash
git clone git@github.com:Luis-Pull/condominios.git
cd condominios
bin/contributor-setup
cp .env.example .env
```

Antes de seguir, crea el usuario y la base de datos como indica "Base de datos local" y define `DB_PASSWORD` en `.env`. Luego:

```bash
composer run setup
composer run dev
```

`composer run setup` necesita la base de datos creada y sus credenciales en `.env`: instala las dependencias, conserva el `.env` existente, genera la llave de la aplicación, corre las migraciones y compila los assets. `bin/contributor-setup` configura la firma de commits y los hooks; las reglas para proponer cambios están en `.github/CONTRIBUTING.md`.

Antes de abrir un pull request, ejecuta lo que corre el check `Laravel`: los comandos están en la sección "El check de la tecnología" de `.github/CONTRIBUTING.md`.

### Llaves de los tokens

Los tokens de acceso se firman con un par de llaves RSA, el mismo para todos los tenants. Sin llaves, las rutas de la API de un tenant y las de OAuth responden 500.

- **En el entorno local**: `php artisan passport:keys` las crea en `storage/`, y Git ignora esos archivos. En `.env`, `PASSPORT_PRIVATE_KEY` y `PASSPORT_PUBLIC_KEY` van vacías.
- **En los demás entornos**: van en esas dos variables, nunca en un archivo ni en el repositorio.
- **En las pruebas**: una prueba que llama a la API de un tenant, o que emite tokens, usa `Tests\Concerns\UsesPassportKeys`, que crea el par en memoria.

### Acceso del portal

El portal obtiene los tokens de un usuario con OAuth: Authorization Code con PKCE, como cliente público, sin secreto. La contraseña se escribe en una página de esta aplicación y nunca pasa por el portal. Para que pueda entrar hay que definir, en cada entorno:

| Variable | Valor |
| --- | --- |
| `PORTAL_CLIENT_ID` | El id del portal, un UUID de versión 4 que genera `uuidgen`. Es el mismo en todos los tenants |
| `PORTAL_REDIRECT_URIS` | Las URL a las que vuelve el navegador después del login, completas y separadas por comas |
| `PORTAL_ORIGINS` | Los orígenes que pueden llamar a la API y pedir tokens desde el navegador, como `https://portal.example.com`, separados por comas |

Las tres están vacías por defecto: ningún portal puede entrar y ningún otro origen puede llamar. Después de cambiar una de las dos primeras, corre `php artisan auth:sync-clients`, que escribe en los tenants que ya existen los clientes que el entorno configura; un tenant nuevo nace con ellos. Un cliente revocado en un tenant sigue revocado, y si cambia el id del portal, su cliente anterior queda activo en la base. El de la documentación, en cambio, se revoca cuando el entorno deja de configurarlo, como explica la sección siguiente.

Al desplegar, además:

- Define las llaves de los tokens y corre las migraciones, también las de los tenants (`php artisan tenants:migrate`), antes de `auth:sync-clients`.
- Sirve la aplicación por HTTPS, con `APP_URL` y `SESSION_SECURE_COOKIE=true`.
- Corre `php artisan schedule:run` cada minuto con cron, o deja `php artisan schedule:work` corriendo: sin eso no se borran los tokens vencidos.
- Si hay un proxy o un balanceador delante, decláralo con `trustProxies` en `bootstrap/app.php`. Sin eso, todas las personas parecen venir de la misma dirección y comparten el límite de intentos del login.

### Llamar a la API desde su documentación

`/api/documentation` muestra todas las rutas. Para llamar en el entorno local a las de un tenant, la página entra como otro cliente OAuth, con las mismas reglas que el portal. Una sola vez:

1. Crea las llaves con `php artisan passport:keys`, si aún no existen.
2. En `.env`, define las dos variables de la página, vacías por defecto:

   | Variable | Valor |
   | --- | --- |
   | `API_DOCS_CLIENT_ID` | Un UUID de versión 4 que genera `uuidgen`, distinto del id del portal |
   | `API_DOCS_REDIRECT_URIS` | `http://localhost:8000/api/oauth2-callback`: el origen con el que abres la página, seguido de `/api/oauth2-callback` |

3. Crea el tenant de demostración: `php artisan db:seed --class='App\OrgUnits\Database\Seeders\DemoTenantSeeder'`.
4. Corre `php artisan auth:sync-clients`, que escribe el cliente en los tenants que ya existían.

Después, abre `http://localhost:8000/api/documentation?tenant=demo`, o elige el tenant en la parte superior de la página. Presiona "Authorize", deja `client_secret` vacío y entra como `manager@example.com` con la contraseña `password`. Al volver, "Try it out" llama a las rutas con el token de esa persona. Un token solo vale en su tenant: al elegir otro, autoriza de nuevo.

Abre la página con el mismo origen de `API_DOCS_REDIRECT_URIS`: `localhost` y `127.0.0.1` son distintos. No definas estas variables en producción. Sin ellas la página muestra las rutas, pero nadie puede entrar desde ella.

Después de vaciar las variables o de cambiar `API_DOCS_CLIENT_ID`, corre `php artisan auth:sync-clients`: revoca en todos los tenants el cliente anterior de la documentación, sin borrarlo. Si no queda ningún cliente configurado, lo revoca igual y termina con el error `No client is configured`. Un cliente revocado no obtiene tokens nuevos, y la API responde 401 a los que ya tenía. Un id revocado no se restaura, y el comando avisa en qué tenants está revocado: para volver a configurar la documentación, usa uno nuevo.

## Conceptos

- **Tenant**: la administradora que gestiona uno o más condominios.
- **Site**: el condominio.
- **Department**: un área interna del site, como finanzas, contabilidad o mantenimiento.

Los edificios, unidades (departamentos, cocheras, bauleras) y áreas comunes forman una estructura aparte, en `app/Registry/`. Un área común pertenece a un edificio o a todo el condominio; un department nunca es un lugar.

## Tenancy

Cada tenant tiene su propia base de datos, `condominios_tenant_<id>`, y se identifica por la ruta: `/api/tenants/{tenant}` en la API y `/tenants/{tenant}` en las páginas del login y OAuth. La base de un tenant guarda también sus usuarios, y los clientes y tokens OAuth de Laravel Passport: el mismo correo en dos tenants son dos cuentas, y un token solo vale en el tenant que lo emitió. La base central guarda la tabla `tenants`, las sesiones, la caché, las colas y las features de Pennant. Lo implementa `app/Tenancy/` con `stancl/tenancy`.

- **Crear un tenant**: `php artisan tenants:create acme "Acme"` crea el tenant con su base de datos y corre sus migraciones. Si falla, no crea nada y termina con un código distinto de cero.
- **Crear un gerente de un tenant**: `php artisan users:create acme ana@example.com "Ana Pérez" --manager` crea su cuenta y le da el rol de gerente, vigente de inmediato en todos los condominios; por las zonas horarias, la fecha de inicio que se guarda puede ser la del día anterior al local. Pide la contraseña dos veces, sin mostrarla; no se pasa como argumento, y con `--no-interaction` el comando falla. El correo va en minúsculas. Falla sin crear nada si el tenant no existe o ya tiene un usuario con ese correo.
- **Tenant de demostración**: `php artisan db:seed --class='App\OrgUnits\Database\Seeders\DemoTenantSeeder'` crea el tenant `demo` con dos sites, sus departments y tres usuarios, todos con la contraseña `password`: `manager@example.com`, gerente; `committee@example.com`, del comité de Los Olivos, y `owner@example.com`, propietario de la unidad `A-101` de Los Olivos. Volver a correrlo crea lo que falte y no cambia lo que ya existe. En producción se niega y no crea nada. Si ya tenías un tenant `demo`, corre antes `php artisan tenants:migrate`.
- **Id del tenant**: minúsculas, dígitos y guiones, sin empezar con guion; no puede ser `0`. El nombre de su base de datos no puede pasar de 63 caracteres, el límite de PostgreSQL, así que quedan 44 para el id.
- **Rutas de un tenant**: las de la API van bajo `api/tenants/{tenant}` con el grupo de middleware `tenant.api`, definido en `bootstrap/app.php`: usa la base del tenant y exige un token de un usuario de ese tenant. Sin un token válido en el tenant responde 401; si el usuario es de otro tenant, 403. Una prueba falla si una ruta de la API no usa el grupo.
- **Páginas de un tenant**: las del navegador van bajo `tenants/{tenant}` con `IdentifyTenant` y el grupo `web`, que ata la sesión a su tenant: al pasar a otro, la sesión se descarta. No llevan token.
- **Migraciones de un tenant**: van en `app/<Módulo>/Database/Migrations/Tenant/` y corren al crear el tenant; `php artisan tenants:migrate` las corre en los que ya existen. Las de la base central van en `app/<Módulo>/Database/Migrations/`.
- **Tablas de un tenant**: llevan `tenant_id` con el id del tenant como valor por defecto (`tenant('id')` en la migración), así que el código no lo escribe. Sus llaves únicas y foráneas empiezan por él: una tabla de un site referencia `(tenant_id, site_id)` y una de un department, `(tenant_id, site_id, department_id)`. Una columna que nombra a un usuario referencia `users` con `(tenant_id, <columna>)` y `restrictOnDelete`: un usuario que figura en un registro no se puede borrar. Una prueba de `app/Auth/` lo exige en las tablas de todos los módulos.
- **Tablas de Passport**: las `oauth_*` son las del paquete y no llevan `tenant_id`. No corras `passport:install` ni `install:api --passport`: crean esas tablas en la base central. Los comandos del paquete que usan esas tablas se corren por tenant, como `php artisan tenants:run passport:purge`, que está programado una vez por día y borra los tokens revocados y los que vencieron hace más de 7 días; un token de acceso se conserva mientras su refresh token siga vigente. Las vigencias de los tokens están en `config/passport.php`.
- **Login y tokens**: un cliente, sea el portal o la página de la documentación, envía el navegador a `/tenants/{tenant}/oauth/authorize` con un `code_challenge` (`S256`). Si la persona no tiene sesión, pasa por `/tenants/{tenant}/login` y vuelve al cliente con un código, que este cambia en `/tenants/{tenant}/oauth/token` por un token de acceso y uno de refresh. Cada refresh se usa una vez y entrega un par nuevo. No hay otra forma de obtener un token.
- **Sesión del login**: es aparte de los tokens. Mientras dura, pedir otro código no pide la contraseña; con `prompt=login` en `/oauth/authorize` se pide siempre. `POST /tenants/{tenant}/logout`, el botón de la página de login, la termina y no revoca los tokens.
- **Cerrar sesión en el portal**: `POST /api/tenants/{tenant}/auth/logout` revoca el token de acceso de la petición y su refresh token; los de otros dispositivos siguen valiendo. Un 401 no revoca nada: si el token de acceso venció, su refresh token sigue sirviendo, así que el portal primero lo usa para obtener un par nuevo y después cierra sesión con el token de acceso nuevo. No termina la sesión del login: para que la próxima entrada pida la contraseña, el portal usa `prompt=login`.
- **Usuario del token**: `GET /api/tenants/{tenant}/auth/me` devuelve el usuario, su persona del padrón y sus roles vigentes, para que el portal sepa qué mostrar. Lo que puede leer en un condominio lo decide `SiteAccess`, no esta respuesta.
- **Intentos de login**: 5 por minuto para una cuenta desde una dirección, y 30 por minuto desde una dirección.
- **Caché**: es compartida. Una clave con datos de un tenant debe incluir su id.
- **Pruebas**: una prueba que crea tenants usa `Tests\Concerns\InteractsWithTenants` en lugar de `RefreshDatabase`, porque PostgreSQL no crea una base de datos dentro de una transacción. Si llama a la API de un tenant, usa también `Tests\Concerns\UsesPassportKeys` y entra con `Tests\Support\TenantUser::actingAs($tenant)`, que crea un usuario sin ningún rol en ese tenant, o con `TenantUser::actingAsManager($tenant)`, que crea un gerente.

## Acceso a un condominio

Qué puede hacer un usuario en un condominio sale del padrón. Lo resuelve `App\Registry\Access\SiteAccess` con los roles y las unidades vigentes ese día, el primero y el último incluidos. El día es el de la zona horaria del condominio (`REG_condominiums.timezone`), o el de la aplicación si el site no tiene fila en esa tabla. Los niveles se suman.

| Quién | De dónde sale | Qué lee |
| --- | --- | --- |
| Gerente de la administradora | `REG_tenant_roles` | Todas las unidades de todos los condominios |
| Administración, contador, tesorero, comité, encargado | `REG_site_roles` | Todas las unidades de ese condominio |
| Personal (`staff`) | `REG_site_roles` | Entra al condominio, sin ver unidades |
| Propietario, inquilino, ocupante | `REG_unit_holders`, por su persona en `REG_people` | Solo sus unidades |

Los sites y sus departments responden según esos mismos roles:

| Quién | Sites | Departments |
| --- | --- | --- |
| Gerente de la administradora | Lee, crea, edita y borra todos | Lee, crea, edita y borra en todos los sites |
| Administración de todo el condominio | Lee los suyos | Lee, crea, edita y borra en los suyos |
| Los demás roles del condominio, incluida la administración de una sola área | Lee los suyos | Lee en los suyos |
| Propietario, inquilino, ocupante | Lee los suyos | Nada |

Quien no tiene relación con un site no lo ve en el listado, y sus rutas le responden 403.

- **Listar sites**: `SiteAccess::limitSites($user, Site::query())` deja solo los sites a los que el usuario entra.
- **Listar unidades**: todo listado pasa por `SiteAccess::for($user, $site)->limit(Unit::query())`. Una policy protege un registro; no filtra una lista.
- **Proteger un registro**: `$user->can('view', $site)` y `$user->can('view', $unit)`. En una ruta, el atributo `#[Authorize('view', 'site')]` del método del controlador responde 403 antes de validar la petición.
- **Permisos del padrón**: las rutas de `app/Registry/` los piden sobre el registro de la ruta, con `can:view,site` para leer (quien entra al condominio, según la policy del site), `can:view,unit` para abrir una unidad y `can:registry.manage,site` para escribir (el gerente y quien tiene el rol `administrator` en todo el condominio, no solo en un área interna), que define `RegistryServiceProvider`. Una prueba falla si una ruta del padrón no declara un permiso.
- **Lo que comparten todos los condominios**: un registro del tenant, como un proveedor, no tiene site. `App\Registry\Access\TenantAccess::for($user)` dice si el usuario es gerente (`isTenantManager`) o si tiene un rol en algún condominio (`holds()`, `seesWholeSite()`); `holdsInWholeSite()` no cuenta los roles de una sola área.
- **Permisos de Liquidación**: `BillingServiceProvider` los define y cada ruta de `billing` pide el suyo con el middleware `can`; una prueba falla si una no lo hace. Los proveedores y los rubros de gasto los lee quien ve todas las unidades de algún condominio; los crean el gerente, y la administración y el contador de todo un condominio, no los de una sola área; los edita, desactiva y borra solo el gerente. Lo de un condominio, como sus fondos, sus períodos y sus sectores, se pide sobre el site de la ruta: lo lee quien ve todas sus unidades (`billing.site.view`) y lo escriben el gerente, y la administración y el contador de todo ese condominio (`billing.site.manage`). De los períodos de un condominio se borra solo el último, mientras está abierto y no tiene gastos: así los meses quedan siempre consecutivos.
- **El usuario debe venir de la base**: uno recién creado en memoria no tiene `tenant_id` hasta releerlo con `refresh()`, y sin él no hay acceso.

## Features

Laravel Pennant resuelve cada feature para un tenant, un site o un department. Lo implementa `app/FeatureFlags/`, y los valores se guardan en la base central.

- **Definir una feature**: en el `boot` del service provider de su módulo. `inherited` toma el valor del nivel superior; en el tenant, que no tiene, es `false`. Una feature que no lo usa no hereda.

  ```php
  Feature::define('reservations', fn (FeatureScope $scope): mixed => $scope->inherited('reservations'));
  ```

- **Definirla en una clase**: en `app/<Módulo>/Features/`, con un método `resolve(FeatureScope $scope)` y el atributo `#[Name('reservations')]` de Pennant; sin él, su nombre es el de la clase. No hace falta registrarla.
- **Consultarla**: `Feature::active('reservations')` usa el nivel más específico que nombra la ruta de la petición: el department, el site o el tenant. El controlador debe recibir `Site $site` y `Department $department` como modelos. Sin ruta, como en un job, usa el tenant actual. Fuera de un tenant no hay nivel: una feature definida con `FeatureScope $scope` es `false`.
- **Consultar otro nivel**: `Feature::for(new FeatureScope('acme', site: 12, department: 7))`. Se guarda como `tenant:acme|site:12|department:7`. No uses un modelo como scope: dos tenants pueden tener un site con el mismo id.
- **Listarlas en la API**: `GET /api/tenants/{tenant}/features` devuelve las del tenant; con `?site=12`, las de ese site, y con `?site=12&department=7`, las de ese department. Cada una trae `name`, `active` y `value`. No incluye las que reciben otro tipo de scope, como un usuario.
- **Activarla o desactivarla**: `php artisan features:activate reservations acme` la fija para el tenant; con `--site=12`, para ese site, y con `--site=12 --department=7`, para ese department. `features:deactivate` recibe lo mismo. Los dos reinician los niveles inferiores, incluso los que tenían un valor propio: cada uno vuelve a tomar su valor la próxima vez que se consulta. Fallan sin cambiar nada si la feature no está definida o el nivel no existe.
- **Fijarla desde el código**: `app(FeatureWriter::class)->set('reservations', new FeatureScope('acme', site: 12), true)`. No uses `Feature::activate` ni `Feature::deactivate` para un nivel: cada nivel guarda el valor la primera vez que se consulta, y con ellos los inferiores conservan el que ya tenían.
- **Al borrar un nivel**: borrar un tenant, un site o un department olvida sus valores y los de sus niveles inferiores. Depende de los eventos del modelo: un borrado sin ellos, como `Site::query()->delete()` o `deleteQuietly()`, los deja guardados.
- **Si un nivel inferior queda con el valor anterior**: una petición o un job que ya estaba corriendo cuando se fijó la feature, con el comando o desde el código, puede guardar en un nivel inferior el valor heredado anterior. Se corrige al fijarla otra vez, cuando ese proceso haya terminado.

## Módulos

Cada módulo vive en su propia carpeta bajo `app/<Módulo>/` (por ejemplo `app/Billing/`) y tiene su propio service provider, que registra sus rutas, migraciones y demás recursos y se agrega en `bootstrap/providers.php`. Un módulo no se reparte entre las carpetas globales de `app/`. `app/Swagger/` es el primero y sirve de ejemplo.

- **Pruebas**: van en `app/<Módulo>/Tests/`; las que usan la aplicación, en `Tests/Feature/`.
- **Esquema**: un módulo con tablas de tenant guarda en `Tests/Fixtures/schema.php` cómo las define el diseño adoptado, y una prueba las compara en PostgreSQL con las que crean sus migraciones, mediante `Tests\Support\TenantSchema`. `app/Registry/` sirve de ejemplo. Las excepciones son `app/OrgUnits/` y `app/Auth/`, que no tienen ese archivo ni esa prueba.
- **Respuestas de la API**: toda respuesta con cuerpo usa el mismo sobre. Los controladores extienden `App\Http\Controllers\ApiController` y responden con sus métodos `success`, `created`, `paginated`, `noContent` y `error`.

  ```json
  { "success": true, "message": "OK", "data": { "status": "ok" }, "errors": null }
  ```

  - En un error, `success` es `false`, `data` es `null` y `message` dice qué pasó. `errors` lleva los detalles, si los hay; en una validación (422), los mensajes de cada campo.
  - Una lista paginada agrega `meta` con `current_page`, `last_page`, `per_page` y `total`.
  - Una respuesta 204 no lleva cuerpo.
  - Las excepciones en rutas `api/*` salen en el mismo sobre sin que el módulo haga nada: lanza la excepción (`abort(409, '...')`, una validación, un modelo que no existe) y no la captures para darle formato.
  - En el contrato OpenAPI, usa los esquemas `ApiResponse`, `PaginatedResponse` y `ErrorResponse` de `App\Swagger\Swagger\Schemas`.
- **Contrato OpenAPI**: va en clases `app/<Módulo>/Swagger/*Endpoints.php`, separado de los controladores. Una prueba falla si una ruta `api/*` no está documentada. Una ruta de un tenant lleva además `security: [['oauth2' => []]]` y las respuestas compartidas `Unauthenticated` (401) y `UserOfAnotherTenant` (403), o `Forbidden` (403) si además exige un rol, que con el esquema `oauth2` están en `App\Swagger\Swagger\Security`.

## Prefijos de tabla

Cada tabla de un módulo lleva el prefijo de ese módulo. Las excepciones son las tablas del framework y de los paquetes, que conservan su nombre: `tenants`, de `stancl/tenancy`, en la base central; `users`, `password_reset_tokens` y las de `laravel/passport` (`oauth_*`), de `app/Auth/`, en la base de cada tenant.

- El prefijo son **tres letras mayúsculas** más `_`, seguido del nombre de la tabla en plural y en inglés: `REG_units`, `BIL_periods`.
- **Todo índice y toda llave foránea lleva un nombre explícito**; no se deja que Laravel lo genere.
- **Todo SQL crudo pone los nombres entre comillas** (`"REG_units"`): PostgreSQL convierte a minúsculas los identificadores sin comillas.
- Un módulo nuevo registra su prefijo en esta tabla antes de crear su primera migración.

| Prefijo | Módulo | Carpeta | Contenido |
| --- | --- | --- | --- |
| `ORG_` | Organización | `app/OrgUnits/` | Sites y departments |
| `REG_` | Padrón | `app/Registry/` | Ficha del condominio (extiende el site), edificios, unidades, áreas comunes, personas, roles e importaciones |
| `BIL_` | Liquidación | `app/Billing/` | Gastos, cuotas, fondos y cierre |
| `COL_` | Cobranza | `app/Collections/` | Cobranza y conciliación |
| `DOC_` | Documentos | `app/Documents/` | Documentos |
| `NTC_` | Avisos | `app/Notices/` | Avisos |
| `TKT_` | Reclamos | `app/Tickets/` | Reclamos e incidentes |
| `MNT_` | Mantenimiento | `app/Maintenance/` | Mantenimiento, garantías y contratos |
| `PRJ_` | Obras | `app/Projects/` | Obras |
| `PUR_` | Compras | `app/Purchasing/` | Cotizaciones y aprobaciones |
| `ACS_` | Accesos | `app/Access/` | Accesos y paquetería |
| `RSV_` | Reservas | `app/Reservations/` | Reservas |
| `ASM_` | Asambleas | `app/Assemblies/` | Asambleas y votaciones |
| `RGL_` | Reglamento | `app/Regulations/` | Reglamento, remodelaciones y convivencia |
| `MTR_` | Medidores | `app/Metering/` | Medidores y consumos |
| `AST_` | Asistente | `app/Assistant/` | Asistente |
