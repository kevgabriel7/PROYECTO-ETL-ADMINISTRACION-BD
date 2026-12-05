<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

//Orden de carga (respeta llaves foráneas): dimensiones primero, hechos al final.
const ORDEN = [
    'DIM_MARCA',
    'DIM_DEPARTAMENTO',
    'DIM_CIUDAD',
    'DIM_TIEMPO',
    'DIM_EMPLEADO',
    'DIM_PRODUCTO',
    'DIM_CLIENTE',
    'DIM_SUCURSAL',
    'TABLA_HECHOS',
];

const PERFILES = __DIR__ . '/../perfiles';

//Catálogo de transformaciones disponibles para los campos.
const OPS = [
    'none'         => 'Sin cambio',
    'lower'        => 'Convertir a minúscula',
    'upper'        => 'Convertir a MAYÚSCULA',
    'concat'       => 'Concatenar con otro valor',
    'anio'         => 'Fecha → año',
    'mes'          => 'Fecha → mes (número)',
    'dia'          => 'Fecha → día',
    'hora'         => 'Fecha → hora',
    'semana'       => 'Fecha → semana del año',
    'trimestre'    => 'Fecha → trimestre (1-4)',
    'cuatrimestre' => 'Fecha → cuatrimestre (1-3)',
    'nombre_mes'   => 'Fecha → nombre del mes',
    'nombre_dia'   => 'Fecha → nombre del día de la semana',
    'yyyymmdd'     => 'Fecha → AAAAMMDD (número)',
    'fecha'        => 'Fecha → solo fecha (AAAA-MM-DD)',
    'dominio'      => 'Correo → dominio',
];

//FUNCIONES DE TRANSFORMACIÓN Y VALIDACIÓN DE TIPOS

//Convierte cualquier valor de fecha en un objeto DateTime.
function fecha(mixed $valor): DateTime
{
    if ($valor instanceof DateTimeInterface) {
        return DateTime::createFromInterface($valor);
    }

    return new DateTime((string) $valor);
}

//Aplica una operación de transformación sobre el valor de una celda.
function transformar(string $op, string $param, mixed $valor, array $fila): mixed
{
    if ($valor === null) {
        return null;
    }

    switch ($op) {
        case 'none':
            return $valor;

        case 'lower':
            return mb_strtolower((string) $valor, 'UTF-8');

        case 'upper':
            return mb_strtoupper((string) $valor, 'UTF-8');

        case 'concat':
            // Sustituye {Campo} por el valor de otro campo de la misma fila
            $extra = preg_replace_callback(
                '/\{([^}]+)\}/',
                fn($m) => (string) ($fila[$m[1]] ?? ''),
                $param
            );
            //útil cuando falta un segundo nombre
            return trim(preg_replace('/\s+/u', ' ', $valor . $extra));

        case 'dominio':
            $pos = strrpos((string) $valor, '@');
            return $pos === false ? null : strtolower(trim(substr((string) $valor, $pos + 1)));
    }

    $meses = [
        'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre',
    ];
    $dias = [
        'Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado',
    ];

    $dt  = fecha($valor);
    $mes = (int) $dt->format('n');

    switch ($op) {
        case 'anio':         return (int) $dt->format('Y');
        case 'mes':          return $mes;
        case 'dia':          return (int) $dt->format('j');
        case 'hora':         return (int) $dt->format('G');
        case 'semana':       return (int) $dt->format('W');
        case 'trimestre':    return (int) ceil($mes / 3);
        case 'cuatrimestre': return (int) ceil($mes / 4);
        case 'nombre_mes':   return $meses[$mes - 1];
        case 'nombre_dia':   return $dias[(int) $dt->format('w')];
        case 'yyyymmdd':     return (int) $dt->format('Ymd');
        case 'fecha':        return $dt->format('Y-m-d');
    }

    throw new Exception("Conversión desconocida: $op");
}

//Indica si el tipo de dato de Oracle corresponde a fecha/hora.
function es_fecha(string $tipo): bool
{
    $tipo = strtoupper($tipo);
    return str_starts_with($tipo, 'DATE') || str_starts_with($tipo, 'TIMESTAMP');
}

//Indica si el tipo de dato de Oracle corresponde a un número.
function es_numero(string $tipo): bool
{
    return in_array(
        strtoupper($tipo),
        ['NUMBER', 'FLOAT', 'BINARY_FLOAT', 'BINARY_DOUBLE', 'INTEGER'],
        true
    );
}

//Normaliza un valor según el tipo de la columna destino (usado al insertar y comparar PKs).
function norm_dest(string $tipo, mixed $valor): ?string
{
    if ($valor === null) {
        return null;
    }

    if (es_fecha($tipo)) {
        return fecha($valor)->format('Y-m-d');
    }

    if (es_numero($tipo)) {
        if (!is_numeric($valor)) {
            throw new Exception("el valor '$valor' no es numérico y la columna destino es $tipo");
        }
        return (string) ($valor + 0);
    }

    return trim((string) $valor);
}

//VALIDACIÓN DE CONSULTA SQL DE ORIGEN

//Verifica que la consulta personalizada sea únicamente un SELECT seguro.
function validar_consulta(string $sql): string
{
    $sql = rtrim(trim($sql), "; \t\r\n");

    if ($sql === '') {
        throw new Exception('Escriba la consulta SQL de origen.');
    }

    if (!preg_match('/^(select|with)\b/i', $sql)) {
        throw new Exception('La consulta debe iniciar con SELECT.');
    }

    if (strpos($sql, ';') !== false) {
        throw new Exception('Solo se permite una instrucción SQL.');
    }

    $prohibidas = '/\b(insert|update|delete|drop|alter|truncate|create|exec|execute|merge|grant|revoke|into)\b/i';
    if (preg_match($prohibidas, $sql, $match)) {
        throw new Exception("Solo se permiten consultas de lectura (se encontró '{$match[1]}').");
    }

    return $sql;
}

//MOTOR PRINCIPAL DEL PROCESO ETL 

//Ejecuta el flujo completo ETL para una tabla destino según su perfil.
function ejecutar_etl(array $perfil): array
{
    $log     = [];
    $etapa   = 'Validación del proceso';
    $destino = $perfil['destino'] ?? '?';

    try {
        //Validación de configuración y mapeos
        $modo = $perfil['modo'] ?? 'tabla';
        $maps = $perfil['maps'] ?? [];

        if (!in_array($destino, ORDEN, true)) {
            throw new Exception('Seleccione una tabla destino del Data Warehouse.');
        }

        if (!$maps) {
            throw new Exception('Seleccione al menos un campo a cargar.');
        }

        if ($modo === 'consulta') {
            $sql       = validar_consulta($perfil['consulta'] ?? '');
            $srcCols   = consulta_columns($sql);
            $origenTxt = 'la consulta SQL';
        } else {
            $origen = $perfil['origen'] ?? '';
            if (!$origen) {
                throw new Exception('Seleccione la tabla de origen.');
            }
            $srcCols   = src_columns($origen);
            $origenTxt = $origen;
        }

        $dstCols = dw_columns($destino);
        $pk      = dw_pk($destino);

        if (!$pk) {
            throw new Exception("$destino no tiene llave primaria; no se puede evitar duplicar registros.");
        }

        $usados = [];
        foreach ($maps as $m) {
            if (!isset($srcCols[$m['src']])) {
                throw new Exception("El campo origen '{$m['src']}' no existe en $origenTxt.");
            }
            if (!isset($dstCols[$m['dest']])) {
                throw new Exception("La columna destino '{$m['dest']}' no existe en $destino.");
            }
            if (!isset(OPS[$m['op']])) {
                throw new Exception("Conversión inválida '{$m['op']}'.");
            }
            if (isset($usados[$m['dest']])) {
                throw new Exception("La columna destino '{$m['dest']}' está repetida.");
            }
            $usados[$m['dest']] = true;
        }

        foreach ($pk as $colPk) {
            if (!isset($usados[$colPk])) {
                throw new Exception("La llave primaria '$colPk' de $destino debe tener un campo asignado.");
            }
        }

        //Extracción (Origen SQL Server) 
        $etapa = 'Extracción (origen)';

        if ($modo === 'consulta') {
            $rows = src()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Incluye los campos mapeados mas los referenciados como {Campo} en concatenaciones
            $seleccionados = [];

            foreach ($maps as $m) {
                $seleccionados[$m['src']] = true;

                if (preg_match_all('/\{([^}]+)\}/', $m['param'] ?? '', $matches)) {
                    foreach ($matches[1] as $campoExtra) {
                        if (!isset($srcCols[$campoExtra])) {
                            throw new Exception("El campo {{$campoExtra}} usado al concatenar no existe en $origenTxt.");
                        }
                        $seleccionados[$campoExtra] = true;
                    }
                }
            }

            [$esquema, $tabla] = explode('.', $origen, 2);
            $listaCampos = implode(', ', array_map('qs', array_keys($seleccionados)));
            $rows = src()
                ->query("SELECT $listaCampos FROM " . qs($esquema) . '.' . qs($tabla))
                ->fetchAll(PDO::FETCH_ASSOC);
        }

        $log[] = 'Extracción: ' . count($rows) . " filas leídas de $origenTxt.";

        //Preparación de carga y bloqueo en Oracle 
        $etapa = 'Preparación de la carga (destino)';

        $colsInsert   = array_map(fn($m) => qo($m['dest']), $maps);
        $placeholders = array_map(function ($m) use ($dstCols) {
            $tipo = $dstCols[$m['dest']];
            if (es_fecha($tipo)) {
                return sql_fecha_ph();
            }
            if (es_numero($tipo)) {
                return sql_num_ph();
            }
            return '?';
        }, $maps);

        $sqlInsert = 'INSERT INTO ' . qo($destino)
            . ' (' . implode(', ', $colsInsert) . ')'
            . ' VALUES (' . implode(', ', $placeholders) . ')';

        $stmtInsert = dw()->prepare($sqlInsert);
        dw()->beginTransaction();

        // Verifica que ninguna sesión externa (como SQL Developer) tenga bloqueos sin COMMIT
        $etapa = 'Verificación de cambios pendientes en Oracle';
        $tablasAVerificar = array_unique(array_merge([$destino], dw_padres($destino)));
        foreach ($tablasAVerificar as $tablaLock) {
            dw_bloquear($tablaLock);
        }

        //Lectura de llaves existentes para evitar duplicados 
        $etapa = 'Lectura de registros ya cargados (destino)';

        $exprsPk = array_map(
            fn($col) => es_fecha($dstCols[$col]) ? sql_fecha_str(qo($col)) : qo($col),
            $pk
        );

        $existentes    = [];
        $sqlExistentes = 'SELECT ' . implode(', ', $exprsPk) . ' FROM ' . qo($destino);

        foreach (dw()->query($sqlExistentes, PDO::FETCH_NUM) as $filaExistente) {
            $clave = implode(
                '|',
                array_map(fn($val, $col) => norm_dest($dstCols[$col], $val), $filaExistente, $pk)
            );
            $existentes[$clave] = true;
        }

        $log[] = 'El Data Warehouse ya contiene ' . count($existentes) . " registros en $destino.";

        //Transformación y Carga fila por fila 
        $nuevos   = 0;
        $omitidos = 0;
        $sinLlave = 0;

        foreach ($rows as $indice => $row) {
            $numFila = $indice + 1;
            $etapa   = "Transformación (fila $numFila)";

            $valores    = [];
            $porDestino = [];

            foreach ($maps as $m) {
                try {
                    $val = transformar($m['op'], $m['param'] ?? '', $row[$m['src']], $row);
                    $val = norm_dest($dstCols[$m['dest']], $val);
                } catch (Throwable $e) {
                    throw new Exception("campo {$m['src']} → {$m['dest']}: " . $e->getMessage());
                }

                $valores[]              = $val;
                $porDestino[$m['dest']] = $val;
            }

            // Omitir si alguna columna de la llave primaria quedó nula
            foreach ($pk as $colPk) {
                if ($porDestino[$colPk] === null) {
                    $sinLlave++;
                    continue 2;
                }
            }

            // Omitir si la llave primaria ya existe en el Data Warehouse
            $clave = implode('|', array_map(fn($col) => $porDestino[$col], $pk));
            if (isset($existentes[$clave])) {
                $omitidos++;
                continue;
            }

            $etapa = "Carga en $destino (fila $numFila)";
            $stmtInsert->execute($valores);

            $existentes[$clave] = true; // Evita duplicados dentro de la misma ejecución
            $nuevos++;
        }

        dw()->commit();

        $detalleOmitidos = $sinLlave ? ", $sinLlave omitidos por llave vacía" : '';
        $res = [
            'ok'      => true,
            'mensaje' => "ETL de $destino finalizado con éxito: " . count($rows) . " leídos, $nuevos nuevos cargados, $omitidos ya existían o estaban repetidos{$detalleOmitidos}.",
            'log'     => $log,
        ];

    } catch (Throwable $e) {
        try {
            if (dw()->inTransaction()) {
                dw()->rollBack();
            }
        } catch (Throwable) {
            // Ignorar error secundario al hacer rollback
        }

        $res = [
            'ok'      => false,
            'etapa'   => $etapa,
            'mensaje' => $e->getMessage(),
            'log'     => $log,
        ];
    }

    //Registro en archivo de log
    $lineaLog = date('c') . " [$destino] " . json_encode($res, JSON_UNESCAPED_UNICODE) . "\n";
    @file_put_contents(__DIR__ . '/../logs/etl.log', $lineaLog, FILE_APPEND);

    return $res;
}

//GESTIÓN DE ARCHIVOS DE PERFIL (.JSON)

//Devuelve la ruta del archivo JSON correspondiente a una tabla destino.
function perfil_path(string $destino): string
{
    if (!in_array($destino, ORDEN, true)) {
        throw new Exception("Tabla destino inválida: $destino");
    }

    return PERFILES . "/$destino.json";
}

//Carga y decodifica el perfil guardado de una tabla destino (o null si no existe).
function cargar_perfil(string $destino): ?array
{
    $ruta = perfil_path($destino);
    return is_file($ruta) ? json_decode(file_get_contents($ruta), true) : null;
}
