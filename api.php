<?php

declare(strict_types=1);

require __DIR__ . '/lib/etl.php';

header('Content-Type: application/json; charset=utf-8');

//FUNCIONES AUXILIARES DE RESPUESTA

//Envía una respuesta JSON y detiene la ejecución del script.
function out(mixed $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

//Formatea un arreglo asociativo [nombre => tipo] en lista de objetos.
function lista(array $cols): array
{
    $resultado = [];

    foreach ($cols as $nombre => $tipo) {
        $resultado[] = [
            'name' => $nombre,
            'type' => $tipo,
        ];
    }

    return $resultado;
}

//ENRUTADOR PRINCIPAL DE ACCIONES (API)
try {
    $input  = json_decode(file_get_contents('php://input'), true) ?: [];
    $accion = $_GET['a'] ?? '';

    switch ($accion) {

        //Prueba de conectividad Origen SQL Server y Destino Oracle
        case 'test':
            $respuesta = [];

            try {
                src()->query('SELECT 1');
                $respuesta['origen'] = 'OK SQL Server (' . cfg()['origen']['database'] . ')';
            } catch (Throwable $e) {
                $respuesta['origen'] = 'ERROR: ' . $e->getMessage();
            }

            try {
                dw_ping();
                $respuesta['destino'] = 'OK Oracle (' . cfg()['destino']['user'] . ')';
            } catch (Throwable $e) {
                $respuesta['destino'] = 'ERROR: ' . $e->getMessage();
            }

            out($respuesta);

        //Catálogos de operaciones, tablas origen y tablas destino
        case 'ops':
            out(OPS);

        case 'origenes':
            out(src_tables());

        case 'destinos':
            out(array_values(array_intersect(ORDEN, dw_tables())));

        // Metadatos de columnas y llaves primarias 
        case 'cols_origen':
            $tabla = $_GET['t'] ?? '';
            out(lista(src_columns($tabla)));

        case 'cols_consulta':
            $sqlValidado = validar_consulta($input['consulta'] ?? '');
            out(lista(consulta_columns($sqlValidado)));

        case 'cols_destino':
            $tabla = $_GET['t'] ?? '';
            out([
                'cols' => lista(dw_columns($tabla)),
                'pk'   => dw_pk($tabla),
            ]);

        // Gestión de perfiles ETL (Cargar y Guardar)
        case 'perfil':
            $tabla = $_GET['t'] ?? '';
            out(['perfil' => cargar_perfil($tabla)]);

        case 'guardar':
            $destino = $input['destino'] ?? '';

            // En modo tabla no se guarda ninguna consulta; en modo consulta es obligatoria.
            if (($input['modo'] ?? 'tabla') === 'consulta') {
                validar_consulta($input['consulta'] ?? '');
            } else {
                $input['consulta'] = '';
            }

            $contenido = json_encode($input, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            file_put_contents(perfil_path($destino), $contenido);
            out(['ok' => true]);

        // Ejecución del proceso ETL 
        case 'ejecutar':
            $perfil = $input['perfil'] ?? cargar_perfil($input['destino'] ?? '');

            if (!$perfil) {
                out([
                    'ok'      => false,
                    'etapa'   => 'Validación del proceso',
                    'mensaje' => 'No hay un proceso ETL guardado para esa tabla.',
                    'log'     => [],
                ]);
            }

            out(ejecutar_etl($perfil));

        // Estado general del Data Warehouse
        case 'estado':
            $existen = dw_tables();
            $estado  = [];

            foreach (ORDEN as $tabla) {
                $filas = in_array($tabla, $existen, true)
                    ? (int) dw()->query('SELECT COUNT(*) FROM ' . qo($tabla))->fetchColumn()
                    : null;

                $perfil = cargar_perfil($tabla);

                $estado[] = [
                    'tabla'  => $tabla,
                    'perfil' => (bool) $perfil,
                    'modo'   => $perfil['modo'] ?? null,
                    'filas'  => $filas,
                ];
            }

            out($estado);

        //Alguna acción no reconocida 
        default:
            out(['error' => 'Acción desconocida'], 400);
    }

} catch (Throwable $e) {
    out(['error' => $e->getMessage()], 500);
}
