<?php

declare(strict_types=1);

require_once __DIR__ . '/CompraController.php';

/** Adaptador de transporte, sin SQL ni reglas de negocio. */
final class RecepcionController
{
    public const METODOS = ['GET', 'POST'];

    public function __construct(private RecepcionService $servicio) {}

    public static function consulta(string $query): array
    {
        if ($query === '') {
            return [];
        }
        if (strlen($query) > 8192) {
            throw new CompraHttpException('Consulta demasiado larga', 400);
        }
        $datos = [];
        foreach (explode('&', $query) as $par) {
            if (!str_contains($par, '=') || preg_match('/%(?![0-9a-fA-F]{2})/', $par)) {
                throw new CompraHttpException('Parametros de consulta invalidos', 400);
            }
            [$clave, $valor] = explode('=', $par, 2);
            $clave = urldecode($clave);
            if (!in_array($clave, ['id', 'id_compra', 'pagina', 'por_pagina'], true)
                || array_key_exists($clave, $datos)) {
                throw new CompraHttpException('Parametro desconocido o repetido', 400);
            }
            $datos[$clave] = urldecode($valor);
        }
        return $datos;
    }

    public function ejecutar(string $metodo, array $datos, int $idEmpleado): array
    {
        if ($metodo === 'GET') {
            $resultado = array_key_exists('id', $datos)
                ? $this->servicio->consultar($datos, $idEmpleado)
                : $this->servicio->listar($datos, $idEmpleado);
            return ['codigo' => 200, 'datos' => $resultado];
        }
        if ($metodo === 'POST') {
            $resultado = $this->servicio->registrar($datos, $idEmpleado);
            if (!is_bool($resultado['reutilizada'] ?? null)) {
                throw new UnexpectedValueException('Resultado de recepcion inconsistente');
            }
            return ['codigo' => $resultado['reutilizada'] ? 200 : 201, 'datos' => $resultado];
        }
        throw new CompraHttpException('Metodo no permitido', 405);
    }
}
