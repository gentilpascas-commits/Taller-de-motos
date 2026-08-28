# PROMPT MAESTRO — Proyecto ELECTROCHEPE MOTOS (PHP)

> Pega este documento completo como primer mensaje a tu asistente de IA (Claude Code u otro).
> Antes de pegarlo, revisa la sección "0. Supuestos a confirmar" y ajusta lo que no aplique.

---

## 0. Supuestos a confirmar (edítalos antes de usar el prompt)

- **Motor de BD:** MySQL/MariaDB vía Laragon (ajústalo si usas otro).
- **Backend:** PHP nativo estilo MVC (sin framework tipo Laravel), con PDO para la capa de datos.
- **Autenticación:** JWT (las historias lo piden explícitamente) + `password_hash()`/`password_verify()` (bcrypt) para contraseñas.
- **Tiempo real (WebSockets):** se pide en U.H.08 y U.H.19. Si tu hosting/entorno no soporta WebSockets nativos en PHP, el asistente debe usar una librería (ej. Ratchet) o, como fallback, *polling* corto (cada pocos segundos) — dile a la IA cuál prefieres si ya lo sabes.
- **IA para chat técnico (U.H.17):** API de Google Gemini, llamada desde el backend (nunca desde el navegador) para no exponer la API key.
- **Gráficos/reportes (U.H.18):** si el frontend usa JS puro (no React), pide una librería JS equivalente a Recharts (ej. Chart.js) o mantenlo si en algún punto migras a un frontend con React.
- **Repositorio GitHub:** asumo que ya existe o que usarás `gh` (GitHub CLI) para crearlo. Si no tienes `gh` instalado, hay una alternativa manual abajo.

---

## 1. Rol y contexto para la IA

Actúa como un desarrollador PHP senior. Vas a construir **ELECTROCHEPE MOTOS**, un sistema de gestión para un taller de motocicletas, con 3 roles: **Administrador, Mecánico y Cliente**.

El proyecto YA tiene esta estructura de carpetas creada en `C:\laragon\www\CuantiTrabajoPrototipo` (respétala, no la reestructures):

```
CuantiTrabajoPrototipo/
├── config/            # Conexión a BD, variables de entorno, config JWT
├── controllers/        # Controladores PHP (uno por módulo)
├── Documentacion/      # Documentación del proyecto (historias de usuario, etc.)
├── img/                 # Imágenes estáticas
├── models/              # Modelos / acceso a datos
├── public/              # Punto de entrada público (index.php, assets compilados)
├── scratch/              # Notas/pruebas temporales, no producción
├── scrits/               # Scripts JS del frontend (ojo: nombre tal cual, no corregir el typo)
├── sql/                   # Scripts .sql de creación/migración de la BD
├── Styles/                # CSS
└── views/
    ├── dashboard/
    ├── Layouts/           # Header, footer, sidebar, plantillas base
    └── usuarios/
```

No crees carpetas nuevas de primer nivel sin pedírmelo antes. Si un módulo necesita subcarpetas dentro de `controllers/`, `models/` o `views/`, sí puedes crearlas.

---

## 2. Flujo de trabajo con Git y GitHub (OBLIGATORIO, léelo antes de escribir código)

**Regla de oro: 1 commit por funcionalidad terminada y funcional** (login, registro, sesión por inactividad, cada módulo del taller, etc.). Nunca mezclar dos historias de usuario en un mismo commit. Nunca hacer `git push` — yo lo hago manualmente desde la terminal de Laragon.

### 2.1 Configuración inicial (una sola vez, al arrancar)

```bash
cd C:\laragon\www\CuantiTrabajoPrototipo

# Si el repo local no existe todavía:
git init
git branch -M main

# .gitignore mínimo para PHP + Laragon (créalo si no existe)
```

Contenido sugerido de `.gitignore`:
```
/vendor/
/node_modules/
.env
*.log
/scratch/*
!/scratch/.gitkeep
```

Creación del repositorio remoto (elige UNA opción):

**Opción A — con GitHub CLI (`gh`) instalado:**
```bash
gh repo create ELECTROCHEPE_MOTOS --private --source=. --remote=origin
```

**Opción B — sin `gh` (crear el repo manualmente en github.com y luego):**
```bash
git remote add origin https://github.com/TU_USUARIO/ELECTROCHEPE_MOTOS.git
```

Primer commit (estructura base, sin lógica de negocio todavía):
```bash
git add .
git commit -m "chore: estructura inicial del proyecto ELECTROCHEPE MOTOS"
```

> A partir de aquí, YO (el asistente) haré `git add` + `git commit` automáticamente cada vez que termine una historia de usuario funcional. El usuario se encarga solo de `git push`.

### 2.2 Convención de commits a usar en cada entrega

Formato: `tipo(módulo): descripción breve en español`

Tipos: `feat` (funcionalidad nueva), `fix` (corrección), `chore` (config/infra), `db` (cambios de esquema SQL), `docs` (documentación).

Ejemplos:
- `feat(auth): login con JWT y validación de credenciales (U.H.01)`
- `feat(auth): registro de cliente con datos de facturación (U.H.02)`
- `feat(sesion): auto-logout por inactividad con modal de aviso (U.H.03)`
- `feat(ui): selector de tema Oscuro/Twilight/Claro/Sistema (U.H.04)`
- `db: esquema inicial de motos, órdenes, repuestos, citas y facturas`

### 2.3 Checklist que debe cumplir la IA antes de cada commit

1. La funcionalidad corre sin errores en local (Laragon).
2. Se cumplen TODOS los criterios de aceptación de esa historia (ver sección 4).
3. No queda código de otra historia sin terminar mezclado en el mismo commit.
4. Mensaje de commit sigue la convención de 2.2.

---

## 3. Base de datos

Antes de programar cualquier controlador, genera el script `sql/schema.sql` con las tablas necesarias para soportar TODAS las historias de usuario de la sección 4. Como mínimo necesitas modelar:

- `usuarios` (roles: admin, mecanico, cliente; NIT/C.C., teléfono, dirección, ciudad, avatar, tema preferido)
- `motocicletas` (marca, modelo, año, placa única, id_cliente)
- `ordenes_trabajo` (id único, moto, mecánico asignado, diagnóstico, estado: pendiente/en_progreso/completado, checklist, progreso %, fecha_inicio, completedAt, total)
- `repuestos` (nombre, descripción, categoría, precio, stock)
- `orden_repuestos` (detalle repuestos usados por orden, cantidad, subtotal)
- `citas` (moto, cliente, fecha, hora, notas, estado: programada/confirmada/cancelada)
- `facturas` (orden asociada, desglose mano de obra + repuestos + impuestos, estado: pendiente/pagada, fecha_pago)
- `sesiones_chat_ia` (opcional, si quieres guardar historial del chat técnico)

Haz un **commit propio** solo para el esquema: `db: esquema inicial de la base de datos`.

---

## 4. Épicas / Historias de Usuario — constrúyelas EN ESTE ORDEN (una = un commit)

> Fuente: `HistoriasdeUsuario_Proyecto_ELECTROCHEPE_MOTOS.xlsx`. Cada bloque abajo resume la historia y sus criterios de aceptación (escenarios Gherkin). Cúmplelos todos antes de dar la historia por cerrada.

### U.H.01 — Login
**Como** Administrador, Mecánico y Cliente, **quiero** iniciar sesión con correo y contraseña **para** acceder a las funcionalidades del sistema según mi rol.
- Login correcto → valida credenciales, emite token JWT, redirige al panel según rol.
- Credenciales incorrectas → alerta roja genérica (sin indicar qué campo falló).
- Campos vacíos → resalta en naranja los campos obligatorios sin enviar el formulario.

### U.H.02 — Registro de cliente
**Como** Cliente nuevo, **quiero** registrarme con mis datos de contacto y facturación **para** crear mi cuenta y que NIT/C.C. y dirección queden guardados para futuras cotizaciones/facturas.
- Registro completo → encripta contraseña con bcrypt, guarda usuario, inicia sesión automáticamente, redirige a panel cliente.
- Datos de facturación vacíos (NIT/C.C., teléfono, dirección, ciudad) → error indicando que son obligatorios.

### U.H.03 — Cierre de sesión por inactividad
**Como** Cliente registrado, **quiero** que la sesión se cierre sola por inactividad **para** proteger mis datos en equipos compartidos.
- 4 min 30 s sin interacción → modal de advertencia con cuenta regresiva de 30 s.
- Clic en "Extender Sesión" → oculta modal y reinicia el contador a 5 minutos.
- Cuenta regresiva llega a 0 sin interacción → borra token de localStorage, destruye sesión, redirige a login con notificación.

### U.H.04 — Selector de tema visual
**Como** Usuario (cualquier rol), **quiero** cambiar entre 4 temas visuales **para** adaptar la interfaz a mi entorno.
- "Oscuro Noche" → fondo negro profundo + acentos cian/neón.
- "Twilight" → tonos azul marino, tipografía clara.
- "Día Claro" → fondos blancos/grises alto contraste.
- "Predeterminado del sistema" → sincroniza con la preferencia OS del dispositivo.

### U.H.05 — Registro de motocicleta
**Como** Cliente, Mecánico o Administrador, **quiero** registrar una moto con sus specs técnicas **para** incorporarla al catálogo del taller.
- Cliente registra su propia moto (marca, modelo, año, placa obligatorios) → se asocia automáticamente a su id de cliente.
- Staff (admin/mecánico) registra la moto → debe elegir el cliente dueño desde un select.
- Placa duplicada → aborta el guardado y muestra error.

### U.H.06 — Consulta de motos del cliente
**Como** Cliente, **quiero** ver mis motos registradas **para** conocer su ficha técnica y último servicio.
- Con motos registradas → tarjetas responsivas con info técnica de cada moto.
- Sin motos registradas → banner amigable con botón de acceso rápido para registrar la primera.

### U.H.07 — Apertura de orden de trabajo
**Como** Mecánico o Administrador, **quiero** abrir una orden de trabajo para una moto **para** iniciar el seguimiento técnico del servicio.
- Datos completos (moto + diagnóstico) → recupera datos de facturación del dueño, asigna mecánico, estado inicial "Pendiente", genera ID único.
- Diagnóstico vacío → rechaza creación con alerta.

### U.H.08 — Checklist técnico y progreso de la orden
**Como** Mecánico asignado, **quiero** marcar tareas de un checklist y actualizar el estado de la orden **para** documentar el proceso e informar en tiempo real.
- Marcar/desmarcar ítems → recalcula y actualiza la barra de progreso al instante.
- Cambiar estado a "Completado" → guarda `completedAt`, calcula duración, notifica al cliente en tiempo real (WebSockets — ver supuestos).

### U.H.09 — Agregar repuestos a la orden
**Como** Mecánico o Administrador, **quiero** añadir repuestos del inventario a la orden **para** sumar su costo y descontar stock automáticamente.
- Stock suficiente → calcula subtotal, lo suma al total de la orden, descuenta del inventario.
- Stock insuficiente → bloquea la operación con alerta roja "Stock Insuficiente".

### U.H.10 — Agendar cita (cliente)
**Como** Cliente, **quiero** programar una cita de mantenimiento **para** asegurar un turno sin ir presencialmente.
- Fecha/hora futura y en horario comercial → guarda cita con estado "Programada".
- Fecha pasada o domingo → rechaza con alerta de fecha inválida.

### U.H.11 — Gestión de citas (staff)
**Como** Administrador o Mecánico, **quiero** ver el listado de citas y cambiar su estado **para** coordinar el ingreso de motos al taller.
- "Confirmar" → estado pasa a "Confirmada" y notifica al cliente en su panel.
- "Cancelar" → estado pasa a "Cancelada", libera el cupo de esa franja horaria y guarda historial.

### U.H.12 — Consulta de inventario
**Como** Mecánico o Administrador, **quiero** buscar repuestos por nombre/categoría **para** verificar disponibilidad.
- Búsqueda/filtro → resultados en tiempo real (nombre, categoría, precio, stock).
- Stock < 5 unidades → resalta la fila en rojo/naranja con badge "Stock Crítico".

### U.H.13 — Registrar repuestos nuevos
**Como** Administrador, **quiero** dar de alta repuestos **para** mantener el catálogo actualizado.
- Datos completos y numéricos válidos (enteros positivos) → guarda repuesto, disponible para las órdenes.
- Usuario sin rol admin intenta acceder → bloqueo en interfaz + HTTP 403 en el servidor.

### U.H.14 — Editar repuestos
**Como** Administrador, **quiero** editar precio/stock de un repuesto existente **para** ajustarlo tras auditorías o cambios de precio.
- Guardar cambios → actualiza inmediatamente en BD y refresca los paneles de mecánicos (tiempo real).

### U.H.15 — Generar facturas
**Como** Administrador, **quiero** generar facturas desde órdenes completadas **para** formalizar el cobro.
- Orden finalizada seleccionada → extrae datos del cliente, desglosa mano de obra + repuestos + impuestos, crea factura en estado "Pendiente".

### U.H.16 — Historial de facturas y pagos
**Como** Administrador, **quiero** ver el historial de facturas y marcarlas como pagadas **para** llevar la contabilidad del taller.
- "Marcar como Pagada" → estado "Pagada" en verde, guarda fecha de pago, actualiza balance diario.

### U.H.17 — Chat técnico con IA
**Como** Mecánico o Administrador, **quiero** consultar un chat de IA **para** obtener torques, guías de avería o esquemas eléctricos al instante.
- Consulta técnica → el backend llama de forma segura a la API de Google Gemini (nunca desde el cliente) y devuelve respuesta estructurada en español.
- "Nuevo Diagnóstico"/"Limpiar Chat" → borra el historial de la conversación en pantalla.

### U.H.18 — Panel de reportes y KPIs
**Como** Administrador, **quiero** ver un panel con gráficos e indicadores **para** evaluar el rendimiento del taller.
- Al cargar "Reportes" → consulta BD y renderiza gráficos con ingresos mensuales y repuestos de mayor rotación.

### U.H.19 — Editar perfil
**Como** Cliente o Staff, **quiero** editar mis datos personales y avatar **para** mantenerlos actualizados.
- Guardar perfil → actualiza BD y refleja el cambio en tiempo real en pantallas activas (sockets).
- Usuario no-admin intenta cambiar su correo → bloqueado en interfaz + error 403 en servidor.

### U.H.20 — Listado de usuarios (clientes / staff)
**Como** Administrador o Mecánico, **quiero** ver los usuarios en dos pestañas separadas **para** gestionar clientes y staff sin mezclarlos.
- Alternar pestañas "Clientes" / "Staff Técnico" → filtra dinámicamente con búsqueda reactiva.

---

## 5. Instrucciones de ejecución para la IA

1. Antes de tocar código, confirma conmigo cualquier duda de la sección 0 que no haya dejado clara.
2. Genera primero `sql/schema.sql` (ver sección 3) y haz su commit.
3. Recorre las historias de la sección 4 **en el orden dado**, porque hay dependencias (ej. no puedes abrir una orden de trabajo sin que existan motos registradas).
4. Para cada historia:
   - Crea/edita solo los archivos necesarios en `controllers/`, `models/`, `views/`, `Styles/`, `scrits/`, `config/` (no reestructures carpetas).
   - Verifica los criterios de aceptación uno por uno.
   - Haz el commit correspondiente siguiendo la convención de 2.2.
5. Al terminar todas las historias, avísame con un resumen de los commits creados para que yo revise y haga `git push`.
6. Nunca ejecutes `git push` tú mismo.

---

## 6. Documentación

Cada vez que cierres un módulo importante, agrega/actualiza un archivo breve en `Documentacion/` describiendo qué se implementó y cómo probarlo manualmente (esto también entra en el mismo commit del módulo).
