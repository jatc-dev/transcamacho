-- Esquema de base de datos para Transcamacho FUEC (PostgreSQL / Neon)
-- Ejecutar en el SQL Editor de Neon

-- Tabla: usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id SERIAL PRIMARY KEY,
    usuario VARCHAR(100) NOT NULL UNIQUE,
    password TEXT NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    correo VARCHAR(255) NOT NULL UNIQUE,
    activacion INTEGER DEFAULT 1,
    token VARCHAR(255),
    tipo_usuario VARCHAR(50) DEFAULT 'Usuario',
    last_session TIMESTAMP WITHOUT TIME ZONE,
    token_password VARCHAR(255),
    password_request INTEGER DEFAULT 0,
    created_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW()
);

-- Tabla: contratos
CREATE TABLE IF NOT EXISTS contratos (
    idcontrato SERIAL PRIMARY KEY,
    contratante VARCHAR(255) NOT NULL,
    nitcontratante VARCHAR(20) NOT NULL,
    objetocontrato TEXT NOT NULL,
    respcont VARCHAR(255) NOT NULL,
    docuresp VARCHAR(50) NOT NULL,
    teleresp VARCHAR(50) NOT NULL,
    direresp TEXT NOT NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW()
);

-- Tabla: vehiculos
CREATE TABLE IF NOT EXISTS vehiculos (
    idvehi SERIAL PRIMARY KEY,
    placa VARCHAR(20) NOT NULL UNIQUE,
    modelo VARCHAR(100) NOT NULL,
    marca VARCHAR(100) NOT NULL,
    clase VARCHAR(100) NOT NULL,
    numinterno VARCHAR(50) NOT NULL,
    numtarjeta VARCHAR(100) NOT NULL,
    vencetarjeta DATE NOT NULL,
    emprvehi VARCHAR(255),
    nitempresa VARCHAR(50),
    created_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW()
);

-- Tabla: conductores
CREATE TABLE IF NOT EXISTS conductores (
    idcond SERIAL PRIMARY KEY,
    nombcond VARCHAR(255) NOT NULL,
    docucond VARCHAR(50) NOT NULL,
    licecond VARCHAR(50) NOT NULL,
    vigecond DATE NOT NULL,
    created_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW()
);

-- Tabla: fuec
CREATE TABLE IF NOT EXISTS fuec (
    numfuec SERIAL PRIMARY KEY,
    idcontrato INTEGER REFERENCES contratos(idcontrato),
    contratante VARCHAR(255) NOT NULL,
    nitcontratante VARCHAR(20) NOT NULL,
    objetocontrato TEXT NOT NULL,
    origen VARCHAR(255) NOT NULL,
    destino VARCHAR(255) NOT NULL,
    emprvehi VARCHAR(255),
    fechainicial DATE NOT NULL,
    fechafinal DATE NOT NULL,
    placa VARCHAR(20) NOT NULL,
    modelo VARCHAR(100) NOT NULL,
    marca VARCHAR(100) NOT NULL,
    clase VARCHAR(100) NOT NULL,
    numinterno VARCHAR(50) NOT NULL,
    numtarjeta VARCHAR(100) NOT NULL,
    nombcond1 VARCHAR(255),
    docucond1 VARCHAR(50),
    licecond1 VARCHAR(50),
    vigecond1 DATE,
    nombcond2 VARCHAR(255),
    docucond2 VARCHAR(50),
    licecond2 VARCHAR(50),
    vigecond2 DATE,
    nombcond3 VARCHAR(255),
    docucond3 VARCHAR(50),
    licecond3 VARCHAR(50),
    vigecond3 DATE,
    respcont VARCHAR(255) NOT NULL,
    docuresp VARCHAR(50) NOT NULL,
    teleresp VARCHAR(50) NOT NULL,
    direresp TEXT NOT NULL,
    usercrea VARCHAR(255) NOT NULL,
    timestamp TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
    created_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW(),
    updated_at TIMESTAMP WITHOUT TIME ZONE DEFAULT NOW()
);

-- Índices para búsquedas frecuentes
CREATE INDEX IF NOT EXISTS idx_fuec_contratante ON fuec(contratante);
CREATE INDEX IF NOT EXISTS idx_fuec_numfuec ON fuec(numfuec);
CREATE INDEX IF NOT EXISTS idx_fuec_timestamp ON fuec(timestamp);
CREATE INDEX IF NOT EXISTS idx_contratos_contratante ON contratos(contratante);
CREATE INDEX IF NOT EXISTS idx_vehiculos_placa ON vehiculos(placa);
CREATE INDEX IF NOT EXISTS idx_conductores_nombcond ON conductores(nombcond);

-- Usuario administrador inicial: NO se versiona con contraseña.
-- Créelo generando el hash con:  php -r "echo password_hash('SU_CLAVE', PASSWORD_DEFAULT);"
-- INSERT INTO usuarios (usuario, password, nombre, correo, activacion, tipo_usuario)
-- VALUES ('admin', '<hash>', 'Administrador', '<correo>', 1, 'Administrador');

-- Comentarios para documentación
COMMENT ON TABLE usuarios IS 'Usuarios del sistema FUEC';
COMMENT ON TABLE contratos IS 'Contratos de transporte';
COMMENT ON TABLE vehiculos IS 'Vehículos de la flota';
COMMENT ON TABLE conductores IS 'Conductores registrados';
COMMENT ON TABLE fuec IS 'Formatos Únicos de Extracto del Contrato';
