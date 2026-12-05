<?php

return [
    // ORIGEN: base OLTP (SQL Server)
    'origen' => [
        'server'   => 'localhost',   // o el nombre de su servidor
        'database' => 'BD_PROYECTO',
        'user'     => 'sa',
        'pass'     => 'kadosh',
    ],
      // DESTINO: Data Warehouse / OLAP (Oracle)
    'destino' => [
        'dsn'  => 'localhost:1521/xe',
        'user' => 'C##DW_PROYECTO',
        'pass' => '1234',
    ],
];
