<?php
if (file_exists(__DIR__ . '/config_ia.php')) {
    require_once __DIR__ . '/config_ia.php';
}

function historialGastoArea($pdo, $idArea)
{
    $consulta = $pdo->prepare(
        "SELECT tipo_operacion, SUM(monto) AS total
         FROM pagos
         WHERE id_area = ? AND estado IN ('aprobado','pagado')
           AND fecha_solicitud >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)
         GROUP BY tipo_operacion"
    );
    $consulta->execute([$idArea]);
    $historial = [];
    foreach ($consulta->fetchAll() as $fila) {
        $historial[$fila['tipo_operacion']] = (float) $fila['total'];
    }
    return $historial;
}

function sugerenciaLocal($historial, $total)
{
    $base = ['Servicios' => 15, 'Nómina' => 40, 'Compras' => 30, 'Mantenimiento' => 10, 'Imprevistos' => 5];
    $mapa = ['servicio' => 'Servicios', 'nomina' => 'Nómina', 'compra' => 'Compras'];
    $sumaHistorial = array_sum($historial);

    if ($sumaHistorial > 0) {
        foreach ($mapa as $tipo => $rubro) {
            if (isset($historial[$tipo])) {
                $base[$rubro] = round(($historial[$tipo] / $sumaHistorial) * 85, 2);
            }
        }
        $base['Mantenimiento'] = 10;
        $base['Imprevistos'] = 5;
    }

    $filas = [];
    foreach ($base as $rubro => $porcentaje) {
        $filas[] = [
            'rubro' => $rubro,
            'descripcion' => 'Estimación local según gasto previo',
            'monto' => round($total * $porcentaje / array_sum($base), 2)
        ];
    }
    return $filas;
}

function ajustarTotal($filas, $total)
{
    $suma = 0;
    foreach ($filas as $fila) {
        $suma += $fila['monto'];
    }
    if ($suma > 0 && $filas) {
        $factor = $total / $suma;
        $acumulado = 0;
        $ultimo = count($filas) - 1;
        foreach ($filas as $i => $fila) {
            if ($i === $ultimo) {
                $filas[$i]['monto'] = round($total - $acumulado, 2);
            } else {
                $filas[$i]['monto'] = round($fila['monto'] * $factor, 2);
                $acumulado += $filas[$i]['monto'];
            }
        }
    }
    return $filas;
}

function sugerirPresupuesto($pdo, $idArea, $nombreArea, $periodo, $total, $notas)
{
    $historial = historialGastoArea($pdo, $idArea);
    $clave = defined('ANTHROPIC_API_KEY') ? ANTHROPIC_API_KEY : '';

    if ($clave === '' || !function_exists('curl_init')) {
        return [ajustarTotal(sugerenciaLocal($historial, $total), $total), false];
    }

    $prompt = "Eres un asistente financiero de una empresa. Propón la distribución de un presupuesto.\n"
        . "Área: $nombreArea\nPeriodo: $periodo\nMonto total disponible: $total MXN\n"
        . 'Gasto aprobado de los últimos 3 meses por tipo (MXN): ' . json_encode($historial) . "\n"
        . 'Notas del usuario: ' . ($notas !== '' ? $notas : 'ninguna') . "\n\n"
        . 'Responde SOLO con un arreglo JSON de 4 a 8 objetos con las claves "rubro" (texto corto), '
        . '"descripcion" (una frase) y "monto" (número). La suma de los montos debe ser exactamente ' . $total . '.';

    $cuerpo = json_encode([
        'model' => 'claude-sonnet-5-5',
        'max_tokens' => 1024,
        'messages' => [['role' => 'user', 'content' => $prompt]]
    ]);

    $curl = curl_init('https://api.anthropic.com/v1/messages');
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $cuerpo,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 40,
        CURLOPT_HTTPHEADER => [
            'content-type: application/json',
            'x-api-key: ' . $clave,
            'anthropic-version: 2023-06-01'
        ]
    ]);
    $respuesta = curl_exec($curl);
    $codigo = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($respuesta !== false && $codigo === 200) {
        $datos = json_decode($respuesta, true);
        $texto = $datos['content'][0]['text'] ?? '';
        $inicio = strpos($texto, '[');
        $fin = strrpos($texto, ']');
        if ($inicio !== false && $fin !== false) {
            $lista = json_decode(substr($texto, $inicio, $fin - $inicio + 1), true);
            if (is_array($lista) && $lista) {
                $filas = [];
                foreach ($lista as $item) {
                    if (isset($item['rubro'], $item['monto']) && is_numeric($item['monto']) && $item['monto'] > 0) {
                        $filas[] = [
                            'rubro' => mb_substr((string) $item['rubro'], 0, 150),
                            'descripcion' => mb_substr((string) ($item['descripcion'] ?? ''), 0, 300),
                            'monto' => (float) $item['monto']
                        ];
                    }
                }
                if ($filas) {
                    return [ajustarTotal($filas, $total), true];
                }
            }
        }
    }

    return [ajustarTotal(sugerenciaLocal($historial, $total), $total), false];
}
