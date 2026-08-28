# Documentación del Sistema ELECTROCHEPE MOTOS

Este documento describe la arquitectura implementada, las características principales y la guía de pruebas manuales para cada una de las 20 historias de usuario (U.H.01 a U.H.20) del proyecto **ELECTROCHEPE MOTOS**.

---

## 1. Arquitectura y Tecnologías
- **Patrón:** MVC (Model-View-Controller) en PHP nativo.
- **Base de Datos:** MySQL / MariaDB con PDO (`sql/schema.sql`).
- **Autenticación:** JWT (JSON Web Tokens) con codificación HMAC SHA256 y hashing de contraseñas con `password_hash()` (bcrypt).
- **Control de Inactividad:** Modal flotante a los 4:30 min con cuenta regresiva de 30s y botón "Extender Sesión".
- **Temas Visuales:** 4 temas (*Oscuro Noche*, *Twilight*, *Día Claro*, *Predeterminado del Sistema*).
- **Asistente Técnico IA:** Integración backend con Google Gemini API y fallback especializado en motocicletas.

---

## 2. Guía de Pruebas Manuales por Historia de Usuario

### U.H.01 — Login
1. Navega a `views/login.php`.
2. Intenta ingresar sin llenar correo o contraseña: los campos incompletos se resaltan con un borde naranja (`warning-orange`).
3. Ingresa datos incorrectos: se despliega un mensaje de alerta roja genérica.
4. Ingresa con credenciales válidas (Ej. Admin: `admin@electrochepe.com` / `admin123`): el token JWT se guarda en `localStorage` y se redirige automáticamente al panel según el rol (`admin`, `mecanico`, `cliente`).

### U.H.02 — Registro de cliente
1. Navega a `views/register.php`.
2. Deja sin llenar alguno de los campos de facturación obligatorios (NIT/C.C., teléfono, dirección o ciudad): se genera una alerta indicando que los datos de facturación son obligatorios.
3. Completa todos los datos válidos y envía: el usuario se registra en la base de datos con contraseña cifrada (bcrypt), inicia sesión automáticamente y redirige al panel de cliente.

### U.H.03 — Cierre de sesión por inactividad
1. Inicia sesión en el portal.
2. Deja la pestaña inactiva sin interacciones durante 4 min 30 s: aparecerá un modal modal de advertencia con un contador regresivo de 30 a 0 segundos.
3. Si haces clic en "Extender Sesión", la modal se oculta y el contador se reinicia.
4. Si el contador llega a 0, se elimina el token JWT de `localStorage`, se destruye la sesión en servidor y redirige a login notificando la inactividad.

### U.H.04 — Selector de tema visual
1. En la barra superior (`header.php`), selecciona uno de los 4 temas en el desplegable: *Oscuro Noche*, *Twilight*, *Día Claro* o *Sistema*.
2. La interfaz cambia dinámicamente sus colores de fondo y tarjetas, guardando la preferencia en `localStorage` y en la base de datos.

### U.H.05 y U.H.06 — Registro y Consulta de Motocicletas
1. En el panel del Cliente (`views/cliente/dashboard_cliente.php`), si no hay motos, se observa un banner amigable con el botón para registrar la primera moto.
2. Haz clic en "Registrar Nueva Moto", ingresa Marca, Modelo, Año y Placa.
3. Si intentas registrar una placa duplicada, el sistema aborta y muestra un mensaje de error.
4. Una vez registrada, la moto se lista en tarjetas responsivas con su información técnica.

### U.H.07, U.H.08 y U.H.09 — Órdenes de Trabajo, Checklist y Repuestos
1. Como Staff/Admin, abre una orden enviando `id_moto` y `diagnostico` a `controllers/orden_trabajo_controller.php?action=crear`.
2. En la orden, marca o desmarca los ítems del checklist: la barra de progreso (%) se recalcula al instante.
3. Al marcar como "completado", se registra la fecha `completed_at`.
4. Agrega repuestos a la orden: si el repuesto tiene stock, calcula el subtotal, lo suma a la orden y descuenta del inventario. Si no hay stock suficiente, muestra la alerta roja "Stock Insuficiente".

### U.H.10 y U.H.11 — Citas de Mantenimiento
1. Intenta agendar una cita en domingo o fecha pasada: el sistema rechaza la fecha con alerta.
2. Agenda en un día válido de Lunes a Sábado de 08:00 a 18:00: la cita queda registrada como "Programada".
3. Desde el panel de Staff, cambia el estado a "Confirmada" o "Cancelada".

### U.H.12, U.H.13 y U.H.14 — Inventario y Repuestos
1. Consulta el inventario (`controllers/inventario_controller.php?action=listar`): los repuestos con stock < 5 muestran la marca de `stock_critico`.
2. Intenta dar de alta o editar un repuesto como Cliente: el servidor responde con HTTP 403 (Acceso Denegado).
3. Como Admin, crea o edita repuestos con precios y stock positivos.

### U.H.15 y U.H.16 — Facturas e Historial de Pagos
1. Como Admin, genera la factura de una orden completada: se desglosan repuestos, mano de obra e impuestos (19% IVA), creando la factura en estado "Pendiente".
2. Marca la factura como "Pagada": el estado pasa a verde, se guarda la fecha de pago y se actualiza el balance diario.

### U.H.17 — Chat Técnico IA
1. Accede al chat de IA (`controllers/ai_chat_controller.php`).
2. Envía consultas técnicas como *"¿Cuál es el torque de la culata?"* o *"¿Cuál es el nivel de aceite?"*: la IA responde con especificaciones estructuradas en español.
3. Haz clic en "Limpiar Chat" para reiniciar la conversación.

### U.H.18 — Reportes y KPIs
1. Como Admin, consulta `controllers/reportes_controller.php`: retorna ingresos mensuales, top 5 de repuestos de mayor rotación y métricas acumuladas.

### U.H.19 — Editar Perfil
1. Actualiza tus datos de contacto y avatar.
2. Si un usuario no-admin intenta cambiar su correo electrónico, el backend responde con HTTP 403.

### U.H.20 — Listado de Usuarios
1. Como Staff/Admin, consulta `controllers/usuarios_controller.php?tab=clientes` o `tab=staff` para obtener el listado separado con búsqueda reactiva.
