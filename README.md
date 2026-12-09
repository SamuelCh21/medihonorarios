# MediHonorarios (Laravel 13 + Vue 3)

Sistema web para clínicas y centros médicos privados que trabajan con médicos que cobran según lo que atienden. Además de administrar médicos, llamados y rentas de recursos, el sistema tiene un **core de decisiones** que cruza varias tablas para responder dos preguntas de negocio:

1. **¿A qué médico externo nos conviene contratar de planta?**
2. **¿A qué médico que renta nuestros recursos le damos descuento para que regrese?**

Materia: ISWZ3101 Ingeniería Web (UDLA).

> **Estado del proyecto:** ya están el login, la administración (entrega 1), el core de decisiones (entrega 2) y las pantallas de los tres roles: administración, gerencia (con estadísticas) y médico. La versión completa está desplegada en Render (ver [Enlaces](#enlaces)).

---

## Qué hace el sistema

- **Login por sesión** con contraseñas encriptadas con bcrypt (`Hash::make`).
- **Tres roles, cada uno con sus pantallas:**
  - `admin`: todo (core, estadísticas, registro y configuración).
  - `gerencia`: ve el core y las estadísticas para decidir, pero **no cambia nada** (sin botón de pasar a planta).
  - `medico`: ve **solo sus datos**: sus llamados con su honorario y sus rentas con su descuento; además puede pedir una renta.
- **Core de decisiones (admin y gerencia):**
  - **Contrataciones:** analiza a cada médico externo y recomienda pasarlo a planta cuando conviene. Solo el admin tiene el botón para hacerlo.
  - **Fidelidad:** los médicos que rentan recursos seguido reciben descuento automático en sus siguientes rentas.
- **Estadísticas (admin y gerencia):** cuánto pagamos en honorarios, cuánto ganamos por rentas, gráfico mes a mes y rankings de médicos y especialidades.
- **Registro del día a día:** *Llamados del hospital* (la clínica llama a un médico y le paga honorarios) y *Solicitudes de médicos* (el médico viene por su cuenta a rentar un recurso y nos paga).
- **Configuración:** médicos, especialidades (con su sueldo de planta), reglas de honorarios por tipo, reglas de descuento, recursos, parámetros del análisis y usuarios.
- **Validación en backend de un dato sensible:** la **cédula del médico** se valida en el servidor antes de guardarla.
- **Dropdowns dependientes:** nunca se escribe una clave foránea a mano.

## Tecnologías

| Parte | Tecnología |
| :--- | :--- |
| Backend | Laravel 13 (PHP 8.3 o superior) |
| Frontend | Vue 3 (Composition API, `<script setup>`), Axios, Vite, Chart.js (gráficos), CSS propio sin frameworks |
| Base de datos | MySQL en local, PostgreSQL en el despliegue |
| Despliegue | Docker en Render |

---

## El core: motor de decisiones

### Decisión 1: ¿contratar de planta a un médico externo?

Está en `app/Http/Controllers/ContratacionController.php` (el honorario de cada llamado lo calcula `ReglaHonorario::honorario()` en el modelo, y lo usan también Estadísticas y la pantalla del médico) y cruza **médicos, especialidades, llamados (atenciones), reglas de honorarios y parámetros**.

La idea: un médico de planta cobra un **sueldo** y además un **porcentaje menor** de honorarios (porque ya tiene sueldo). Si a un externo le pagamos más de lo que costaría tenerlo de planta, conviene ofrecerle contrato.

Para cada médico externo, con los llamados de los últimos meses (por defecto 3) pasados a promedio mensual:

```
costo como externo  = suma de honorarios con las reglas de externos
costo como planta   = sueldo de su especialidad + suma de honorarios con las reglas de planta
ahorro              = costo como externo - costo como planta
```

Y se decide en este orden:

| Condición | Decisión |
| :--- | :--- |
| Su especialidad no tiene sueldo de planta configurado | **Falta el sueldo** (no se puede comparar) |
| Lo llamamos menos veces al mes que el mínimo | **Viene poco** |
| El ahorro es menor al margen mínimo | **No conviene** |
| En otro caso | **Contratar** |

**Prioridad:** si su especialidad **no tiene ningún médico de planta**, la prioridad es **alta** (nos falta cubrir esa especialidad); si ya hay alguien, es **normal**.

En la pantalla *Contrataciones* el botón **Pasar a planta** cambia al médico a planta; desde ese momento se le aplican las reglas de planta.

### Decisión 2: descuento por fidelidad

Está en `app/Models/UsoRecurso.php` (método `calcularPrecio()`) y en `app/Http/Controllers/FidelidadController.php`. Cruza **solicitudes (usos de recurso), recursos y reglas de descuento**.

Cuando un médico viene a rentar un recurso (por ejemplo el quirófano), el sistema cuenta cuántas veces rentó en los **30 días anteriores** y le aplica la regla de descuento con más rentas que alcance. El precio base, el descuento y el precio final **se guardan** en la solicitud, así no cambian si después se modifican las tarifas o las reglas. El médico no tiene que pedir nada: el descuento se aplica solo.

Las fechas usan la hora de Ecuador (`'timezone' => 'America/Guayaquil'` en `config/app.php`). Con UTC, después de las 19:00 el servidor ya creía que era el día siguiente y se corrían los 30 días.

### Reglas que usa el core (datos de ejemplo)

Reglas de honorarios: el porcentaje es **lo que se lleva el médico** de cada llamado, según el monto cobrado.

| Monto del llamado | Externo | Planta |
| :---: | :---: | :---: |
| desde $0 | 50 % | 20 % |
| desde $50 | 60 % | 25 % |
| desde $150 | 70 % | 30 % |
| desde $400 | 80 % | 35 % |

Reglas de descuento: 5 o más rentas en 30 días → 5 %; 10 o más → 10 %; 15 o más → 15 %.

Parámetros: margen mínimo de ahorro 10 %, mínimo 8 llamados al mes, se analizan 3 meses.

### Valores de control (con los datos de ejemplo)

Los datos de ejemplo tienen fechas **relativas al día en que se siembran** (los últimos 3 meses), así el análisis siempre tiene datos.

| Médico | Llamados al mes | Le pagamos (externo) | Costaría de planta | Ahorro al mes | Decisión |
| :--- | :---: | :---: | :---: | :---: | :--- |
| Lucía Andrade (Cardiología) | 10 | $7,280.00 | $6,185.00 | $1,095.00 (15 %) | **Contratar, prioridad alta** (no hay cardiólogo de planta) |
| Diego Torres (Ginecología) | 9 | $6,240.00 | $5,230.00 | $1,010.00 (16.2 %) | **Contratar, prioridad normal** (ya hay ginecóloga de planta) |
| Andrés Salazar (Medicina General) | 12 | $150.00 | $1,560.00 | -$1,410.00 | No conviene (consultas baratas) |
| Carlos Mena (Traumatología) | 4 | $2,288.00 | $3,800.00 | -$1,512.00 | Viene poco |

Carlos Mena renta el quirófano cada 2 días: sus primeras 5 rentas no tienen descuento, de la 6.ª a la 10.ª tienen 5 %, de la 11.ª a la 15.ª 10 % y la 16.ª 15 % ($80 → $68).

Como las fechas son relativas, la ventana de 30 días de fidelidad avanza con el tiempo y Carlos va teniendo menos rentas recientes. Para volver a estos valores exactos, se vuelve a sembrar la base con `php artisan migrate:fresh --seed`.

### Cómo se ve en la pantalla

- **Contrataciones:** resumen arriba (recomendados, prioridad alta, ahorro total y criterios), tabla con filtro (Todos / Contratar / No conviene / Viene poco) y, al hacer clic en un médico, sus barras externo vs planta con la explicación de la decisión. Abajo, tres gráficos: costo externo vs planta, ahorro % con la línea del margen mínimo y el mapa de la decisión (llamados al mes vs ahorro %). Las líneas de los gráficos salen de los parámetros, así que se mueven si se cambian.
- **Fidelidad:** cada médico con una barra de progreso que tiene una marca en cada nivel de descuento (las marcas salen de las reglas de descuento).
- La pantalla no calcula nada: solo muestra lo que devuelve el servidor.

---

## Pantallas de gerencia y de médico

### Gerencia: ver para decidir

La gerencia ve **Contrataciones**, **Fidelidad** y **Estadísticas**. Contrataciones le llega en modo solo lectura (prop `soloLectura`): no sale la columna *Pasar a planta*. Aunque alguien mande la petición a mano, el servidor responde 403, porque `POST /api/contrataciones/{medico}/contratar` está solo en el grupo `role:admin`.

### Estadísticas

Está en `app/Http/Controllers/EstadisticaController.php` y en `components/core/Estadisticas.vue`. Se escoge el periodo (3, 6 o 12 meses, contando el actual) y muestra:

- **Resumen:** llamados y lo facturado, lo que pagamos en honorarios, lo que ganamos por rentas y lo que dejamos de cobrar por descuentos.
- **Mes a mes:** barras apiladas de honorarios (externos + planta) y una línea con los ingresos por rentas. Los meses sin datos también salen, en cero.
- **Rankings (top 5):** médicos con más llamados, médicos que más cobran en honorarios, médicos que más rentan y especialidades más llamadas.

El honorario de cada llamado se calcula con las reglas del tipo actual del médico.

### Médico: solo lo suyo

Está en `app/Http/Controllers/MiPanelController.php` y en `components/medico/`. El servidor busca el médico enlazado al usuario que inició sesión (`medicos.user_id`), así que **cada médico solo ve sus datos**. Si el usuario no está enlazado a ningún médico, responde 404 con un mensaje.

- **Mis llamados:** sus llamados de este mes y en total, y cada llamado con lo que cobró el hospital y su honorario.
- **Mis rentas:** su nivel de fidelidad (rentas en 30 días, descuento de la próxima renta y cuánto le falta para el siguiente nivel), el formulario para **pedir una renta** y la lista de sus rentas.

Al pedir una renta el médico solo escoge recurso, fecha y horas. El `medico_id` nunca viene del formulario: lo pone el servidor. El precio y el descuento salen del mismo `calcularPrecio()` que usa el admin. La pantalla muestra un precio aproximado antes de guardar, pero el que vale es el del servidor. A un médico de planta no se le muestra el formulario, porque a él no se le cobra.

---

## Arquitectura MVC

| Capa | Ubicación | Descripción |
| :--- | :--- | :--- |
| Modelo | `app/Models/` | Una clase por tabla con sus relaciones Eloquent. `ReglaHonorario` calcula el honorario de un llamado, `UsoRecurso` calcula su precio con descuento y `Parametro` devuelve la fila de parámetros. |
| Vista | `resources/views/app.blade.php` y `resources/js/` | Blade solo da el contenedor `#app`; Vue pinta toda la interfaz (`App.vue` y `components/`). |
| Controlador | `app/Http/Controllers/` | Reciben la petición, validan y guardan. Uno por tabla, más `AuthController`, los dos del core (`ContratacionController` y `FidelidadController`), `EstadisticaController` y `MiPanelController` (pantallas del médico). |
| Middleware | `app/Http/Middleware/RoleMiddleware.php` | Deja pasar solo a los roles indicados, por ejemplo `role:admin` o `role:admin,gerencia`. Si no, responde 403. |
| Regla de validación | `app/Rules/CedulaEcuatoriana.php` | Valida la cédula con el algoritmo oficial. |

## Estructura

```text
app/
  Http/Controllers/   AuthController, UserController, MedicoController, EspecialidadController,
                      ReglaHonorarioController, ReglaDescuentoController, RecursoController,
                      AtencionController, UsoRecursoController, ParametroController,
                      ContratacionController (core), FidelidadController (core),
                      EstadisticaController, MiPanelController (médico)
  Http/Middleware/    RoleMiddleware
  Models/             User, Medico, Especialidad, ReglaHonorario, ReglaDescuento, Recurso,
                      Atencion, UsoRecurso, Parametro
  Rules/              CedulaEcuatoriana
bootstrap/app.php     alias 'role' y trustProxies (para HTTPS detrás de Render)
database/
  migrations/         tablas de la entrega 1 + migraciones del core (2026_11_27_*)
  seeders/            UsuariosSeeder, ClinicaSeeder, DatabaseSeeder
lang/es/validation.php   mensajes de validación en español
resources/
  css/app.css         estilos; los colores (paleta azul petróleo) están en variables al inicio
  js/App.vue          arma el menú según el rol (admin, gerencia o médico); menú lateral con buscador y submenús
  js/errores.js       saca el mensaje de error de Laravel, general o por campo (erroresPorCampo)
  js/formato.js       dinero, iniciales y búsqueda sin tildes
  js/avisos.js        ventana de confirmación y aviso flotante que usan todas las pantallas
  js/iconos.js        dibujos SVG de los íconos
  js/components/      Login.vue y piezas comunes: Icono, Campo, SelectBuscador, Confirmacion, AvisoFlotante
  js/components/core/ Contrataciones (tabla con detalle), GraficosContratacion (Chart.js), Fidelidad,
                      Estadisticas (resumen, gráfico mes a mes y rankings)
  js/components/medico/ MisLlamados, MisRentas
  js/components/admin/ un componente por tabla
routes/web.php        todas las rutas (con sesión, sin api.php)
Dockerfile, docker-start.sh, .dockerignore
```

---

## Base de datos

| Tabla | Campos principales | Relaciones |
| :--- | :--- | :--- |
| `users` | name, email (único), password, role (`admin`, `gerencia`, `medico`) | |
| `especialidades` | nombre (único), sueldo_planta | tiene muchos médicos |
| `medicos` | nombre, cedula (única), tipo_vinculacion (`externo` o `planta`), user_id (opcional) | pertenece a una especialidad y, opcionalmente, a un usuario |
| `reglas_honorarios` | tipo_vinculacion, umbral, porcentaje (umbral único por tipo) | tabla de parámetros |
| `reglas_descuento` | rentas_minimas (único), porcentaje | tabla de parámetros |
| `parametros` | margen_ahorro, llamados_minimos_mes, meses_analisis (una sola fila) | tabla de parámetros |
| `recursos` | nombre, tarifa_hora, descripcion (opcional) | tiene muchos usos |
| `atenciones` (llamados) | fecha_atencion, servicio, monto_cobrado | pertenece a un médico |
| `usos_recurso` (solicitudes) | fecha_uso, horas, precio_base, descuento, precio_final | pertenece a un médico y a un recurso |

---

## Lo que pide la tarea de administración

### 1. Validación en backend de un dato sensible: la cédula del médico

La cédula se valida en el servidor, en `MedicoController`, antes de guardar en la base de datos. La regla está en `app/Rules/CedulaEcuatoriana.php` y comprueba:

- que tenga exactamente 10 dígitos;
- que los 2 primeros dígitos (provincia) estén entre 01 y 24 y que el tercero sea menor a 6;
- que el último dígito sea igual al dígito verificador (módulo 10);
- que no esté repetida (`unique`).

Así, aunque alguien se salte la pantalla y mande la petición a mano, el servidor rechaza la cédula inválida con un error 422.

### 2. Dropdowns dependientes (nada de claves foráneas a mano)

- **Llamados del hospital:** primero se escoge la **especialidad** y recién ahí se habilita el dropdown de **médicos**, que se llena con los médicos de esa especialidad (`GET /api/medicos?especialidad_id=`). Al cambiar de especialidad se borra el médico escogido.
- **Solicitudes de médicos:** el médico sale de un dropdown que solo trae médicos **externos** (a los de planta no se les cobra), y el recurso sale de otro dropdown.
- **Médicos:** la especialidad y el usuario enlazado salen de dropdowns.

### 3. Otras reglas de negocio validadas en el servidor

- Una solicitud de recurso solo se acepta para médicos externos.
- Cuando el médico pide una renta, la fecha no puede ser anterior a hoy y siempre queda a su nombre (el servidor pone el `medico_id`).
- No se puede eliminar un médico, especialidad o recurso que ya tenga datos asociados (responde 409).
- Cada tipo de regla de honorarios (externo y planta) siempre tiene su regla de umbral 0: no se puede borrar ni cambiar de umbral o de tipo.
- Los porcentajes van de 0 a 100 y los parámetros se validan (por ejemplo, los meses de análisis son un número entero).
- Un admin no puede eliminar su propio usuario.

---

## Rutas

Todas están en `routes/web.php`. El login es por sesión, por eso no se usa `api.php`.

| Método | Ruta | Descripción |
| :--- | :--- | :--- |
| `POST` | `/auth/login` | Inicia sesión (público) |
| `POST` | `/auth/logout` | Cierra sesión (público) |
| `GET` | `/auth/me` | Dice si hay sesión, el nombre y el rol (público) |
| `GET` | `/api/contrataciones` | **Core:** análisis de contratación de los médicos externos (admin y gerencia) |
| `POST` | `/api/contrataciones/{medico}/contratar` | **Core:** pasa al médico a planta (solo admin) |
| `GET` | `/api/fidelidad` | **Core:** rentas de los últimos 30 días y descuento de la próxima renta (admin y gerencia) |
| `GET` | `/api/estadisticas?meses=3` | Resumen, mes a mes y rankings; `meses` puede ser 3, 6 o 12 (admin y gerencia) |
| `GET` | `/api/mi/llamados` | Llamados del médico que inició sesión, con su honorario (solo médico) |
| `GET`, `POST` | `/api/mi/rentas` | Rentas y fidelidad del médico; `POST` pide una renta nueva (solo médico) |
| `GET`, `PUT` | `/api/parametros` | Ver y editar los parámetros del análisis |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/atenciones` | Llamados del hospital |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/usos-recurso` | Solicitudes de médicos (calcula el precio con descuento) |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/medicos` | Médicos (filtros `especialidad_id` y `tipo_vinculacion`) |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/especialidades` | Especialidades (incluye cuántos médicos de planta tiene cada una) |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/reglas-honorarios` | Reglas de honorarios por tipo |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/reglas-descuento` | Reglas de descuento por fidelidad (`GET` también para gerencia) |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/recursos` | Recursos de la clínica |
| `GET`, `POST`, `PUT`, `DELETE` | `/api/usuarios` | Usuarios |

Todas las rutas `/api/*` pasan por `auth` y por el rol que les toca, en tres grupos:

- `role:admin,gerencia`: lectura del core, estadísticas y `GET /api/reglas-descuento`.
- `role:medico`: las rutas `/api/mi/*`.
- `role:admin`: todo lo demás.

Sin sesión responden 401, y con otro rol, 403.

---

## Pruebas automáticas

Están en `tests/Feature/` y se corren con `php artisan test`. Usan una base SQLite en memoria con los mismos datos del seeder, así que no tocan la base MySQL.

- `PermisosTest`: login, y qué rutas puede usar cada rol (200, 401 o 403).
- `CoreTest`: honorarios, valores de control de Contrataciones, pasar a planta, descuentos por fidelidad, cédula inválida y estadísticas.
- `MiPanelTest`: el médico ve solo lo suyo y pide rentas a su nombre, sin fechas pasadas; el de planta no puede pedir.

---

## Instalación local

Requisitos: PHP 8.3 o superior, Composer, Node.js y MySQL (por ejemplo con Laragon).

1. Clonar el repositorio e instalar dependencias:

   ```bash
   composer install
   npm install
   ```

2. Crear el archivo de entorno y la clave:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   En Windows PowerShell el primer comando es `copy .env.example .env`.

3. Crear la base de datos `medihonorarios` en MySQL (con HeidiSQL o con el comando de abajo). El `.env.example` ya apunta a ella con usuario `root` sin contraseña.

   ```bash
   mysql -u root -e "CREATE DATABASE medihonorarios CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   ```

4. Crear las tablas y los datos de prueba (si la base ya tenía datos, usar `php artisan migrate:fresh --seed`, que la deja como nueva):

   ```bash
   php artisan migrate --seed
   ```

5. Levantar los dos servidores, cada uno en su terminal:

   ```bash
   php artisan serve
   ```

   ```bash
   npm run dev
   ```

6. Abrir `http://localhost:8000`.

## Usuarios de prueba

Los crea el seeder. Todos tienen la contraseña `1234`.

| Rol | Correo | Qué ve |
| :--- | :--- | :--- |
| Administrador | `admin@test.com` | Contrataciones (con *Pasar a planta*), Fidelidad, Estadísticas, registro y configuración |
| Gerencia | `gerencia@test.com` | Contrataciones (solo lectura), Fidelidad y Estadísticas |
| Médico | `medico@test.com` | Mis llamados y Mis rentas (está enlazado al Dr. Carlos Mena) |

Los datos de ejemplo incluyen 6 médicos (4 externos y 2 de planta, con cédulas válidas), 5 especialidades con su sueldo de planta, las reglas de honorarios y de descuento de arriba, tres recursos, 135 llamados y 19 solicitudes.

---

## Despliegue con Docker (Render)

El `Dockerfile` tiene dos etapas: Node 22 compila el frontend y PHP 8.4 con Apache sirve la app desde `public/`. El script `docker-start.sh`:

1. ajusta el puerto de Apache con la variable `PORT`;
2. cachea la configuración (`config:cache`);
3. corre las migraciones (`migrate --force`);
4. corre los seeders solo si `RUN_SEED=true`.

Variables de entorno que se configuran en el panel de Render (las claves secretas nunca van en el repositorio):

| Variable | Valor |
| :--- | :--- |
| `APP_NAME` | `MediHonorarios` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | la clave generada con `php artisan key:generate --show` |
| `APP_URL` | la URL de la app en Render |
| `APP_LOCALE` | `es` (sin esto los errores salen en inglés) |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | la URL de conexión de la base PostgreSQL de Render |
| `SESSION_DRIVER` | `database` |
| `LOG_CHANNEL` | `stderr` |
| `RUN_SEED` | `true` solo en el primer despliegue; después `false` para no duplicar datos |

La base PostgreSQL gratis de Render expira a los 30 días de crearla. Cuando vence, se crea una base nueva, se pega su *Internal Database URL* en `DB_URL` y se despliega una vez con `RUN_SEED=true` para cargar los datos de demo (después se vuelve a `false`). La base actual se creó el 8 de diciembre de 2026.

---

## Enlaces

- Aplicación desplegada: https://medihonorarios.onrender.com (plan gratis: si lleva 15 minutos sin visitas se duerme y la primera carga tarda cerca de un minuto)
- Repositorio: https://github.com/SamuelCh21/medihonorarios
- Video de la aplicación: https://youtu.be/SAekCd8A_xs
- Video de la entrega 1 (administración): https://youtu.be/FX7BvKHeClE

## Autor

**Samuel Chalá**
Estudiante de Ingeniería en Software, Universidad de Las Américas (UDLA).
