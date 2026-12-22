<?php

declare(strict_types=1);

class CompraValidator
{
    private const MAX_INT = 2147483647;
    private const MAX_CENTAVOS = 9999999999;
    private const ESTADOS = [
        'PENDIENTE', 'CONFIRMADA', 'PARCIAL', 'RECIBIDA', 'CANCELADA'
    ];

    private static function exigir64Bits(): void
    {
        if (PHP_INT_SIZE < 8) {
            throw new RuntimeException('Se requiere PHP de 64 bits');
        }
    }

    private static function campos(array $datos, array $obligatorios, array $opcionales = []): void
    {
        foreach (array_keys($datos) as $campo) {
            if (!in_array($campo, $obligatorios, true) &&
                !in_array($campo, $opcionales, true)) {
                throw new InvalidArgumentException('Campo no permitido');
            }
        }
        foreach ($obligatorios as $campo) {
            if (!array_key_exists($campo, $datos)) {
                throw new InvalidArgumentException('Falta un campo obligatorio');
            }
        }
    }

    public static function validarId(mixed $valor): int
    {
        if ((!is_int($valor) && !is_string($valor)) ||
            !preg_match('/^[1-9][0-9]{0,9}$/D', (string) $valor)) {
            throw new InvalidArgumentException('Se requiere un entero positivo');
        }
        $entero = filter_var($valor, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => self::MAX_INT]
        ]);
        if ($entero === false) {
            throw new InvalidArgumentException('Entero fuera del rango permitido');
        }
        return $entero;
    }

    public static function validarCantidad(mixed $valor): int
    {
        return self::validarId($valor);
    }

    public static function validarFecha(mixed $valor): string
    {
        if (!is_string($valor) ||
            !preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $valor)) {
            throw new InvalidArgumentException('Fecha invalida; use AAAA-MM-DD');
        }
        [$anio, $mes, $dia] = array_map('intval', explode('-', $valor));
        if (!checkdate($mes, $dia, $anio)) {
            throw new InvalidArgumentException('La fecha no existe');
        }
        return $valor;
    }

    private static function precioEnCentavos(mixed $valor): int
    {
        self::exigir64Bits();
        if (!is_string($valor) ||
            !preg_match('/^[0-9]{1,8}(?:\.[0-9]{1,2})?$/D', $valor)) {
            throw new InvalidArgumentException('Precio decimal invalido');
        }
        $partes = explode('.', $valor, 2);
        $centavos = (int) $partes[0] * 100 +
            (int) str_pad($partes[1] ?? '', 2, '0', STR_PAD_RIGHT);
        if ($centavos <= 0 || $centavos > self::MAX_CENTAVOS) {
            throw new InvalidArgumentException('Precio fuera del rango permitido');
        }
        return $centavos;
    }

    private static function decimal(int $centavos): string
    {
        return intdiv($centavos, 100) . '.' .
            str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function validarPrecio(mixed $valor): string
    {
        return self::decimal(self::precioEnCentavos($valor));
    }

    public static function calcularSubtotal(mixed $cantidad, mixed $precio): string
    {
        $unidades = self::validarCantidad($cantidad);
        $centavos = self::precioEnCentavos($precio);
        if ($unidades > intdiv(self::MAX_CENTAVOS, $centavos)) {
            throw new InvalidArgumentException('Subtotal fuera del rango DECIMAL(10,2)');
        }
        return self::decimal($unidades * $centavos);
    }

    private static function importes(array $datos): array
    {
        $cantidad = self::validarCantidad($datos['cantidad_solicitada']);
        $precio = self::validarPrecio($datos['precio_unitario']);
        return [
            'cantidad_solicitada' => $cantidad,
            'precio_unitario' => $precio,
            'subtotal' => self::calcularSubtotal($cantidad, $precio)
        ];
    }

    public static function validarCreacion(array $datos): array
    {
        self::campos($datos, ['id_proveedor', 'fecha', 'detalles']);
        $proveedor = self::validarId($datos['id_proveedor']);
        $fecha = self::validarFecha($datos['fecha']);
        if (!is_array($datos['detalles']) || !array_is_list($datos['detalles'])) {
            throw new InvalidArgumentException('Detalles debe ser una lista');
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
            self::campos($detalle, ['id_producto', 'cantidad_solicitada', 'precio_unitario']);
            $id = self::validarId($detalle['id_producto']);
            if (isset($vistos[$id])) {
                throw new InvalidArgumentException('Producto repetido en la orden');
            }
            $vistos[$id] = true;
            $detalles[] = ['id_producto' => $id] + self::importes($detalle);
        }
        return ['id_proveedor' => $proveedor, 'fecha' => $fecha, 'detalles' => $detalles];
    }

    public static function validarCabecera(array $datos): array
    {
        self::campos($datos, ['id_compra', 'id_proveedor', 'fecha']);
        return [
            'id_compra' => self::validarId($datos['id_compra']),
            'id_proveedor' => self::validarId($datos['id_proveedor']),
            'fecha' => self::validarFecha($datos['fecha'])
        ];
    }

    public static function validarAccion(array $datos): array
    {
        self::campos($datos, ['id_compra', 'accion']);
        if (!in_array($datos['accion'], ['confirmar', 'cancelar'], true)) {
            throw new InvalidArgumentException('Accion no permitida');
        }
        return ['id_compra' => self::validarId($datos['id_compra']), 'accion' => $datos['accion']];
    }

    public static function validarAltaDetalle(array $datos): array
    {
        self::campos($datos, ['id_compra', 'id_producto', 'cantidad_solicitada', 'precio_unitario']);
        return [
            'id_compra' => self::validarId($datos['id_compra']),
            'id_producto' => self::validarId($datos['id_producto'])
        ] + self::importes($datos);
    }

    public static function validarEdicionDetalle(array $datos): array
    {
        self::campos($datos, ['id_compra', 'id_detalle_compra', 'cantidad_solicitada', 'precio_unitario']);
        return [
            'id_compra' => self::validarId($datos['id_compra']),
            'id_detalle_compra' => self::validarId($datos['id_detalle_compra'])
        ] + self::importes($datos);
    }

    public static function validarBajaDetalle(array $datos): array
    {
        self::campos($datos, ['id_compra', 'id_detalle_compra']);
        return [
            'id_compra' => self::validarId($datos['id_compra']),
            'id_detalle_compra' => self::validarId($datos['id_detalle_compra'])
        ];
    }

    public static function validarConsulta(array $datos): array
    {
        self::exigir64Bits();
        if (array_key_exists('id', $datos)) {
            self::campos($datos, ['id']);
            return ['id_compra' => self::validarId($datos['id'])];
        }
        self::campos($datos, [], ['estado', 'id_proveedor', 'pagina', 'por_pagina']);
        $estado = null;
        if (array_key_exists('estado', $datos)) {
            if (!in_array($datos['estado'], self::ESTADOS, true)) {
                throw new InvalidArgumentException('Estado de compra invalido');
            }
            $estado = $datos['estado'];
        }
        $proveedor = array_key_exists('id_proveedor', $datos)
            ? self::validarId($datos['id_proveedor']) : null;
        $pagina = array_key_exists('pagina', $datos) ? self::validarId($datos['pagina']) : 1;
        $limite = array_key_exists('por_pagina', $datos) ? self::validarId($datos['por_pagina']) : 25;
        if ($limite > 100) {
            throw new InvalidArgumentException('Maximo 100 ordenes por pagina');
        }
        return [
            'estado' => $estado,
            'id_proveedor' => $proveedor,
            'pagina' => $pagina,
            'limite' => $limite,
            'desplazamiento' => ($pagina - 1) * $limite
        ];
    }
}
