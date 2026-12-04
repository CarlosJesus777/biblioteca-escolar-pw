# AGENTS.md — Contrato Maestro del Proyecto (Antigravity + Cursor)

## 1. Identidad y Arquitectura del Proyecto
- **Sistema:** Sistema Web de Gestión y Control de Biblioteca Escolar (`biblioteca_escolar`).
- **Stack oficial obligatorio (Proyecto Final U1–U4):**
  - **Unidad 1 (Frontend):** **Vue.js 3** (`<script setup>`) + Vue Router + **Bootstrap 5** + Bootstrap Icons.
  - **Unidad 2 (Comunicación asíncrona):** **Fetch API** (`frontend/src/services/api.js`) + **JSON** sin recargar la página, usando **DataTables**, **SweetAlert2** y **Chart.js**.
  - **Unidad 3 (Patrón MVC):** Separación estricta **Modelo** (`backend/app/Models/*`), **Controlador** (`backend/app/Controllers/Api/*`) y **Vista** (`frontend/src/views/*` + `backend/app/Views/*`).
  - **Unidad 4 (Framework Backend):** **CodeIgniter 4** (PHP 8+, MySQLi/Query Builder) + **Dompdf** (PDF) + **SimpleXLSXGen** (Excel `.xlsx`).
  - **Base de datos:** **MySQL / MariaDB** (`database/biblioteca_escolar.sql` en XAMPP, `database/biblioteca_escolar_railway.sql` en Railway).
  - **Despliegue:** **GitHub** (`CarlosJesus777`) + **Railway** (un solo servicio PHP sirviendo el build de Vue desde `backend/public/app/` y la API bajo `/api/*`, conectado a MySQL de Railway).

> **NOTA CRITICA DE ENTORNO WINDOWS (POWERSHELL):**
> En este equipo `npm.ps1` está bloqueado por política de ejecución. Usar **SIEMPRE** `npm.cmd` y `npx.cmd` (nunca `npm` ni `npx`).

---

## 2. Contrato JSON y Códigos HTTP
Toda respuesta de `/api/*` debe usar los helpers de `BaseApiController` (`ok`, `created`, `error`, `validationError`, `notFound`, `conflict`) y devolver exactamente:
```json
{
  "exito": true,
  "mensaje": "Mensaje claro en español para el usuario",
  "datos": null,
  "errores": null
}
```
- `200`: Consulta, actualización, cancelación o logout exitosos.
- `201`: Creación de registro exitosa.
- `400`: Petición mal formada.
- `401`: Sesión no iniciada, expirada o empleado inactivo (`AuthFilter`).
- `403`: Rol sin permisos para la acción (`RoleFilter`).
- `404`: Recurso no encontrado.
- `409`: Conflicto con reglas de negocio o integridad referencial (`RN-15`, ejemplar no disponible, devolución duplicada, reserva sobre título disponible).
- `422`: Errores de validación de campos (`errores: { campo: "Mensaje" }`).

---

## 3. Esquema Exacto de Base de Datos (18 Tablas, 21 FKs)
No modificar los nombres de tablas ni columnas definidos en `database/biblioteca_escolar.sql`.

1. `roles` (`id`, `nombre`, `descripcion`)
   - IDs fijos: `1 = Administrador`, `2 = Bibliotecario`, `3 = Auxiliar`
2. `empleados` (`id`, `nombre`, `apellido_paterno`, `apellido_materno`, `correo`, `usuario`, `contrasena`, `activo`, `id_rol`)
   - Contraseñas con `password_hash(..., PASSWORD_BCRYPT)` y verificación con `password_verify()`.
3. `tipos_usuario` (`id`, `nombre`, `dias_prestamo`, `limite_ejemplares`)
   - Inicial: `1=Estudiante (7d, 3)`, `2=Docente (14d, 5)`, `3=Administrativo (10d, 3)`, `4=Externo (5d, 1)`
4. `usuarios` (`id`, `numero_control`, `nombre`, `apellido_paterno`, `apellido_materno`, `correo`, `telefono`, `fecha_registro`, `activo`, `id_tipo_usuario`)
5. `editoriales` (`id`, `nombre`, `pais`)
6. `categorias` (`id`, `nombre`, `descripcion`)
7. `autores` (`id`, `nombre`, `apellido`, `nacionalidad`)
8. `libros` (`id`, `titulo`, `isbn`, `anio_publicacion`, `edicion`, `id_editorial`, `id_categoria`)
9. `libros_autores` (`id`, `id_libro`, `id_autor`)
10. `estados_ejemplar` (`id`, `nombre`, `descripcion`)
    - IDs fijos: `1 = Disponible`, `2 = Prestado`, `3 = Dañado`, `4 = Perdido`, `5 = Mantenimiento`
11. `ejemplares` (`id`, `codigo_inventario`, `id_libro`, `id_estado`, `ubicacion`, `fecha_adquisicion`, `observaciones`)
12. `estados_prestamo` (`id`, `nombre`)
    - IDs fijos: `1 = Activo`, `2 = Devuelto`, `3 = Vencido`, `4 = Cancelado`
13. `prestamos` (`id`, `fecha_prestamo`, `fecha_limite`, `id_usuario`, `id_empleado`, `id_estado`, `observaciones`)
14. `detalle_prestamo` (`id`, `id_prestamo`, `id_ejemplar`)
15. `devoluciones` (`id`, `id_prestamo`, `id_ejemplar`, `fecha_devolucion`, `id_empleado`, `condicion_entrega`, `observaciones`)
    - `condicion_entrega`: `ENUM('Bueno','Dañado','Perdido')`
    - Índice único `uk_devolucion_prestamo_ejemplar (id_prestamo, id_ejemplar)`
16. `tipos_multa` (`id`, `nombre`, `descripcion`, `monto_base`)
    - IDs fijos: `1 = Retraso ($15.00/día)`, `2 = Daño ($100.00)`, `3 = Pérdida ($500.00)`
17. `multas` (`id`, `id_usuario`, `id_prestamo`, `id_tipo_multa`, `fecha`, `monto`, `estado`, `observaciones`)
    - `estado`: `ENUM('Pendiente','Pagada','Cancelada')`
18. `reservaciones` (`id`, `id_usuario`, `id_libro`, `fecha_reservacion`, `fecha_vencimiento`, `estado`, `observaciones`)
    - `estado`: `ENUM('Pendiente','Disponible','Atendida','Cancelada','Vencida')`

---

## 4. Reglas de Negocio (RN-01..RN-15) y Decisiones Aprobadas
- **RN-01:** Solo empleados con sesión activa y `activo = 1` operan el sistema.
- **RN-02 (Matriz de permisos):**
  - **Administrador:** Acceso total, incluyendo módulo `Personal y Configuración` (`empleados`, `tipos_usuario`, `tipos_multa`).
  - **Bibliotecario:** Todo excepto `empleados` y `configuración`.
  - **Auxiliar:** Puede consultar todo, registrar lectores básicos, registrar préstamos, registrar devoluciones y gestionar reservaciones. **NO puede** crear/editar/eliminar catálogo/ejemplares, inactivar/editar lectores, cancelar préstamos, registrar/cambiar multas ni exportar reportes.
- **RN-03:** Solo lectores con `usuarios.activo = 1` pueden recibir préstamos o reservaciones.
- **RN-04:** Ejemplares actualmente pendientes de devolución del lector + solicitados <= `tipos_usuario.limite_ejemplares`.
- **RN-05 + Decisión aprobada:** `fecha_limite` respeta `tipos_usuario.dias_prestamo`. **Bloquear** nuevos préstamos si el lector tiene préstamos **Vencidos**; si solo tiene **multas pendientes**, mostrar advertencia visual en el frontend pero **permitir** el préstamo.
- **RN-06:** Solo ejemplares con `id_estado = 1` (Disponible) pueden prestarse. La disponibilidad de un título se calcula contando ejemplares disponibles.
- **RN-07:** El préstamo (encabezado + detalle + cambio de ejemplares a `Prestado`) se ejecuta en **transacción MySQL** (`$db->transBegin()` / `transCommit()` / `transRollback()`).
- **RN-08 / RN-09 / RN-10:** La devolución es **individual por ejemplar**, en **transacción MySQL**. Verifica que el ejemplar pertenezca a `detalle_prestamo`, evita duplicados, cambia el ejemplar según `condicion_entrega` (`Bueno -> 1`, `Dañado -> 3`, `Perdido -> 4`), cierra el préstamo (`id_estado = 2`) solo cuando no queden ejemplares pendientes, y si queda `Disponible (1)` y hay una reservación `Pendiente` de ese título, pasa la más antigua a `Disponible`.
- **RN-11 / RN-12:** Solo se registran reservaciones para títulos con **0 ejemplares disponibles**. Transiciones válidas: `Pendiente -> Disponible | Cancelada | Vencida`, `Disponible -> Atendida | Cancelada | Vencida`.
- **RN-13 / RN-14 + Decisión aprobada:** Al registrar devoluciones con retraso, daño o pérdida se calcula y sugiere automáticamente la multa (`retraso = días * monto_base`, daño/pérdida = `monto_base`, editable) y puede generarse dentro de la transacción o desde el módulo de Multas. Al cambiar estado en `multas`, nunca alterar `monto`.
- **RN-15:** Prohibido borrar libros, autores, editoriales, categorías o ejemplares con relaciones/historial; devolver `409 Conflict` con motivo claro y ofrecer inactivación cuando aplique.

---

## 5. Mapa Completo de Endpoints (`/api/*`)
Todos están declarados en `backend/app/Config/Routes.php`:
- **Auth:** `POST /api/auth/login`, `POST /api/auth/logout`, `GET /api/auth/me`
- **Dashboard:** `GET /api/dashboard/resumen`
- **Catálogos fijos:** `GET /api/catalogos/fijos`
- **Libros:** `GET /api/libros`, `GET /api/libros/{id}`, `POST /api/libros`, `PUT /api/libros/{id}`, `DELETE /api/libros/{id}`
- **Catálogos auxiliares:** `GET|POST|PUT|DELETE /api/catalogos/{autores|editoriales|categorias}[/{id}]`
- **Ejemplares:** `GET /api/ejemplares`, `GET /api/ejemplares/disponibles`, `GET /api/ejemplares/{id}`, `POST /api/ejemplares`, `PUT /api/ejemplares/{id}`, `DELETE /api/ejemplares/{id}`
- **Usuarios:** `GET /api/usuarios`, `GET /api/usuarios/{id}`, `GET /api/usuarios/{id}/resumen-prestamos`, `POST /api/usuarios`, `PUT /api/usuarios/{id}`, `PATCH /api/usuarios/{id}/estado`
- **Préstamos:** `GET /api/prestamos`, `GET /api/prestamos/{id}`, `POST /api/prestamos`, `PUT /api/prestamos/{id}`, `POST /api/prestamos/{id}/cancelar`
- **Devoluciones:** `GET /api/devoluciones`, `GET /api/devoluciones/pendientes/{idPrestamo}`, `POST /api/devoluciones`
- **Reservaciones:** `GET /api/reservaciones`, `POST /api/reservaciones`, `POST /api/reservaciones/{id}/estado`
- **Multas:** `GET /api/multas`, `POST /api/multas`, `PATCH /api/multas/{id}/estado`
- **Reportes e Historial:** `GET /api/reportes/generar`, `GET /api/reportes/exportar/pdf`, `GET /api/reportes/exportar/excel`, `GET /api/historial`
- **Personal y Config (Solo Admin):** `GET|POST|PUT /api/empleados[/{id}]`, `PATCH /api/empleados/{id}/estado`, `GET|PUT /api/configuracion/tipos-usuario[/{id}]`, `GET|PUT /api/configuracion/tipos-multa[/{id}]`

---

## 6. Convenciones Obligatorias del Frontend (`frontend/`)
- **AJAX:** Usar exclusivamente `apiGet`, `apiPost`, `apiPut`, `apiPatch`, `apiDelete`, `buildExportUrl` de `@/services/api.js` (basado en `fetch()` nativo).
- **Formato visual:** Toda cantidad monetaria con `formatMXN()` (`$1,250.00`) y toda fecha con `formatFecha()` (`dd/mm/aaaa`) de `@/utils/formatters.js`.
- **Alertas:** Usar `toastExito`, `alertaError`, `alertaAdvertencia`, `confirmarAccion`, `confirmarIncidencia` de `@/utils/alerts.js` (SweetAlert2).
- **Tablas y gráficas:** Reutilizar `DataTableWrapper.vue`, `ModalBase.vue`, `StatCard.vue`, `StatusBadge.vue` y `ChartCard.vue`.

---

## 7. Orden Recomendado para Implementar en Cursor
1. **Fase 1:** Auth (`AuthFilter` completo + `AuthController` + `LoginView.vue` verificados).
2. **Fase 2:** Catálogo y Ejemplares (`CatalogoController`, `LibroController`, `EjemplarController` + `CatalogoView.vue`, `EjemplaresView.vue`).
3. **Fase 3:** Lectores y Personal (`UsuarioController`, `EmpleadoController`, `ConfiguracionController` + `UsuariosView.vue`, `PersonalConfigView.vue`).
4. **Fase 4:** Circulación transaccional (`PrestamoController`, `DevolucionController` + `PrestamosView.vue`, `DevolucionesView.vue`).
5. **Fase 5:** Seguimiento y Analítica (`ReservacionController`, `MultaController`, `DashboardController`, `ReporteController`, `HistorialController` + sus vistas y exportaciones PDF/Excel).
6. **Fase 6:** Pruebas integrales locales (`npm.cmd run build`) y despliegue en GitHub + Railway.
