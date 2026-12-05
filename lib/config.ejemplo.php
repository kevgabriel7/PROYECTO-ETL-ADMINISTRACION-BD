<?php

return [
    // ORIGEN: Base OLTP (SQL Server)
    'origen' => [
        'server'   => 'localhost\SQLEXPRESS',
        'database' => 'NombreDeTuBaseDeDatos',
        'user'     => 'usuario_sql',
        'pass'     => 'TU_CONTRASEÑA_SQL',
    ],

    // DESTINO: Data Warehouse / OLAP (Oracle)
    'destino' => [
        'dsn'  => 'localhost:1521/xe',
        'user' => 'nombre_usuario_oracle',
        'pass' => 'TU_CONTRASEÑA_ORACLE',
    ],
];
