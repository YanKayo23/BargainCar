-- BargainCar | Esquema completo para MariaDB/MySQL
-- Apenas para instalacao nova ou recriacao: DROP TABLE apaga dados.
-- Inclui as seis migrations existentes ate 2026-12-06.
-- Nao execute essas migrations antigas sobre este esquema: duplicariam colunas.
-- Importe as cidades com php spark db:seed CidadesSeeder.

CREATE DATABASE IF NOT EXISTS bargaincar
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE bargaincar;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS anuncio_visualizacoes;
DROP TABLE IF EXISTS anuncio_respostas_venda;
DROP TABLE IF EXISTS anuncio_contatos_whatsapp;
DROP TABLE IF EXISTS tokens_recuperacao_senha;
DROP TABLE IF EXISTS favoritos;
DROP TABLE IF EXISTS perguntas;
DROP TABLE IF EXISTS midias;
DROP TABLE IF EXISTS anuncios;
DROP TABLE IF EXISTS lojas;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS cidades;

SET FOREIGN_KEY_CHECKS = 1;

-- Tabela de cidades
CREATE TABLE cidades (
    codigo_ibge INT UNSIGNED NOT NULL PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    uf CHAR(2) NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    UNIQUE KEY uq_cidades_nome_uf (nome, uf)
) ENGINE = InnoDB;

-- Tabela de usuários
CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    foto_perfil VARCHAR(255) NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    cpf CHAR(11) NOT NULL UNIQUE,
    cidade_id INT UNSIGNED NOT NULL,
    contato_padrao VARCHAR(30) NOT NULL,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    senha_hash VARCHAR(255) NOT NULL,

    CONSTRAINT fk_usuarios_cidades
        FOREIGN KEY (cidade_id)
        REFERENCES cidades(codigo_ibge)
) ENGINE = InnoDB;


-- Tabela de lojas
CREATE TABLE lojas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    cidade_id INT UNSIGNED NOT NULL,
    contato VARCHAR(30) NOT NULL,
    nome_empresa VARCHAR(150) NOT NULL,
    foto_perfil VARCHAR(255) NULL,
    foto_capa VARCHAR(255) NULL,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    cnpj CHAR(14) UNIQUE,

    -- NULL = loja ativa
    -- Data preenchida = loja excluída logicamente
    deleted_at DATETIME NULL DEFAULT NULL,

    -- Identifica o usuário apenas quando a loja está ativa
    usuario_ativo_id INT UNSIGNED
        GENERATED ALWAYS AS (
            CASE
                WHEN deleted_at IS NULL THEN usuario_id
                ELSE NULL
            END
        ) PERSISTENT,

    -- Permite várias lojas no histórico do mesmo usuário
    INDEX idx_lojas_usuario (usuario_id),

    -- Permite somente uma loja ativa por usuário
    UNIQUE KEY uq_lojas_usuario_ativo (usuario_ativo_id),

    CONSTRAINT fk_lojas_usuarios
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id),

    CONSTRAINT fk_lojas_cidades
        FOREIGN KEY (cidade_id)
        REFERENCES cidades(codigo_ibge)
) ENGINE = InnoDB;

-- Tabela de anúncios
CREATE TABLE anuncios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo_anunciante ENUM('pessoa', 'loja')
        NOT NULL DEFAULT 'pessoa',
    usuario_id INT UNSIGNED NOT NULL,
    loja_id INT UNSIGNED NULL,
    cidade_id INT UNSIGNED NOT NULL,
    contato VARCHAR(30) NOT NULL,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_expiracao DATETIME NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    ano SMALLINT UNSIGNED NOT NULL,
    ano_fabricacao SMALLINT UNSIGNED NULL,
    ano_modelo SMALLINT UNSIGNED NULL,
    quilometragem INT UNSIGNED NULL,
    combustivel VARCHAR(40) NULL,
    cambio VARCHAR(40) NULL,
    fabricante VARCHAR(80) NULL,
    modelo VARCHAR(100) NULL,
    versao VARCHAR(120) NULL,
    opcionais TEXT NULL,
    preco DECIMAL(12, 2) NOT NULL,
    cor VARCHAR(50) NOT NULL,
    descricao TEXT NOT NULL,
    defeitos TEXT NULL,
    debitos_pendentes TEXT NULL,
    situacao_documentacao VARCHAR(100) NOT NULL,
    status ENUM('ativo', 'pendente', 'expirado')
        NOT NULL DEFAULT 'ativo',
    deleted_at DATETIME NULL,
    renovacao_notificada_em DATETIME NULL,
    renovacao_recusada_em DATETIME NULL,
    motivo_indisponibilidade ENUM('exclusao_vendedor', 'exclusao_loja', 'moderacao', 'vendido', 'exclusao_definitiva')
        NULL DEFAULT NULL,
    anuncio_origem_id INT UNSIGNED NULL DEFAULT NULL,

    INDEX idx_anuncios_historico (usuario_id, tipo_anunciante, loja_id, deleted_at, data_expiracao),
    INDEX idx_anuncios_busca (status, deleted_at, cidade_id),
    INDEX idx_anuncios_expiracao (status, data_expiracao),
    INDEX idx_anuncios_usuario (usuario_id),

    CONSTRAINT fk_anuncio_origem
        FOREIGN KEY (anuncio_origem_id)
        REFERENCES anuncios(id)
        ON DELETE SET NULL,

    CONSTRAINT fk_anuncios_usuarios
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id),

    CONSTRAINT fk_anuncios_lojas
        FOREIGN KEY (loja_id)
        REFERENCES lojas(id),

    CONSTRAINT fk_anuncios_cidades
        FOREIGN KEY (cidade_id)
        REFERENCES cidades(codigo_ibge)
) ENGINE = InnoDB;

-- Tabela de mídias
CREATE TABLE midias (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    anuncio_id INT UNSIGNED NOT NULL,
    tipo ENUM('foto', 'video') NOT NULL,
    caminho_arquivo VARCHAR(500) NOT NULL,
    ordem INT UNSIGNED NOT NULL DEFAULT 1,

    INDEX idx_midias_anuncio_ordem (anuncio_id, ordem),

    CONSTRAINT fk_midias_anuncios
        FOREIGN KEY (anuncio_id)
        REFERENCES anuncios(id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- Tabela de perguntas
CREATE TABLE perguntas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    anuncio_id INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    pergunta TEXT NOT NULL,
    resposta TEXT NULL,
    data_pergunta TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_resposta DATETIME NULL,

    INDEX idx_perguntas_anuncio (anuncio_id),

    CONSTRAINT fk_perguntas_anuncios
        FOREIGN KEY (anuncio_id)
        REFERENCES anuncios(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_perguntas_usuarios
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- Tabela de favoritos
CREATE TABLE favoritos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    anuncio_id INT UNSIGNED NOT NULL,
    data_adicao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_favoritos_usuarios
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_favoritos_anuncios
        FOREIGN KEY (anuncio_id)
        REFERENCES anuncios(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_favorito_usuario_anuncio
        UNIQUE (usuario_id, anuncio_id)
) ENGINE = InnoDB;

-- Tabela de recuperação de senha
CREATE TABLE tokens_recuperacao_senha (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    token_hash VARCHAR(255) NOT NULL UNIQUE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_expiracao DATETIME NOT NULL,
    usado BOOLEAN NOT NULL DEFAULT FALSE,

    CONSTRAINT fk_recuperacao_usuarios
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- Registro de contatos pelo WhatsApp
CREATE TABLE anuncio_contatos_whatsapp (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    anuncio_id INT UNSIGNED NOT NULL,
    ator CHAR(64) NOT NULL,
    dia DATE NOT NULL,
    resposta_comprador TINYINT UNSIGNED NULL,
    registrado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (anuncio_id, ator, dia),
    INDEX (ator, anuncio_id),
    INDEX (dia, ator),
    FOREIGN KEY (anuncio_id) REFERENCES anuncios(id) ON DELETE CASCADE
) ENGINE = InnoDB;

-- Respostas sobre venda
CREATE TABLE anuncio_respostas_venda (
    anuncio_id INT UNSIGNED NOT NULL PRIMARY KEY,
    vendido TINYINT UNSIGNED NOT NULL,
    dia_resposta DATE NOT NULL,
    INDEX (vendido, dia_resposta),
    FOREIGN KEY (anuncio_id) REFERENCES anuncios(id) ON DELETE CASCADE
) ENGINE = InnoDB;

-- Visualizacoes dos anuncios
CREATE TABLE anuncio_visualizacoes (
    anuncio_id INT UNSIGNED NOT NULL,
    ator CHAR(64) NOT NULL,
    dia DATE NOT NULL,
    PRIMARY KEY (anuncio_id, ator, dia),
    INDEX (dia),
    FOREIGN KEY (anuncio_id) REFERENCES anuncios(id) ON DELETE CASCADE
) ENGINE = InnoDB;
