CREATE DATABASE BD_PROYECTO;
GO

USE BD_PROYECTO;
GO


--CATÁLOGOS 
CREATE TABLE roles (
    id INT PRIMARY KEY,
    tipo_rol VARCHAR(100)
);

CREATE TABLE telefono_clientes (
    id INT PRIMARY KEY,
    numero_telefono VARCHAR(20)
);

CREATE TABLE telefono_sucursales (
    id INT PRIMARY KEY,
    numero_telefono VARCHAR(20)
);

CREATE TABLE telefono_empleados (
    id INT PRIMARY KEY,
    numero_telefono VARCHAR(20)
);

CREATE TABLE telefono_proveedores (
    id INT PRIMARY KEY,
    numero_telefono VARCHAR(20)
);

CREATE TABLE tipo_empleados (
    id INT PRIMARY KEY,
    tipo_empleado VARCHAR(100) NOT NULL
);

CREATE TABLE marcas (
    id INT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE metodo_pago (
    id INT PRIMARY KEY,
    metodo_pago VARCHAR(100) NOT NULL
);

CREATE TABLE tipo_facturacion (
    id INT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE tipo_movimiento (
    id INT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    factor INT NOT NULL
);

CREATE TABLE departamentos (
    id INT PRIMARY KEY,
    codigo INT,
    nombre VARCHAR(100) NOT NULL
);

CREATE TABLE personas (
    id INT PRIMARY KEY,
    n1 VARCHAR(100) NOT NULL,
    n2 VARCHAR(100),
    a1 VARCHAR(100) NOT NULL,
    a2 VARCHAR(100),
    dni VARCHAR(20),
    correo VARCHAR(100)
);
GO


--USUARIOS, CLIENTES, PROVEEDORES, SUCURSALES
CREATE TABLE usuarios (
    id INT PRIMARY KEY,
    usuario VARCHAR(100),
    contrasena VARCHAR(100) NOT NULL,
    id_rol INT REFERENCES roles(id)
);

CREATE TABLE clientes (
    id INT PRIMARY KEY,
    id_persona INT REFERENCES personas(id),
    telefono_cliente INT REFERENCES telefono_clientes(id),
    id_usuario INT REFERENCES usuarios(id),
    puntos_acumulados INT DEFAULT 0
);

CREATE TABLE proveedores (
    id INT PRIMARY KEY,
    codigo INT,
    nombre VARCHAR(100) NOT NULL,
    direccion VARCHAR(255),
    telefono_proveedor INT REFERENCES telefono_proveedores(id),
    correo VARCHAR(100) NOT NULL
);

CREATE TABLE sucursales (
    id INT PRIMARY KEY,
    codigo INT,
    nombre VARCHAR(100),
    direccion VARCHAR(255),
    ciudad VARCHAR(100),
    id_telefono INT REFERENCES telefono_sucursales(id)
);

CREATE TABLE sucursal_proveedor (
    id INT PRIMARY KEY,
    id_sucursal INT REFERENCES sucursales(id),
    id_proveedor INT REFERENCES proveedores(id)
);
GO


--EMPLEADOS, PRODUCTOS Y FACTURACIÓN 
CREATE TABLE empleados (
    id INT PRIMARY KEY,
    id_persona INT REFERENCES personas(id),
    telefono_empleado INT REFERENCES telefono_empleados(id),
    fecha_contratacion DATE,
    fecha_baja DATE,
    salario DECIMAL(10,2) NOT NULL,
    id_tipo_empleado INT REFERENCES tipo_empleados(id),
    id_departamento INT REFERENCES departamentos(id),
    id_sucursal INT NOT NULL REFERENCES sucursales(id)
);
select * from empleados
select * from personas where id = 280;


CREATE TABLE productos (
    id INT PRIMARY KEY,
    codigo INT,
    nombre VARCHAR(100) NOT NULL,
    descripcion VARCHAR(255),
    precio_actual DECIMAL(10,2) NOT NULL,
    fecha_vencimiento DATE,
    id_marca INT REFERENCES marcas(id),
    id_departamento INT NOT NULL REFERENCES departamentos(id)
);

CREATE TABLE facturas_compra (
    id INT PRIMARY KEY,
    precio_total DECIMAL(15,2) NOT NULL,
    cantidad_comprada INT NOT NULL,
    id_proveedor INT NOT NULL REFERENCES proveedores(id),
    tipo_pago INT NOT NULL REFERENCES metodo_pago(id),
    fecha DATETIME2 NOT NULL,
    numero_factura INT NOT NULL
);

CREATE TABLE codigo_facturacion (
    id INT PRIMARY KEY,
    id_sucursal INT NOT NULL REFERENCES sucursales(id),
    tipo_factura INT NOT NULL REFERENCES tipo_facturacion(id),
    numero_caja INT NOT NULL,
    numero_factura INT NOT NULL
);
GO

--INVENTARIO Y VENTAS

CREATE TABLE entradas_inventario (
    id INT PRIMARY KEY,
    id_factura_compra INT REFERENCES facturas_compra(id),
    id_proveedor INT NOT NULL REFERENCES proveedores(id),
    id_bodega INT NOT NULL REFERENCES sucursales(id),
    id_producto INT NOT NULL REFERENCES productos(id),
    numero_lote VARCHAR(100),
    cantidad INT NOT NULL,
    precio_compra_unitario DECIMAL(10,2) NOT NULL,
    fecha_ingreso DATE NOT NULL
);

CREATE TABLE encabezado_factura (
    id INT PRIMARY KEY,
    id_cliente INT NOT NULL REFERENCES clientes(id),
    id_empleado INT NOT NULL REFERENCES empleados(id),
    fecha DATETIME2 NOT NULL,
    id_codigo_facturacion INT NOT NULL REFERENCES codigo_facturacion(id)
);

CREATE TABLE detalle_factura (
    id INT PRIMARY KEY,
    id_encabezado INT REFERENCES encabezado_factura(id),
    cantidad_total DECIMAL(10,2),
    monto_total DECIMAL(10,2)
);

CREATE TABLE detalle_productos (
    id INT PRIMARY KEY,
    id_producto INT NOT NULL REFERENCES productos(id),
    id_detalle_factura INT NOT NULL REFERENCES detalle_factura(id),
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2)
);

CREATE TABLE metodo_pago_factura (
    id INT PRIMARY KEY,
    id_detalle_factura INT REFERENCES detalle_factura(id),
    id_metodo_pago INT REFERENCES metodo_pago(id),
    monto_pagado DECIMAL(10,2) NOT NULL
);

CREATE TABLE ficha_inventario (
    id INT PRIMARY KEY,
    id_producto INT NOT NULL REFERENCES productos(id),
    id_sucursal INT NOT NULL REFERENCES sucursales(id),
    id_tipo_movimiento INT NOT NULL REFERENCES tipo_movimiento(id),
    cantidad INT NOT NULL,
    referencia VARCHAR(100),
    fecha_movimiento DATETIME2 DEFAULT CURRENT_TIMESTAMP
);
GO


CREATE TABLE devolucion_compra (
    id INT PRIMARY KEY,
    id_compra INT NOT NULL REFERENCES facturas_compra(id),
    fecha_devolucion DATE NOT NULL,
    motivo VARCHAR(MAX) NOT NULL
);

CREATE TABLE detalle_devolucion_compra (
    id INT PRIMARY KEY,
    id_devolucion INT NOT NULL REFERENCES devolucion_compra(id),
    id_producto INT NOT NULL REFERENCES productos(id),
    cantidad INT NOT NULL,
    monto_devuelto DECIMAL(10,2) NOT NULL
);

CREATE TABLE devolucion_venta (
    id INT PRIMARY KEY,
    id_venta INT NOT NULL REFERENCES encabezado_factura(id),
    fecha_devolucion DATE NOT NULL,
    motivo VARCHAR(MAX) NOT NULL
);

CREATE TABLE detalle_devolucion_venta (
    id INT PRIMARY KEY,
    id_devolucion INT NOT NULL REFERENCES devolucion_venta(id),
    id_producto INT NOT NULL REFERENCES productos(id),
    cantidad INT NOT NULL,
    monto_devuelto DECIMAL(10,2) NOT NULL
);
GO
