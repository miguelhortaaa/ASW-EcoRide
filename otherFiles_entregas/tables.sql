CREATE TABLE Utilizadores (
    id int(11) PRIMARY KEY AUTO_INCREMENT,
    nome VARCHAR(255) NOT NULL,
    num_tel VARCHAR(20) UNIQUE NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    passwd VARCHAR(255) NOT NULL,
    NIF VARCHAR(20) UNIQUE NOT NULL,
    foto MEDIUMBLOB
);

CREATE TABLE Viagem (
    id INT(11) NOT NULL PRIMARY KEY,
    origem VARCHAR(255) NOT NULL,
    origem_latitude DECIMAL(9,6) NOT NULL,
    origem_longitude DECIMAL(9,6) NOT NULL,
    destino VARCHAR(255) NOT NULL,
    destino_latitude DECIMAL(9,6) NOT NULL,
    destino_longitude DECIMAL(9,6) NOT NULL,
    data_partida DATE NOT NULL,
    hora TIME NOT NULL,
    duracao TIME DEFAULT NULL,
    preco DECIMAL(10,2) NOT NULL,
    avaliacao FLOAT DEFAULT NULL,
    comentarios TEXT,
    estado ENUM('concluido', 'cancelado', 'a_decorrer', 'para_decorrer') NOT NULL DEFAULT 'para_decorrer',
    condutor_id INT(11) NOT NULL,
    veiculo_id INT(11) NOT NULL,
    flag_suspeita tinyint(1) DEFAULT 0,
    INDEX condutor_id_idx (condutor_id),
    INDEX veiculo_id_idx (veiculo_id),
    CONSTRAINT Viagem_ibfk_1 FOREIGN KEY (condutor_id) REFERENCES Condutor(id) ON DELETE CASCADE,
    CONSTRAINT Viagem_ibfk_2 FOREIGN KEY (veiculo_id) REFERENCES Veiculo(id) ON DELETE CASCADE
);


CREATE TABLE Reserva (
    passageiro_id INT(11) NOT NULL,
    viagem_id INT(11) NOT NULL,
    lugar_acento INT(11) NOT NULL,
    PRIMARY KEY (passageiro_id, viagem_id),
    INDEX viagem_id_idx (viagem_id),
    CONSTRAINT Reserva_ibfk_1 FOREIGN KEY (passageiro_id) REFERENCES Passageiro(id) ON DELETE CASCADE,
    CONSTRAINT Reserva_ibfk_2 FOREIGN KEY (viagem_id) REFERENCES Viagem(id) ON DELETE CASCADE
);

CREATE TABLE Mensagem (
    id INT(11) NOT NULL,
    dma DATE NOT NULL,
    hora TIME NOT NULL,
    conteudo TEXT NOT NULL,
    remetente_id INT(11) NOT NULL,
    destinatario_id INT(11) NOT NULL,
    PRIMARY KEY (id),
    INDEX remetente_id_idx (remetente_id),
    INDEX destinatario_id_idx (destinatario_id),
    CONSTRAINT Mensagem_ibfk_1 FOREIGN KEY (remetente_id) REFERENCES Utilizador(id) ON DELETE CASCADE,
    CONSTRAINT Mensagem_ibfk_2 FOREIGN KEY (destinatario_id) REFERENCES Utilizador(id) ON DELETE CASCADE
);


CREATE TABLE Condutor (
    id int(11) NOT NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `Condutor_ibfk_1` FOREIGN KEY (`id`) REFERENCES `Utilizador` (`id`) ON DELETE CASCADE
);

CREATE TABLE Passageiro(
    id int(11) NOT NULL,
    PRIMARY KEY (`id`),
    CONSTRAINT `Passageiro_ibfk_1` FOREIGN KEY (`id`) REFERENCES `Utilizador` (`id`) ON DELETE CASCADE
);

CREATE TABLE Veiculo(
    id int(11) NOT NULL,
    matricula varchar(20) NOT NULL,
    marca varchar(50) NOT NULL,
    modelo varchar(50) NOT NULL,
    num_lugares int(11) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `matricula` (`matricula`)
);