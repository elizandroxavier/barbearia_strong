-- ============================================================
--  SISTEMA DE AGENDAMENTO - BARBEARIA NOIR
--  Banco de Dados MySQL
-- ============================================================

CREATE DATABASE IF NOT EXISTS barbearia_noir CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barbearia_noir;

-- ============================================================
--  TABELA: usuarios
--  Armazena clientes e administradores
-- ============================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    telefone    VARCHAR(20)   NOT NULL,
    senha       VARCHAR(255)  NOT NULL,
    tipo        ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
    criado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABELA: profissionais
--  Barbeiros/profissionais disponíveis
-- ============================================================
CREATE TABLE IF NOT EXISTS profissionais (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100)  NOT NULL,
    especialidade VARCHAR(150) NOT NULL,
    foto        VARCHAR(255)  DEFAULT NULL,
    ativo       TINYINT(1)    NOT NULL DEFAULT 1,
    criado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABELA: servicos
--  Catálogo de serviços oferecidos
-- ============================================================
CREATE TABLE IF NOT EXISTS servicos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    nome        VARCHAR(100)  NOT NULL,
    descricao   TEXT,
    preco       DECIMAL(8,2)  NOT NULL,
    duracao_min INT           NOT NULL COMMENT 'Duração em minutos',
    ativo       TINYINT(1)    NOT NULL DEFAULT 1,
    criado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  TABELA: agendamentos
--  Coração do sistema - registra cada agendamento
-- ============================================================
CREATE TABLE IF NOT EXISTS agendamentos (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT           NOT NULL,
    profissional_id INT           NOT NULL,
    servico_id      INT           NOT NULL,
    data_hora       DATETIME      NOT NULL,
    status          ENUM('pendente','confirmado','concluido','cancelado') NOT NULL DEFAULT 'pendente',
    observacoes     TEXT,
    criado_em       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    atualizado_em   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (usuario_id)      REFERENCES usuarios(id)      ON DELETE CASCADE,
    FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE,
    FOREIGN KEY (servico_id)      REFERENCES servicos(id)      ON DELETE CASCADE,

    -- Garante que um profissional não tenha dois agendamentos no mesmo horário
    UNIQUE KEY uq_profissional_horario (profissional_id, data_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
--  DADOS INICIAIS
-- ============================================================

-- Admin padrão (senha: admin123)
INSERT INTO usuarios (nome, email, telefone, senha, tipo) VALUES
('Administrador', 'admin@barbearia.com', '(11) 99999-0000',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Clientes de exemplo (senha: 123456)
INSERT INTO usuarios (nome, email, telefone, senha, tipo) VALUES
('Carlos Mendes',  'carlos@email.com',  '(11) 98765-4321', '$2y$10$TKh8H1.PyfkEjN9gW3eOJuqtSMgFQrMpfKDgJTkU8OYJhqHR9YKAC', 'cliente'),
('Bruno Santos',   'bruno@email.com',   '(11) 91234-5678', '$2y$10$TKh8H1.PyfkEjN9gW3eOJuqtSMgFQrMpfKDgJTkU8OYJhqHR9YKAC', 'cliente'),
('Diego Oliveira', 'diego@email.com',   '(11) 94567-8901', '$2y$10$TKh8H1.PyfkEjN9gW3eOJuqtSMgFQrMpfKDgJTkU8OYJhqHR9YKAC', 'cliente');

-- Profissionais
INSERT INTO profissionais (nome, especialidade) VALUES
('Rafael Costa',   'Corte Clássico & Barba'),
('Marcos Vieira',  'Corte Moderno & Degradê'),
('André Lima',     'Tratamentos & Coloração');

-- Serviços
INSERT INTO servicos (nome, descricao, preco, duracao_min) VALUES
('Corte Clássico',      'Corte tradicional com acabamento perfeito',              35.00, 30),
('Corte + Barba',       'Corte completo com barba modelada e hidratada',          55.00, 50),
('Degradê Moderno',     'Fade ou undercut com técnicas contemporâneas',           45.00, 40),
('Barba Completa',      'Modelagem, hidratação e acabamento de barba',            30.00, 25),
('Sobrancelha',         'Design e modelagem de sobrancelhas masculinas',          20.00, 15),
('Pacote Premium',      'Corte + Barba + Sobrancelha + Hidratação capilar',      90.00, 90);

-- Agendamentos de exemplo
INSERT INTO agendamentos (usuario_id, profissional_id, servico_id, data_hora, status) VALUES
(2, 1, 2, DATE_FORMAT(NOW() + INTERVAL 1 DAY, '%Y-%m-%d 09:00:00'), 'confirmado'),
(3, 2, 3, DATE_FORMAT(NOW() + INTERVAL 1 DAY, '%Y-%m-%d 10:00:00'), 'pendente'),
(4, 1, 1, DATE_FORMAT(NOW() + INTERVAL 2 DAY, '%Y-%m-%d 14:00:00'), 'confirmado'),
(2, 3, 6, DATE_FORMAT(NOW() + INTERVAL 3 DAY, '%Y-%m-%d 11:00:00'), 'pendente');
