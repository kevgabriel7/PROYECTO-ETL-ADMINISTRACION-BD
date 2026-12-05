--oracle
CREATE TABLE Dim_marca (
    id_marca      NUMBER(10)    NOT NULL,
    nombre_marca  VARCHAR2(100) NOT NULL,
    CONSTRAINT pk_dim_marca PRIMARY KEY (id_marca)
);

CREATE TABLE Dim_departamento (
    id_departamento      NUMBER(10)    NOT NULL,
    codigo_departamento  NUMBER(10)    NOT NULL,
    nombre_departamento  VARCHAR2(100) NOT NULL,
    CONSTRAINT pk_dim_departamento PRIMARY KEY (id_departamento)
);

CREATE TABLE Dim_ciudad (
    id_ciudad      NUMBER(10)    NOT NULL,
    nombre_ciudad  VARCHAR2(100) NOT NULL,
    CONSTRAINT pk_dim_ciudad PRIMARY KEY (id_ciudad)
);

CREATE TABLE Dim_Tiempo (
    id_fecha_venta  NUMBER(10)    NOT NULL,
    fecha           DATE          NOT NULL,
    semana          NUMBER(10)    NOT NULL,
    trimestre       NUMBER(10)    NOT NULL,
    dia_semana      VARCHAR2(15)  NOT NULL,
    nombre_mes      VARCHAR2(15)  NOT NULL,
    anio            NUMBER(10)    NOT NULL,
    CONSTRAINT pk_dim_tiempo PRIMARY KEY (id_fecha_venta)
);

CREATE TABLE Dim_Empleado (
    id_empleado        NUMBER(10)     NOT NULL,
    nombre_completo    VARCHAR2(255)  NOT NULL,
    DNI                VARCHAR2(20)   NOT NULL,
    fecha_contratacion DATE,
    CONSTRAINT pk_dim_empleado PRIMARY KEY (id_empleado)
);

CREATE TABLE Dim_Cliente (
    id_cliente       NUMBER(10)     NOT NULL,
    nombre_completo  VARCHAR2(403)  NOT NULL,
    correo           VARCHAR2(100)  NOT NULL,
    DNI              VARCHAR2(20)   NOT NULL,
    CONSTRAINT pk_dim_cliente PRIMARY KEY (id_cliente)
);


CREATE TABLE Dim_Producto (
    id_producto       NUMBER(10)     NOT NULL,
    codigo            NUMBER(10)     NOT NULL,
    nombre_producto   VARCHAR2(100)  NOT NULL,
    descripcion       VARCHAR2(255),
    precio_producto   NUMBER(10,2),
    fecha_vencimiento DATE,
    id_marca          NUMBER(10)     NOT NULL,
    id_departamento   NUMBER(10)     NOT NULL,
    CONSTRAINT pk_dim_producto PRIMARY KEY (id_producto),
    CONSTRAINT fk_producto_marca
        FOREIGN KEY (id_marca) REFERENCES Dim_marca (id_marca),
    CONSTRAINT fk_producto_departamento
        FOREIGN KEY (id_departamento) REFERENCES Dim_departamento (id_departamento)
);

CREATE TABLE Dim_sucursal (
    id_sucursal      NUMBER(10)     NOT NULL,
    codigo           NUMBER(10)     NOT NULL,
    nombre_sucursal  VARCHAR2(100)  NOT NULL,
    id_ciudad        NUMBER(10)     NOT NULL,
    direccion        VARCHAR2(255)  NOT NULL,
    CONSTRAINT pk_dim_sucursal PRIMARY KEY (id_sucursal),
    CONSTRAINT fk_sucursal_ciudad
        FOREIGN KEY (id_ciudad) REFERENCES Dim_ciudad (id_ciudad)
);


CREATE TABLE Tabla_Hechos (
    id_hecho_ventas           NUMBER(10)    NOT NULL,
    id_empleado               NUMBER(10)    NOT NULL,
    id_fecha_venta            NUMBER(10)    NOT NULL,
    id_producto               NUMBER(10)    NOT NULL,
    id_cliente                NUMBER(10)    NOT NULL,
    id_sucursal               NUMBER(10)    NOT NULL,
    Total_Ventas              NUMBER(10,2)  NOT NULL,
    Cantidad_productos_ventas NUMBER(10)    NOT NULL,
    CONSTRAINT pk_tabla_hechos PRIMARY KEY (id_hecho_ventas),
    CONSTRAINT fk_hechos_empleado
        FOREIGN KEY (id_empleado)    REFERENCES Dim_Empleado (id_empleado),
    CONSTRAINT fk_hechos_tiempo
        FOREIGN KEY (id_fecha_venta) REFERENCES Dim_Tiempo (id_fecha_venta),
    CONSTRAINT fk_hechos_producto
        FOREIGN KEY (id_producto)    REFERENCES Dim_Producto (id_producto),
    CONSTRAINT fk_hechos_cliente
        FOREIGN KEY (id_cliente)     REFERENCES Dim_Cliente (id_cliente),
    CONSTRAINT fk_hechos_sucursal
        FOREIGN KEY (id_sucursal)    REFERENCES Dim_sucursal (id_sucursal)
);


CREATE INDEX ix_hechos_empleado ON Tabla_Hechos (id_empleado);
CREATE INDEX ix_hechos_tiempo   ON Tabla_Hechos (id_fecha_venta);
CREATE INDEX ix_hechos_producto ON Tabla_Hechos (id_producto);
CREATE INDEX ix_hechos_cliente  ON Tabla_Hechos (id_cliente);
CREATE INDEX ix_hechos_sucursal ON Tabla_Hechos (id_sucursal);
CREATE INDEX ix_producto_marca  ON Dim_Producto (id_marca);
CREATE INDEX ix_producto_depto  ON Dim_Producto (id_departamento);
CREATE INDEX ix_sucursal_ciudad ON Dim_sucursal (id_ciudad);
