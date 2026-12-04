<?php

namespace App\Controllers;

/**
 * Controlador principal MVC para servir la SPA de Vue 3 compilada en producción (Railway)
 * o una vista informativa si aún no se ejecuta `npm.cmd run build`.
 */
class Home extends BaseController
{
    public function index(): string
    {
        $spaIndex = FCPATH . 'app' . DIRECTORY_SEPARATOR . 'index.html';

        if (is_file($spaIndex)) {
            $html = file_get_contents($spaIndex);
            if ($html !== false) {
                return $html;
            }
        }

        return view('app_shell');
    }
}
