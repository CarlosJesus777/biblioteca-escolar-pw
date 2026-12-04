<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * ConfiguracionController - Módulo 10: Parámetros de políticas (Solo Administrador - RN-04, RN-05, RN-14)
 */
class ConfiguracionController extends BaseApiController
{
    /**
     * GET /api/configuracion/tipos-usuario
     */
    public function tiposUsuarioIndex(): ResponseInterface
    {
        $filas = db_connect()->table('tipos_usuario')->orderBy('id', 'ASC')->get()->getResultArray();

        return $this->ok(array_map(static function (array $fila): array {
            return [
                'id'                 => (int) $fila['id'],
                'nombre'             => (string) $fila['nombre'],
                'dias_prestamo'      => (int) $fila['dias_prestamo'],
                'limite_ejemplares'  => (int) $fila['limite_ejemplares'],
            ];
        }, $filas), 'Tipos de usuario obtenidos');
    }

    /**
     * PUT /api/configuracion/tipos-usuario/(:num)
     */
    public function tiposUsuarioUpdate($id = null): ResponseInterface
    {
        $tipoId = (int) $id;
        $db     = db_connect();
        $actual = $db->table('tipos_usuario')->where('id', $tipoId)->get()->getRowArray();
        if (! is_array($actual)) {
            return $this->notFound('El tipo de usuario no existe.');
        }

        $input  = $this->getInput();
        $errores = [];
        $dias   = $this->enteroPositivo($input['dias_prestamo'] ?? null, 'dias_prestamo', 'El plazo de préstamo', $errores);
        $limite = $this->enteroPositivo($input['limite_ejemplares'] ?? null, 'limite_ejemplares', 'El límite de ejemplares', $errores);
        if ($errores !== []) {
            return $this->validationError($errores, 'Revisa la política de préstamo.');
        }

        $db->table('tipos_usuario')->where('id', $tipoId)->update([
            'dias_prestamo'     => $dias,
            'limite_ejemplares' => $limite,
        ]);

        $actual = $db->table('tipos_usuario')->where('id', $tipoId)->get()->getRowArray();

        return $this->ok([
            'id'                => (int) $actual['id'],
            'nombre'            => (string) $actual['nombre'],
            'dias_prestamo'     => (int) $actual['dias_prestamo'],
            'limite_ejemplares' => (int) $actual['limite_ejemplares'],
        ], 'Tipo de usuario actualizado correctamente');
    }

    /**
     * GET /api/configuracion/tipos-multa
     */
    public function tiposMultaIndex(): ResponseInterface
    {
        $filas = db_connect()->table('tipos_multa')->orderBy('id', 'ASC')->get()->getResultArray();

        return $this->ok(array_map(static function (array $fila): array {
            return [
                'id'          => (int) $fila['id'],
                'nombre'      => (string) $fila['nombre'],
                'descripcion' => $fila['descripcion'],
                'monto_base'  => round((float) $fila['monto_base'], 2),
            ];
        }, $filas), 'Tipos de multa obtenidos');
    }

    /**
     * PUT /api/configuracion/tipos-multa/(:num)
     */
    public function tiposMultaUpdate($id = null): ResponseInterface
    {
        $tipoId = (int) $id;
        $db     = db_connect();
        $actual = $db->table('tipos_multa')->where('id', $tipoId)->get()->getRowArray();
        if (! is_array($actual)) {
            return $this->notFound('El tipo de multa no existe.');
        }

        $valor = $this->getInput()['monto_base'] ?? null;
        if (! is_numeric($valor) || (float) $valor < 0) {
            return $this->validationError(
                ['monto_base' => 'El monto base debe ser un número igual o mayor que cero.'],
                'Revisa el monto de la multa.'
            );
        }

        $monto = round((float) $valor, 2);
        $db->table('tipos_multa')->where('id', $tipoId)->update(['monto_base' => $monto]);

        $actual = $db->table('tipos_multa')->where('id', $tipoId)->get()->getRowArray();

        return $this->ok([
            'id'          => (int) $actual['id'],
            'nombre'      => (string) $actual['nombre'],
            'descripcion' => $actual['descripcion'],
            'monto_base'  => round((float) $actual['monto_base'], 2),
        ], 'Tipo de multa actualizado correctamente');
    }

    /**
     * @param array<string, string> $errores
     */
    private function enteroPositivo(mixed $valor, string $campo, string $etiqueta, array &$errores): ?int
    {
        if (is_string($valor)) {
            $valor = trim($valor);
        }

        $esEntero = is_numeric($valor) && (float) $valor == (int) $valor;
        if (! $esEntero || (int) $valor <= 0) {
            $errores[$campo] = $etiqueta . ' debe ser un número entero mayor que cero.';

            return null;
        }

        return (int) $valor;
    }
}
