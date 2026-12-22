<?php

declare(strict_types=1);

require_once __DIR__ . '/CompraValidator.php';

/** Validacion pura: no consulta ni modifica la base de datos. */
final class RecepcionValidator
{
    private const MAX_DETALLES = 1000;

    private static function exigir64Bits(): void
    {
        if (PHP_INT_SIZE < 8) {
            throw new RuntimeException('Se requiere PHP de 64 bits');
        }
    }

    private static function campos(array $datos, array $obligatorios, array $opcionales = []): void
    {
        foreach (array_keys($datos) as $campo) {
            if (!in_array($campo, $obligatorios, true) && !in_array($campo, $opcionales, true)) {
                throw new InvalidArgumentException('Campo no permitido');
            }
        }
        foreach ($obligatorios as $campo) {
            if (!array_key_exists($campo, $datos)) {
                throw new InvalidArgumentException('Falta un campo obligatorio');
            }
        }
    }

    public static function validarCantidadNoNegativa(mixed $valor): int
    {
        if ($valor === 0 || $valor === '0') {
            return 0;
        }
        return CompraValidator::validarId($valor);
    }

    public static function validarClaveIdempotencia(mixed $valor): string
    {
        if (!is_string($valor) || !preg_match(
            '/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/D',
            $valor
        )) {
            throw new InvalidArgumentException('Clave de idempotencia invalida');
        }
        return strtolower($valor);
    }

    public static function validarObservacion(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        if (!is_string($valor) || preg_match('//u', $valor) !== 1) {
            throw new InvalidArgumentException('Observacion invalida');
        }
        $valor = str_replace(["\r\n", "\r"], "\n", $valor);
        // No eliminar silenciosamente NUL u otros controles prohibidos.
        if (preg_match('/[\x00-\x08\x0B-\x0C\x0E-\x1F\x7F]/', $valor) === 1) {
            throw new InvalidArgumentException('Observacion contiene controles invalidos');
        }
        $valor = trim($valor, " \t\n");
        if ($valor === '') {
            return null;
        }
        // UTF-8 valido: cada punto de codigo ocupa como maximo cuatro bytes.
        if (strlen($valor) > 1020 || preg_match_all('/./us', $valor) > 255) {
            throw new InvalidArgumentException('Observacion supera 255 caracteres');
        }
        return $valor;
    }

    // La identidad se recibe por separado desde la sesion; nunca desde el JSON.
    // Devuelve datos normalizados y el hash de la estructura canonica version 1.
    public static function validarCreacion(array $datos, int $idEmpleado): array
    {
        self::exigir64Bits();
        self::campos($datos, ['id_compra', 'fecha', 'clave_idempotencia', 'detalles'], ['observacion']);
        $idCompra = CompraValidator::validarId($datos['id_compra']);
        $idEmpleado = CompraValidator::validarId($idEmpleado);
        $fecha = CompraValidator::validarFecha($datos['fecha']);
        $observacion = self::validarObservacion($datos['observacion'] ?? null);
        $clave = self::validarClaveIdempotencia($datos['clave_idempotencia']);
        if (!is_array($datos['detalles']) || !array_is_list($datos['detalles']) ||
            count($datos['detalles']) < 1 || count($datos['detalles']) > self::MAX_DETALLES) {
            throw new InvalidArgumentException('Se requiere una lista de 1 a 1000 detalles');
        }
        $detalles = [];
        $vistos = [];
        foreach ($datos['detalles'] as $detalle) {
            if ($detalle instanceof stdClass) {
                $detalle = (array) $detalle;
            }
            if (!is_array($detalle) || array_is_list($detalle)) {
                throw new InvalidArgumentException('Detalle invalido');
            }
            self::campos($detalle, ['id_detalle_compra', 'cantidad_recibida',
                'cantidad_aceptada', 'cantidad_rechazada']);
            $id = CompraValidator::validarId($detalle['id_detalle_compra']);
            if (isset($vistos[$id])) {
                throw new InvalidArgumentException('Detalle repetido');
            }
            $vistos[$id] = true;
            $recibida = CompraValidator::validarCantidad($detalle['cantidad_recibida']);
            $aceptada = self::validarCantidadNoNegativa($detalle['cantidad_aceptada']);
            $rechazada = self::validarCantidadNoNegativa($detalle['cantidad_rechazada']);
            if ($recibida !== $aceptada + $rechazada) {
                throw new InvalidArgumentException('Recibidas debe ser igual a aceptadas mas rechazadas');
            }
            $detalles[] = ['id_detalle_compra' => $id, 'cantidad_recibida' => $recibida,
                'cantidad_aceptada' => $aceptada, 'cantidad_rechazada' => $rechazada];
        }
        usort($detalles, static fn(array $a, array $b): int =>
            $a['id_detalle_compra'] <=> $b['id_detalle_compra']);
        $canonico = ['version' => 1, 'id_compra' => $idCompra, 'id_empleado' => $idEmpleado,
            'fecha' => $fecha, 'observacion' => $observacion, 'detalles' => $detalles];
        $json = json_encode($canonico, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        return ['id_compra' => $idCompra, 'fecha' => $fecha, 'observacion' => $observacion,
            'clave_idempotencia' => $clave, 'detalles' => $detalles,
            'hash_solicitud' => hash('sha256', $json)];
    }

    public static function validarConsulta(array $datos): array
    {
        self::exigir64Bits();
        if (array_key_exists('id', $datos)) {
            self::campos($datos, ['id']);
            return ['id_recepcion' => CompraValidator::validarId($datos['id'])];
        }
        self::campos($datos, ['id_compra'], ['pagina', 'por_pagina']);
        $idCompra = CompraValidator::validarId($datos['id_compra']);
        $pagina = array_key_exists('pagina', $datos) ? CompraValidator::validarId($datos['pagina']) : 1;
        $limite = array_key_exists('por_pagina', $datos) ? CompraValidator::validarId($datos['por_pagina']) : 25;
        if ($limite > 100) {
            throw new InvalidArgumentException('Maximo 100 recepciones por pagina');
        }
        return ['id_compra' => $idCompra, 'pagina' => $pagina, 'limite' => $limite,
            'desplazamiento' => ($pagina - 1) * $limite];
    }
}
