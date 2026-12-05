<?php

return [
    // ORIGEN: Base OLTP (SQL Server)
    'origen' => [
        'server'   => 'localhost\SQLEXPRESS',
        'database' => 'nombre_de_tu_base_sql',
        'user'     => 'sa',
        'pass'     => 'TU_CONTRASEÑA_SQL',
    ],

    // DESTINO: Data Warehouse / OLAP (Oracle)
    'destino' => [
        'dsn'  => 'localhost:1521/xe',
        'user' => 'nombre_de_tu_usuario_oracle',
        'pass' => 'TU_CONTRASEÑA_ORACLE',
    ],
];
