<?php

declare(strict_types=1);

// LA CONFIGURACIÓN Y CONEXIONES PDO 


//Carga la configuración principal del proyecto.
function cfg(): array
{
    static $config;
    return $config ??= require __DIR__ . '/../config.php';
}


//Devuelve la conexión PDO hacia la base de datos ORIGEN (SQL Server).
function src(): PDO
{
    static $pdo;

    if (!$pdo) {
        $c   = cfg()['origen'];
        $dsn = "sqlsrv:Server={$c['server']};Database={$c['database']};TrustServerCertificate=1";

        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }

    return $pdo;
}

//Devuelve la conexión PDO hacia el DESTINO Data Warehouse (Oracle).
function dw(): PDO
{
    static $pdo;

    if (!$pdo) {
        $c   = cfg()['destino'];
        $dsn = "oci:dbname=//{$c['dsn']};charset=AL32UTF8";

        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
    }

    return $pdo;
}

//Verifica que la conexión con Oracle esté activa.
function dw_ping(): void
{
    dw()->query('SELECT 1 FROM dual');
}

//AUTOMATIZAR LA SINTAXIS SQL (IDENTIFICADORES Y FORMATEO)


//Encierra un identificador de columna o tabla para SQL Server ([tabla]).
function qs(string $identificador): string
{
    return '[' . str_replace(']', ']]', $identificador) . ']';
}


 //Encierra un identificador de columna o tabla para Oracle ("TABLA").

function qo(string $identificador): string
{
    return '"' . str_replace('"', '', $identificador) . '"';
}


//Convierte una expresión de fecha en Oracle al formato 'YYYY-MM-DD'.

function sql_fecha_str(string $columna): string
{
    return "TO_CHAR($columna, 'YYYY-MM-DD')";
}


 //Devuelve el parametro de Oracle para números independiente del idioma.
function sql_num_ph(): string
{
    return "TO_NUMBER(?, '99999999999999.999999', 'NLS_NUMERIC_CHARACTERS=''.,''')";
}

 //Devuelve el parametro de Oracle para insertar fechas en formato 'YYYY-MM-DD'.
function sql_fecha_ph(): string
{
    return "TO_DATE(?, 'YYYY-MM-DD')";
}

//METADATOS DE ORIGEN (SQL SERVER)


 //Lista todas las tablas y vistas disponibles en SQL Server.
function src_tables(): array
{
    $sql = "SELECT TABLE_SCHEMA + '.' + TABLE_NAME
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_NAME <> 'sysdiagrams'
            ORDER BY 1";

    return src()->query($sql)->fetchAll(PDO::FETCH_COLUMN);
}

  //Obtiene las columnas y tipos de datos de una tabla origen [columna => tipo].
function src_columns(string $origen): array
{
    if (!in_array($origen, src_tables(), true)) {
        throw new Exception("La tabla origen '$origen' no existe en la base de origen.");
    }

    [$esquema, $tabla] = explode('.', $origen, 2);

    $sql = 'SELECT COLUMN_NAME, DATA_TYPE
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
            ORDER BY ORDINAL_POSITION';

    $stmt = src()->prepare($sql);
    $stmt->execute([$esquema, $tabla]);

    $columnas = [];
    foreach ($stmt->fetchAll(PDO::FETCH_NUM) as [$nombre, $tipo]) {
        $columnas[$nombre] = strtolower($tipo);
    }

    return $columnas;
}

//Deduce los nombres y tipos de columnas que devuelve una consulta SELECT personalizada.
function consulta_columns(string $sql): array
{
    $columnas = [];

    try {
        $stmt = src()->prepare('EXEC sp_describe_first_result_set @tsql = ?');
        $stmt->execute([$sql]);

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
            if ($col['name'] !== null) {
                $tipoLimpio = preg_replace('/\(.*/', '', (string) $col['system_type_name']);
                $columnas[$col['name']] = strtolower($tipoLimpio);
            }
        }
    } catch (Throwable $e) {
        //ejecutar la consulta y leer metadatos del cursor si sp_describe falla
        $stmt = src()->query($sql);

        for ($i = 0; $i < $stmt->columnCount(); $i++) {
            $meta = $stmt->getColumnMeta($i);
            if (!empty($meta['name'])) {
                $columnas[$meta['name']] = strtolower($meta['sqlsrv:decl_type'] ?? 'varchar');
            }
        }

        $stmt->closeCursor();
    }

    if (!$columnas) {
        throw new Exception('La consulta no devuelve columnas con nombre. Use alias, por ejemplo: SUM(x) AS Total.');
    }

    return $columnas;
}


//METADATOS Y BLOQUEO DE DESTINO (ORACLE DATA WAREHOUSE)


//Lista las tablas del esquema destino en Oracle (en MAYÚSCULAS).
function dw_tables(): array
{
    return dw()->query('SELECT table_name FROM user_tables ORDER BY 1')->fetchAll(PDO::FETCH_COLUMN);
}

// Obtiene las columnas y tipos de datos de una tabla en Oracle [COLUMNA => TIPO].
function dw_columns(string $tabla): array
{
    if (!in_array($tabla, dw_tables(), true)) {
        throw new Exception("La tabla destino '$tabla' no existe en el Data Warehouse.");
    }

    $sql = 'SELECT column_name, data_type
            FROM user_tab_columns
            WHERE table_name = ?
            ORDER BY column_id';

    $stmt = dw()->prepare($sql);
    $stmt->execute([$tabla]);

    $columnas = [];
    foreach ($stmt->fetchAll(PDO::FETCH_NUM) as [$nombre, $tipo]) {
        $columnas[$nombre] = strtoupper($tipo);
    }

    return $columnas;
}


//Devuelve las columnas que conforman la llave primaria (PK) de una tabla destino.
function dw_pk(string $tabla): array
{
    $sql = "SELECT cc.column_name
            FROM user_constraints c
            JOIN user_cons_columns cc
              ON cc.constraint_name = c.constraint_name
             AND cc.table_name = c.table_name
            WHERE c.constraint_type = 'P'
              AND c.table_name = ?
            ORDER BY cc.position";

    $stmt = dw()->prepare($sql);
    $stmt->execute([$tabla]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

//Devuelve las tablas padre referenciadas por llaves foráneas (FK) de una tabla destino.
function dw_padres(string $tabla): array
{
    $sql = "SELECT DISTINCT r.table_name
            FROM user_constraints c
            JOIN user_constraints r
              ON r.constraint_name = c.r_constraint_name
            WHERE c.constraint_type = 'R'
              AND c.table_name = ?";

    $stmt = dw()->prepare($sql);
    $stmt->execute([$tabla]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

//Intenta bloquear la tabla sin esperar (NOWAIT) para detectar sesiones sin COMMIT.
function dw_bloquear(string $tabla): void
{
    try {
        dw()->query('SELECT 1 FROM ' . qo($tabla) . ' FOR UPDATE NOWAIT')->fetchAll();
    } catch (PDOException $e) {
        if (str_contains($e->getMessage(), '00054')) {
            throw new Exception(
                "La tabla $tabla tiene cambios sin confirmar hechos desde otra sesión de Oracle (por ejemplo SQL Developer). " .
                "Ejecute COMMIT (o ROLLBACK) en esa sesión y vuelva a ejecutar el ETL."
            );
        }

        throw $e;
    }
}
