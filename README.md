# Sistema Web de Gestión y Control de Biblioteca Escolar

Proyecto Final de la materia **Programación Web Avanzada** (Unidades 1–4)  
**Autor:** Carlos Jesús Ramírez Guerrero (`23ISC022`) — Ingeniería en Sistemas Computacionales

---

## Stack Tecnológico
- **Unidad 1 (Frontend):** Vue.js 3 (`<script setup>`) + Vue Router + Bootstrap 5 + Bootstrap Icons
- **Unidad 2 (Comunicación asíncrona):** Fetch API + JSON + DataTables + SweetAlert2 + Chart.js
- **Unidad 3 (Arquitectura):** Patrón Modelo–Vista–Controlador (MVC)
- **Unidad 4 (Backend y Reportes):** CodeIgniter 4 (PHP 8+) + Dompdf (PDF) + SimpleXLSXGen (Excel `.xlsx`)
- **Base de datos:** MySQL / MariaDB (`18` tablas, `21` claves foráneas)
- **Despliegue:** GitHub + Railway (Docker multi-stage sirviendo el build de Vue desde `backend/public/app/` y la API bajo `/api/*`)

---

## Estructura del Proyecto
```text
PROYECTO FINAL PW/
├── database/
│   ├── biblioteca_escolar.sql           # Script para XAMPP / phpMyAdmin (crea BD)
│   └── biblioteca_escolar_railway.sql   # Script para Railway (sin CREATE DATABASE)
├── backend/                             # CodeIgniter 4 (MVC + API REST /api/*)
├── frontend/                            # Vue.js 3 + Vite + Bootstrap 5
├── docs/                                # Guías de instalación y despliegue
├── Dockerfile                           # Build multi-stage Node + PHP para Railway
├── railway.json / nixpacks.toml         # Configuración de despliegue en Railway
├── AGENTS.md / .cursorrules             # Contrato técnico del proyecto
└── ESTADO_PROYECTO.md                   # Estado de avance por fases
```

---

## Credenciales de Prueba (Personal)
| Usuario | Contraseña | Rol | Permisos |
| :--- | :--- | :--- | :--- |
| `lmartinez` | `admin123` | Administrador | Acceso total (incluye Personal y Configuración) |
| `jhernandez` | `biblio123` | Bibliotecario | Todo excepto Personal y Configuración |
| `cramirez` | `aux123` | Auxiliar | Consultas, alta básica de lectores, préstamos, devoluciones y reservaciones |

---

## Ejecución Local (XAMPP)
1. Inicia **Apache** y **MySQL** en XAMPP e importa `database/biblioteca_escolar.sql`.
2. Copia `backend/.env.example` a `backend/.env` y verifica tu puerto MySQL (`3306` o `3307`).
3. Compila el frontend (Windows PowerShell):
   ```powershell
   npm.cmd --prefix frontend run build
   ```
4. Inicia el servidor backend dentro de `backend/`:
   ```powershell
   php spark serve
   ```
5. Abre en el navegador: `http://127.0.0.1:8080/login`.

---

## Despliegue en Internet (GitHub + Railway)
Consulta la guía paso a paso en [docs/GUIA_GITHUB_Y_RAILWAY.md](docs/GUIA_GITHUB_Y_RAILWAY.md).
