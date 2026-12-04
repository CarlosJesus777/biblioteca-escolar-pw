# Guía Paso a Paso: Subir a GitHub y Publicar en Railway

> **Nota:** El archivo `.gitignore` ya excluye `node_modules/`, `backend/vendor/`, `backend/.env` y archivos temporales para que el repositorio sea limpio y ligero.

---

## Parte 1 — Subir el proyecto a GitHub (`CarlosJesus777`)

Como este equipo no tiene `git` en el `PATH` de PowerShell, la opción más rápida es **GitHub Desktop** (o instalar **Git for Windows**).

### Opción recomendada: GitHub Desktop
1. Descarga e instala **GitHub Desktop** e inicia sesión con tu cuenta **`CarlosJesus777`**.
2. En GitHub.com crea un repositorio nuevo (por ejemplo `biblioteca-escolar-pw`), **sin** marcar `README` ni `.gitignore` (el proyecto ya los tiene).
3. En GitHub Desktop: **File → Add local repository...** y selecciona la carpeta:
   `c:\xampp\htdocs\PROG_WEB_7M2\PROYECTO FINAL PW`
4. Si te indica que no es un repositorio Git, haz clic en **"create a repository"** ahí mismo (conservando el nombre de la carpeta), escribe un mensaje de commit como `"Proyecto final Biblioteca Escolar U1-U4"` y haz clic en **Commit to main**.
5. Haz clic en **Publish repository** (o añade el remote `https://github.com/CarlosJesus777/biblioteca-escolar-pw.git`) y pulsa **Push origin**.

### Opción por consola (si instalas Git for Windows)
Abre una terminal nueva en `PROYECTO FINAL PW` y ejecuta:
```powershell
git init
git branch -M main
git add .
git commit -m "Proyecto final Biblioteca Escolar U1-U4"
git remote add origin https://github.com/CarlosJesus777/biblioteca-escolar-pw.git
git push -u origin main
```

---

## Parte 2 — Publicar en Railway (5 servicios integrados)

### 1. Crear el proyecto y la base de datos MySQL
1. Entra a **railway.app** con tu cuenta de GitHub (`CarlosJesus777`).
2. Haz clic en **New Project → Deploy from GitHub repo** y selecciona tu repositorio (`biblioteca-escolar-pw`).
   - Railway detectará automáticamente el archivo `Dockerfile` y `railway.json` (compila Vue 3, instala CodeIgniter 4 y arranca PHP con `backend/public/router.php`).
3. En el mismo proyecto de Railway, haz clic en **`+ New` → Database → Add MySQL**.

### 2. Importar la base de datos en Railway
1. Abre el servicio **MySQL** en Railway → pestaña **Data** o **Connect** (copia la cadena o usa **Query** / **MySQL Workbench** / **DBeaver** con los datos públicos `MYSQL_PUBLIC_URL` o host/puerto/usuario/contraseña que te muestra Railway).
2. Importa el archivo **`database/biblioteca_escolar_railway.sql`** sobre la base `railway`.
   - Este archivo NO contiene `CREATE DATABASE`, por lo que se importa directo sin errores.

### 3. Conectar variables de entorno al servicio Web
En el servicio de tu aplicación (CodeIgniter + Vue), entra a **Variables** y agrega:
- `CI_ENVIRONMENT` = `production`
- `MYSQLHOST` = `${{MySQL.MYSQLHOST}}`
- `MYSQLDATABASE` = `${{MySQL.MYSQLDATABASE}}`
- `MYSQLUSER` = `${{MySQL.MYSQLUSER}}`
- `MYSQLPASSWORD` = `${{MySQL.MYSQLPASSWORD}}`
- `MYSQLPORT` = `${{MySQL.MYSQLPORT}}`
- `encryption.key` = *(genera una clave ejecutando localmente `php backend/spark key:generate --show` y pega el valor `hex2bin:...`)*

*(Si añadiste la base desde la misma vista, verifica si Railway ya enlazó `MYSQLHOST`, etc.; si no, enlázalas con `${{MySQL.*}}`).*

### 4. Generar dominio público y probar
1. Entra al servicio Web → **Settings → Networking → Generate Domain**.
2. Railway te dará tu URL pública HTTPS (ej. `https://biblioteca-escolar-pw-production.up.railway.app`).
3. Verifica en el navegador:
   - `https://<tu-dominio>/api/health` → debe responder `{"exito":true,"mensaje":"API Biblioteca Escolar operativa",...}`.
   - `https://<tu-dominio>/login` → inicia sesión con `lmartinez` / `admin123` y verifica Dashboard, Préstamos, Devoluciones y exportación PDF/Excel.
