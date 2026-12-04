<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * CorsFilter
 * Permite peticiones desde el servidor de desarrollo de Vite (http://localhost:5173)
 * con envío de cookies de sesión cuando ENVIRONMENT === 'development'.
 * En producción (Railway), Vue se sirve desde el mismo dominio que CodeIgniter 4.
 */
class CorsFilter implements FilterInterface
{
    private const DEV_ORIGINS = [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (ENVIRONMENT !== 'development') {
            return null;
        }

        $origin = $request->getHeaderLine('Origin');
        if ($request->getMethod() === 'OPTIONS') {
            $response = Services::response()->setStatusCode(204);
            return $this->applyHeaders($response, $origin);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (ENVIRONMENT !== 'development') {
            return $response;
        }

        $origin = $request->getHeaderLine('Origin');
        return $this->applyHeaders($response, $origin);
    }

    private function applyHeaders(ResponseInterface $response, string $origin): ResponseInterface
    {
        if ($origin !== '' && in_array($origin, self::DEV_ORIGINS, true)) {
            $response->setHeader('Access-Control-Allow-Origin', $origin);
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
            $response->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, X-CSRF-TOKEN');
            $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
            $response->setHeader('Vary', 'Origin');
        }

        return $response;
    }
}
