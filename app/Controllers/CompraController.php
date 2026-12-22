<?php

declare(strict_types=1);

// Excepciones de transporte con mensajes controlados.
final class CompraHttpException extends RuntimeException
{
}

// El endpoint autentica, obtiene el empleado y construye CompraService.
// Este adaptador no abre conexiones, no emite respuestas ni ejecuta SQL.
final class CompraController
{
    public const METODOS_ORDENES = ['GET', 'POST', 'PUT', 'PATCH'];
    public const METODOS_DETALLES = ['POST', 'PUT', 'DELETE'];
    public const MAX_BYTES_JSON = 1048576;

    public function __construct(private CompraService $servicio)
    {
    }

    public static function exigirTipoJson(string $tipo): void
    {
        $tipo = strtolower(trim(explode(';', $tipo, 2)[0]));
        if ($tipo !== 'application/json') {
            throw new CompraHttpException('Se requiere application/json', 415);
        }
    }

    public static function decodificarJson(string $contenido): array
    {
        if (strlen($contenido) > self::MAX_BYTES_JSON) {
            throw new CompraHttpException('Cuerpo de solicitud demasiado grande', 413);
        }
        try {
            $objeto = json_decode($contenido, false, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new CompraHttpException('JSON invalido', 400, $error);
        }
        if (!$objeto instanceof stdClass) {
            throw new CompraHttpException('Se requiere un objeto JSON', 400);
        }
        self::rechazarClavesDuplicadas($contenido);
        // Convertir SOLO el objeto raiz. Los detalles conservan su tipo JSON.
        return (array) $objeto;
    }

    private static function rechazarClavesDuplicadas(string $json): void
    {
        // El JSON completo ya fue validado por json_decode. Recorrer cadenas
        // y delimitadores permite reconocer claves repetidas incluso escapadas.
        $pila = [];
        $longitud = strlen($json);
        for ($i = 0; $i < $longitud; $i++) {
            $c = $json[$i];
            if ($c === '{') {
                $pila[] = [];
            } elseif ($c === '[') {
                $pila[] = null;
            } elseif ($c === '}' || $c === ']') {
                array_pop($pila);
            } elseif ($c === '"') {
                $inicio = $i++;
                while ($i < $longitud && $json[$i] !== '"') {
                    $i += $json[$i] === '\\' ? 2 : 1;
                }
                $siguiente = $i + 1;
                while ($siguiente < $longitud && str_contains(" \t\r\n", $json[$siguiente])) {
                    $siguiente++;
                }
                if ($siguiente < $longitud && $json[$siguiente] === ':') {
                    $clave = ':' . json_decode(
                        substr($json, $inicio, $i - $inicio + 1), false, 64, JSON_THROW_ON_ERROR
                    );
                    $nivel = count($pila) - 1;
                    if (isset($pila[$nivel][$clave])) {
                        throw new CompraHttpException('Clave JSON duplicada', 400);
                    }
                    $pila[$nivel][$clave] = true;
                }
            }
        }
    }

    public function ordenes(string $metodo, array $datos, int $idEmpleado): array
    {
        switch ($metodo) {
            case 'GET':
                $resultado = array_key_exists('id', $datos)
                    ? $this->servicio->consultar($datos, $idEmpleado)
                    : $this->servicio->listar($datos, $idEmpleado);
                break;
            case 'POST':
                $resultado = $this->servicio->crear($datos, $idEmpleado);
                return self::respuesta($resultado, $resultado["reutilizada"] ? 200 : 201);
            case 'PUT':
                $resultado = $this->servicio->actualizarCabecera($datos, $idEmpleado);
                break;
            case 'PATCH':
                // No normalizar ni quitar campos: el servicio valida el cuerpo completo.
                $resultado = match ($datos['accion'] ?? null) {
                    'confirmar' => $this->servicio->confirmar($datos, $idEmpleado),
                    'cancelar' => $this->servicio->cancelar($datos, $idEmpleado),
                    default => throw new InvalidArgumentException('Accion de compra invalida')
                };
                break;
            default:
                throw new CompraHttpException('Metodo no permitido', 405);
        }
        return self::respuesta($resultado);
    }

    public function detalles(string $metodo, array $datos, int $idEmpleado): array
    {
        return match ($metodo) {
            'POST' => self::respuesta($this->servicio->agregarDetalle($datos, $idEmpleado), 201),
            'PUT' => self::respuesta($this->servicio->actualizarDetalle($datos, $idEmpleado)),
            'DELETE' => self::respuesta($this->servicio->eliminarDetalle($datos, $idEmpleado)),
            default => throw new CompraHttpException('Metodo no permitido', 405)
        };
    }

    private static function respuesta(array $datos, int $codigo = 200): array
    {
        return ['codigo' => $codigo, 'datos' => $datos];
    }
}
