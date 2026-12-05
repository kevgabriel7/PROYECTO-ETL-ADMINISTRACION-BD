# ETL PHP – Data Warehouse del Supermercado (Grupo 6)

OLTP en **SQL Server** (`BD_PROYECTO`) → ETL en **PHP** (interfaz web) → OLAP en **Oracle** (modelo en copo de nieve).

## Requisitos
- PHP 8.1+ con `pdo_sqlsrv`, `pdo_oci` y `mbstring`.
- Oracle Instant Client 19 (64 bits) en el PATH de Windows (para `pdo_oci`) y Oracle XE/otra instancia.

## Orden de trabajo
1. **SQL Server (SSMS):** ejecutar su script del OLTP y luego `datos_DW_supermercado.sql` (base `BD_PROYECTO`).
2. **Oracle:** crear el usuario del DW y ejecutar `sql/00_olap_oracle.sql` (el script OLAP del equipo). Deben quedar 9 tablas.
3. Editar `config.php` (SQL Server de origen y Oracle de destino).
4. En esta carpeta: `php -S localhost:8000` → http://localhost:8000
5. Pulsar **Ejecutar todos en orden** (o **Ejecutar** en cada tabla).
6. Verificar y hacer reportes: `sql/01_reportes_olap.sql` (12 consultas, Oracle) + 1 dashboard.

## Cumplimiento del enunciado
- Interfaz visual; selección de tabla origen y destino (destino: solo tablas ya existentes en el DW).
- **Origen de las dos formas:** tabla con selección de campos, o consulta SQL escrita en la interfaz (no está en el código).
- Conversión de datos: minúscula, mayúscula, mes/día/año/hora de una fecha y concatenar con otro valor (más semana, trimestre, nombre de mes/día, AAAAMMDD).
- El destino recibe solo los campos convertidos. Un proceso ETL distinto por cada tabla del DW (9 en /perfiles).
- Carga incremental: solo inserta lo que no existe (compara llaves primarias); nunca hace DELETE.
- Mensaje de éxito, o la etapa y el motivo del error (también en `logs/etl.log`).

## Los 9 procesos
| # | Destino | Origen | Modo |
|---|---|---|---|
| 1 | DIM_MARCA | marcas | Tabla |
| 2 | DIM_DEPARTAMENTO | departamentos | Tabla |
| 3 | DIM_CIUDAD | sucursales agrupadas por ciudad (id = menor id de sucursal de esa ciudad) | Consulta |
| 4 | DIM_TIEMPO | encabezado_factura.fecha → AAAAMMDD, fecha, semana, trimestre, día, mes, año | Tabla |
| 5 | DIM_EMPLEADO | empleados + personas (nombre completo concatenado) | Consulta |
| 6 | DIM_PRODUCTO | productos | Tabla |
| 7 | DIM_CLIENTE | clientes + personas (nombre completo, correo a minúscula) | Consulta |
| 8 | DIM_SUCURSAL | sucursales + id de ciudad | Consulta |
| 9 | TABLA_HECHOS | detalle_productos + factura + codigo_facturacion (sucursal de la venta) | Consulta |

Nota: Oracle guarda los nombres en MAYÚSCULAS (DIM_MARCA, ID_MARCA, ...); la interfaz los muestra así.

## Verificación
- `SELECT COUNT(*) FROM Tabla_Hechos;` = 1649 con los datos entregados.
- `SELECT SUM(Total_Ventas) FROM Tabla_Hechos;` = 165421.48 (igual a la suma de detalle_productos en SQL Server).
- Segunda ejecución: "0 nuevos" en todos.

## Demostraciones para el video
- Insertar una factura nueva en el OLTP y ejecutar de nuevo: solo entra lo nuevo.
- Error controlado: quitar el mapeo de una llave primaria, o escribir una consulta que no sea SELECT.
- `sql/02_reiniciar_olap.sql` vacía el DW (solo para pruebas) para repetir la carga completa.

## Si vacían el Data Warehouse a mano (importante)
SQL Developer **no confirma solo** los DELETE. Después de borrar ejecuten `COMMIT;` (o usen `sql/02_reiniciar_olap.sql`, que ya lo incluye).
Sin COMMIT, el ETL ve los datos viejos y "no recarga", o se queda esperando. Ahora el ETL lo detecta y avisa:
"La tabla X tiene cambios sin confirmar... ejecute COMMIT". Orden para borrar: Tabla_Hechos primero y las dimensiones después.
