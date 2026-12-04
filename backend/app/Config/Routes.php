<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// -----------------------------------------------------------------------------
// API REST JSON (/api/*) — Sistema de Gestión de Biblioteca Escolar
// Todas las respuestas siguen el contrato: {exito, mensaje, datos, errores}
// -----------------------------------------------------------------------------
$routes->group('api', ['namespace' => 'App\Controllers\Api'], static function (RouteCollection $routes) {
    // -------------------------------------------------------------------------
    // Rutas públicas
    // -------------------------------------------------------------------------
    $routes->get('health', static function () {
        return service('response')->setJSON([
            'exito'   => true,
            'mensaje' => 'API Biblioteca Escolar operativa',
            'datos'   => ['entorno' => ENVIRONMENT, 'fecha' => date('c')],
            'errores' => null,
        ]);
    });
    $routes->post('auth/login', 'AuthController::login'); // RF-01

    // -------------------------------------------------------------------------
    // Rutas autenticadas (RN-01: Administrador, Bibliotecario y Auxiliar)
    // -------------------------------------------------------------------------
    $routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes) {
        // Sesión actual y cierre (RF-01, RF-02)
        $routes->post('auth/logout', 'AuthController::logout');
        $routes->get('auth/me', 'AuthController::me');

        // Dashboard (RF-23)
        $routes->get('dashboard/resumen', 'DashboardController::resumen');

        // Catálogos fijos para selectores del frontend
        $routes->get('catalogos/fijos', 'CatalogoController::catalogosFijos');

        // Consulta de catálogo bibliográfico (RF-07, RF-09, RF-10)
        $routes->get('libros', 'LibroController::index');
        $routes->get('libros/(:num)', 'LibroController::show/$1');
        $routes->get('catalogos/autores', 'CatalogoController::autoresIndex');
        $routes->get('catalogos/editoriales', 'CatalogoController::editorialesIndex');
        $routes->get('catalogos/categorias', 'CatalogoController::categoriasIndex');

        // Consulta de ejemplares (RF-12)
        $routes->get('ejemplares', 'EjemplarController::index');
        $routes->get('ejemplares/disponibles', 'EjemplarController::disponibles');
        $routes->get('ejemplares/(:num)', 'EjemplarController::show/$1');

        // Usuarios / lectores (RF-03 alta básica permitida, RF-04 consulta)
        $routes->get('usuarios', 'UsuarioController::index');
        $routes->get('usuarios/(:num)', 'UsuarioController::show/$1');
        $routes->get('usuarios/(:num)/resumen-prestamos', 'UsuarioController::resumenPrestamos/$1');
        $routes->post('usuarios', 'UsuarioController::create');

        // Préstamos (RF-14, RF-15 — Auxiliar puede consultar y registrar)
        $routes->get('prestamos', 'PrestamoController::index');
        $routes->get('prestamos/(:num)', 'PrestamoController::show/$1');
        $routes->post('prestamos', 'PrestamoController::create');

        // Devoluciones (RF-17, RF-18)
        $routes->get('devoluciones', 'DevolucionController::index');
        $routes->get('devoluciones/pendientes/(:num)', 'DevolucionController::pendientesPorPrestamo/$1');
        $routes->post('devoluciones', 'DevolucionController::create');

        // Reservaciones (RF-19, RF-20)
        $routes->get('reservaciones', 'ReservacionController::index');
        $routes->post('reservaciones', 'ReservacionController::create');
        $routes->post('reservaciones/(:num)/estado', 'ReservacionController::updateEstado/$1');

        // Consulta de multas, reportes en pantalla e historial (RF-22, RF-24, RF-25)
        $routes->get('multas', 'MultaController::index');
        $routes->get('reportes/generar', 'ReporteController::generar');
        $routes->get('historial', 'HistorialController::index');

        // ---------------------------------------------------------------------
        // Solo Administrador y Bibliotecario (RN-02)
        // ---------------------------------------------------------------------
        $routes->group('', ['filter' => 'role:Administrador,Bibliotecario'], static function (RouteCollection $routes) {
            // Libros (RF-06, RF-08)
            $routes->post('libros', 'LibroController::create');
            $routes->post('libros/(:num)', 'LibroController::update/$1');
            $routes->put('libros/(:num)', 'LibroController::update/$1');
            $routes->delete('libros/(:num)', 'LibroController::delete/$1');

            // Autores (RF-09)
            $routes->post('catalogos/autores', 'CatalogoController::autoresCreate');
            $routes->put('catalogos/autores/(:num)', 'CatalogoController::autoresUpdate/$1');
            $routes->delete('catalogos/autores/(:num)', 'CatalogoController::autoresDelete/$1');

            // Editoriales (RF-09)
            $routes->post('catalogos/editoriales', 'CatalogoController::editorialesCreate');
            $routes->put('catalogos/editoriales/(:num)', 'CatalogoController::editorialesUpdate/$1');
            $routes->delete('catalogos/editoriales/(:num)', 'CatalogoController::editorialesDelete/$1');

            // Categorías (RF-10)
            $routes->post('catalogos/categorias', 'CatalogoController::categoriasCreate');
            $routes->put('catalogos/categorias/(:num)', 'CatalogoController::categoriasUpdate/$1');
            $routes->delete('catalogos/categorias/(:num)', 'CatalogoController::categoriasDelete/$1');

            // Ejemplares (RF-11, RF-13)
            $routes->post('ejemplares', 'EjemplarController::create');
            $routes->put('ejemplares/(:num)', 'EjemplarController::update/$1');
            $routes->delete('ejemplares/(:num)', 'EjemplarController::delete/$1');

            // Usuarios / lectores edición e inactivación (RF-05)
            $routes->put('usuarios/(:num)', 'UsuarioController::update/$1');
            $routes->patch('usuarios/(:num)/estado', 'UsuarioController::toggleEstado/$1');

            // Préstamos edición y cancelación (RF-16)
            $routes->put('prestamos/(:num)', 'PrestamoController::update/$1');
            $routes->post('prestamos/(:num)/cancelar', 'PrestamoController::cancelar/$1');

            // Multas registro y cambio de estado (RF-21, RF-22)
            $routes->post('multas', 'MultaController::create');
            $routes->patch('multas/(:num)/estado', 'MultaController::updateEstado/$1');

            // Exportación de reportes PDF y Excel (U4)
            $routes->get('reportes/exportar/pdf', 'ReporteController::exportarPdf');
            $routes->get('reportes/exportar/excel', 'ReporteController::exportarExcel');
        });

        // ---------------------------------------------------------------------
        // Solo Administrador (RN-02)
        // ---------------------------------------------------------------------
        $routes->group('', ['filter' => 'role:Administrador'], static function (RouteCollection $routes) {
            // Empleados (personal)
            $routes->get('empleados', 'EmpleadoController::index');
            $routes->post('empleados', 'EmpleadoController::create');
            $routes->put('empleados/(:num)', 'EmpleadoController::update/$1');
            $routes->patch('empleados/(:num)/estado', 'EmpleadoController::toggleEstado/$1');

            // Configuración de políticas (tipos_usuario y tipos_multa)
            $routes->get('configuracion/tipos-usuario', 'ConfiguracionController::tiposUsuarioIndex');
            $routes->put('configuracion/tipos-usuario/(:num)', 'ConfiguracionController::tiposUsuarioUpdate/$1');
            $routes->get('configuracion/tipos-multa', 'ConfiguracionController::tiposMultaIndex');
            $routes->put('configuracion/tipos-multa/(:num)', 'ConfiguracionController::tiposMultaUpdate/$1');
        });
    });
});

// -----------------------------------------------------------------------------
// Vistas MVC / SPA Vue 3 (producción en Railway)
// -----------------------------------------------------------------------------
$routes->get('/', 'Home::index');
$routes->get('(?!api(?:/|$)).*', 'Home::index');
