create database GestaoGame;
use GestaoGame;
CREATE TABLE IF NOT EXISTS usuarios (
    usuario_id    INT AUTO_INCREMENT PRIMARY KEY,
    nome_usuario  VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    senha         VARCHAR(255) NOT NULL,
    xp_acumulado  INT DEFAULT 0,
    criado_em     DATETIME DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS projetos (
    projeto_id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id         INT NOT NULL,
    nome_projeto       VARCHAR(100) NOT NULL,
    descricao_projeto  TEXT,
    xp_atual_projeto   INT DEFAULT 0,
    xp_meta_projeto    INT DEFAULT 1000,
    criado_em          DATETIME DEFAULT NOW(),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS tarefas (
    tarefa_id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id        INT NOT NULL,
    projeto_id        INT NULL,
    titulo_tarefa     VARCHAR(150) NOT NULL,
    descricao_tarefa  TEXT,
    status_tarefa     ENUM('a_fazer','em_progresso','revisao','concluido') DEFAULT 'a_fazer',
    prioridade_tarefa ENUM('baixa','media','alta') DEFAULT 'media',
    xp_valor_tarefa   INT DEFAULT 0,
    prazo             DATE NULL DEFAULT NULL,
    criado_em         DATETIME DEFAULT NOW(),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE CASCADE,
    FOREIGN KEY (projeto_id) REFERENCES projetos(projeto_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS recompensas (
    recompensa_id        INT AUTO_INCREMENT PRIMARY KEY,
    projeto_id           INT NOT NULL,
    titulo_recompensa    VARCHAR(100) NOT NULL,
    descricao_recompensa TEXT,
    xp_necessario        INT NOT NULL DEFAULT 0,
    FOREIGN KEY (projeto_id) REFERENCES projetos(projeto_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS log_atividades (
    log_id        INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id    INT NOT NULL,
    tarefa_id     INT NULL,
    descricao_log VARCHAR(255) NOT NULL,
    criado_em     DATETIME DEFAULT NOW(),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE CASCADE,
    FOREIGN KEY (tarefa_id) REFERENCES tarefas(tarefa_id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS membros_projeto (
    membro_projeto_id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id        INT NOT NULL,
    projeto_id        INT NOT NULL,
    cargo_membro      VARCHAR(100) DEFAULT 'Membro',
    FOREIGN KEY (usuario_id) REFERENCES usuarios(usuario_id) ON DELETE CASCADE,
    FOREIGN KEY (projeto_id) REFERENCES projetos(projeto_id) ON DELETE CASCADE
);