# Guía Rápida de Estructura y Ejecución Local

## 1. Preparar la base de datos en XAMPP
1. Inicia **Apache** y **MySQL** en el Panel de Control de XAMPP.
2. Importa `database/biblioteca_escolar.sql` desde **phpMyAdmin** o consola MySQL.
3. Usuarios de prueba incluidos:
   - Administrador: `lmartinez` / `admin123`
   - Bibliotecario: `jhernandez` / `biblio123`
   - Auxiliar: `cramirez` / `aux123`

## 2. Levantar el entorno de desarrollo
Abre dos terminales en la carpeta raíz `PROYECTO FINAL PW`:

**Terminal 1 — Backend (CodeIgniter 4):**
```powershell
cd backend
php spark serve
```
Queda disponible en `http://localhost:8080`.

**Terminal 2 — Frontend (Vue 3 + Vite):**
```powershell
cd frontend
npm.cmd run dev
```
Queda disponible en `http://localhost:5173` (las peticiones `/api/*` se redirigen automáticamente a `http://localhost:8080`).

## 3. Compilar para producción (Railway)
```powershell
npm.cmd --prefix frontend run build
```
Genera la aplicación compilada dentro de `backend/public/app/`, lista para que CodeIgniter 4 la sirva desde un solo dominio en Railway.
