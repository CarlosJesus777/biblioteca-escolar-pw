# Estado del Proyecto — Biblioteca Escolar

> Tablero compartido entre **Antigravity** (arquitectura, BD, esqueleto y despliegue) y **Cursor** (lógica de negocio y pantallas).

## Leyenda
- `[x]` Completado y verificado
- `[ ]` Pendiente de implementar en Cursor

---

## Fase 0 — Base de Datos y Esqueleto (Antigravity)
- [x] Corrección y validación SQL de 18 tablas y 21 FKs (`database/biblioteca_escolar.sql` y `database/biblioteca_escolar_railway.sql`)
- [x] Instalación de CodeIgniter 4 + Dompdf + SimpleXLSXGen (`backend/`)
- [x] Configuración de `.env`, `Database.php` (XAMPP + variables Railway), `Filters.php` y `Routes.php`
- [x] Filtros base (`AuthFilter`, `RoleFilter`, `CorsFilter`) y `BaseApiController`
- [x] 18 Modelos MVC mapeados a `biblioteca_escolar`
- [x] 14 Controladores API y vistas MVC (`Home`, `app_shell`, `reportes/plantilla_base`)
- [x] Instalación de Vue 3 + Vite + Bootstrap 5 + DataTables + SweetAlert2 + Chart.js (`frontend/`)
- [x] Servicio Fetch (`api.js`), utilidades (`formatters.js`, `alerts.js`), store (`auth.js`), router y componentes reutilizables
- [x] 11 vistas Vue 3 en esqueleto compilable
- [x] Configuración Railway (`nixpacks.toml`, `railway.json`) y guías para Cursor (`AGENTS.md`, `.cursorrules`)

---

## Fase 1 — Acceso y Seguridad (Cursor)
- [x] `AuthFilter`: confirmar `empleados.activo = 1` en BD (`RN-01`)
- [x] `AuthController` (`login`, `logout`, `me`) — RF-01, RF-02
- [x] `LoginView.vue` y cierre de sesión funcional

## Fase 2 — Catálogo y Ejemplares (Cursor)
- [x] `CatalogoController::catalogosFijos` + CRUD de `autores`, `editoriales` y `categorias` (RF-09, RF-10, RN-15)
- [x] `LibroController` (`index` con conteo de disponibles, `show`, `create`, `update`, `delete` con protección RN-15) — RF-06, RF-07, RF-08
- [x] `EjemplarController` (`index`, `disponibles`, `show`, `create`, `update` bloqueando liberación indebida, `delete`) — RF-11, RF-12, RF-13
- [x] `CatalogoView.vue` (4 pestañas con DataTables, modales y SweetAlert2)
- [x] `EjemplaresView.vue`

## Fase 3 — Usuarios (Lectores), Personal y Configuración (Cursor)
- [x] `UsuarioController` (`index`, `show`, `resumenPrestamos`, `create`, `update`, `toggleEstado`) — RF-03, RF-04, RF-05
- [x] `EmpleadoController` (solo Administrador)
- [x] `ConfiguracionController` (`tipos_usuario` y `tipos_multa`, solo Administrador)
- [x] `UsuariosView.vue` y `PersonalConfigView.vue`

## Fase 4 — Préstamos y Devoluciones Transaccionales (Cursor)
- [x] `PrestamoController` (`index` con sincronización de vencidos, `show`, `create` transaccional con RN-03..07, `update`, `cancelar`) — RF-14, RF-15, RF-16
- [x] `DevolucionController` (`index`, `pendientesPorPrestamo`, `create` transaccional con RN-08..10, multa sugerida y actualización de reserva) — RF-17, RF-18
- [x] `PrestamosView.vue` y `DevolucionesView.vue`

## Fase 5 — Reservaciones, Multas, Dashboard, Reportes e Historial (Cursor)
- [x] `ReservacionController` (`index`, `create` validando RN-11, `updateEstado` validando RN-12) — RF-19, RF-20
- [x] `MultaController` (`index`, `create`, `updateEstado` sin alterar monto histórico) — RF-21, RF-22
- [x] `DashboardController` (KPIs, alertas, contadores de menú y series Chart.js) — RF-23
- [x] `ReporteController` (`generar`, `exportarPdf` con Dompdf, `exportarExcel` con SimpleXLSXGen) — RF-24
- [x] `HistorialController` (`index` unificado) — RF-25
- [x] `ReservacionesView.vue`, `MultasView.vue`, `DashboardView.vue`, `ReportesHistorialView.vue`

## Fase 6 — Despliegue y Entrega Final (Usuario + Antigravity)
- [x] Ampliación de datos de prueba (20 libros, 60 ejemplares, 20 lectores, 14 préstamos) y validación en XAMPP
- [x] Configuración de producción para Railway (`Dockerfile`, `.dockerignore`, `backend/public/router.php`, `App.php`, `Database.php`, `README.md`, `docs/GUIA_GITHUB_Y_RAILWAY.md`)
- [x] Compilación de producción (`npm.cmd --prefix frontend run build`)
- [ ] Subida a GitHub (`CarlosJesus777`)
- [ ] Publicación en Railway (PHP + MySQL `biblioteca_escolar_railway.sql`)
- [ ] Capturas de evidencia y documentación técnica final (`docs/`)
