CREATE DATABASE IF NOT EXISTS gestione_scuderia
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gestione_scuderia;

-- 1. Utenti (il proprietario della scuderia viene collegato in Scuderia)
CREATE TABLE Utente (
    id_utente INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    cognome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    n_telefono VARCHAR(30) NULL,                
    password_hash VARCHAR(255) NOT NULL,
    id_scuderia INT NULL,
    attivo TINYINT(1) NOT NULL DEFAULT 1,
    creato_il TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Scuderie (multi-tenant)
CREATE TABLE Scuderia (
    id_scuderia INT AUTO_INCREMENT PRIMARY KEY,
    nome_scuderia VARCHAR(150) NOT NULL,
    codice_invito VARCHAR(50) NOT NULL UNIQUE,
    proprietario_id INT NOT NULL,
    tariffa_base_box DECIMAL(8,2) NOT NULL DEFAULT 350.00,
    tariffa_giorno_paddock DECIMAL(8,2) NOT NULL DEFAULT 5.00,
    creato_il TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_scuderia_proprietario
        FOREIGN KEY (proprietario_id) REFERENCES Utente(id_utente)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Collega l'utente alla scuderia di appartenenza
ALTER TABLE Utente
    ADD CONSTRAINT fk_utente_scuderia
        FOREIGN KEY (id_scuderia) REFERENCES Scuderia(id_scuderia)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- 3. Ruoli e associazione multi-ruolo per utente
CREATE TABLE Ruolo (
    id_ruolo INT AUTO_INCREMENT PRIMARY KEY,
    nome_ruolo VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

INSERT INTO Ruolo (nome_ruolo) VALUES
    ('ProprietarioScuderia'),
    ('Istruttore'),
    ('Allievo'),
    ('ProprietarioPrivato');

CREATE TABLE UtenteRuolo (
    id_utente INT NOT NULL,
    id_ruolo INT NOT NULL,
    PRIMARY KEY (id_utente, id_ruolo),
    CONSTRAINT fk_utenteruolo_utente
        FOREIGN KEY (id_utente) REFERENCES Utente(id_utente)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_utenteruolo_ruolo
        FOREIGN KEY (id_ruolo) REFERENCES Ruolo(id_ruolo)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. Box
CREATE TABLE Box (
    id_box INT AUTO_INCREMENT PRIMARY KEY,
    id_scuderia INT NOT NULL,
    numero_box VARCHAR(20) NOT NULL,
    posizione VARCHAR(100) NULL,
    data_scadenza_pagamento DATE NULL,
    UNIQUE KEY uq_box_scuderia (id_scuderia, numero_box),
    CONSTRAINT fk_box_scuderia
        FOREIGN KEY (id_scuderia) REFERENCES Scuderia(id_scuderia)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 5. Cavalli
CREATE TABLE Cavallo (
    id_cavallo INT AUTO_INCREMENT PRIMARY KEY,
    id_scuderia INT NOT NULL,
    id_box INT NULL,
    proprietario_id INT NULL,
    nome VARCHAR(100) NOT NULL,
    razza VARCHAR(100) NULL,
    data_nascita DATE NULL,                     
    descrizione TEXT NULL,                      
    note_pasti TEXT NULL,
    gestione_movimento VARCHAR(255) NULL,
    creato_il TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cavallo_scuderia
        FOREIGN KEY (id_scuderia) REFERENCES Scuderia(id_scuderia)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cavallo_box
        FOREIGN KEY (id_box) REFERENCES Box(id_box)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_cavallo_proprietario
        FOREIGN KEY (proprietario_id) REFERENCES Utente(id_utente)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 6. Log giornalieri paddock per il calcolo mensile
CREATE TABLE MovimentiPaddock (
    id_movimento INT AUTO_INCREMENT PRIMARY KEY,
    id_cavallo INT NOT NULL,
    data_utilizzo DATE NOT NULL,
    note VARCHAR(255) NULL,
    UNIQUE KEY uq_paddock_giorno (id_cavallo, data_utilizzo),
    CONSTRAINT fk_paddock_cavallo
        FOREIGN KEY (id_cavallo) REFERENCES Cavallo(id_cavallo)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 7. Infrastrutture / strutture (campi, tondino, giostra)
CREATE TABLE Infrastruttura (
    id_infrastruttura INT AUTO_INCREMENT PRIMARY KEY,
    id_scuderia INT NOT NULL,
    nome VARCHAR(100) NOT NULL,
    tipo VARCHAR(50) NULL,
    tipo_fondo VARCHAR(50) NULL,               
    utilizzo VARCHAR(100) NULL,                 
    descrizione TEXT NULL,                      
    stato ENUM('libero','occupato') NOT NULL DEFAULT 'libero',  
    CONSTRAINT fk_infrastruttura_scuderia
        FOREIGN KEY (id_scuderia) REFERENCES Scuderia(id_scuderia)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 8. Prenotazione strutture (NUOVA: ER "prenotazione_struttura")
CREATE TABLE PrenotazioneStruttura (
    id_prenotazione INT AUTO_INCREMENT PRIMARY KEY,
    id_infrastruttura INT NOT NULL,
    id_utente INT NOT NULL,
    data_ora_prenotazione DATETIME NOT NULL,
    tempo_utilizzo INT NOT NULL DEFAULT 60,     
    descrizione VARCHAR(255) NULL,
    creato_il TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_prenotazione_struttura_data (id_infrastruttura, data_ora_prenotazione),
    CONSTRAINT fk_prenotazione_infrastruttura
        FOREIGN KEY (id_infrastruttura) REFERENCES Infrastruttura(id_infrastruttura)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_prenotazione_utente
        FOREIGN KEY (id_utente) REFERENCES Utente(id_utente)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 9. Calendario cavalli (MODIFICATO: ex ScadenzaSanitaria, ER "calendario_cavalli")
CREATE TABLE CalendarioCavallo (
    id_scadenza INT AUTO_INCREMENT PRIMARY KEY,
    id_cavallo INT NOT NULL,
    nome_evento VARCHAR(100) NOT NULL,          
    alternanza_giorni INT NULL,                 
    ultima_data DATE NULL,
    prossima_data DATE NOT NULL,
    descrizione TEXT NULL,                      
    stato VARCHAR(30) NOT NULL DEFAULT 'In programma',  
    INDEX idx_calendario_prossima (prossima_data),
    CONSTRAINT fk_calendario_cavallo
        FOREIGN KEY (id_cavallo) REFERENCES Cavallo(id_cavallo)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 10. Lezioni e iscrizioni
CREATE TABLE Lezione (
    id_lezione INT AUTO_INCREMENT PRIMARY KEY,
    id_scuderia INT NOT NULL,
    istruttore_id INT NULL,
    id_infrastruttura INT NULL,
    data_ora DATETIME NOT NULL,
    luogo VARCHAR(100) NULL,
    descrizione VARCHAR(255) NULL,
    CONSTRAINT fk_lezione_scuderia
        FOREIGN KEY (id_scuderia) REFERENCES Scuderia(id_scuderia)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lezione_istruttore
        FOREIGN KEY (istruttore_id) REFERENCES Utente(id_utente)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_lezione_infrastruttura
        FOREIGN KEY (id_infrastruttura) REFERENCES Infrastruttura(id_infrastruttura)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE LezioneUtente (
    id_lezione INT NOT NULL,
    id_utente INT NOT NULL,
    PRIMARY KEY (id_lezione, id_utente),
    CONSTRAINT fk_lezioneutente_lezione
        FOREIGN KEY (id_lezione) REFERENCES Lezione(id_lezione)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_lezioneutente_utente
        FOREIGN KEY (id_utente) REFERENCES Utente(id_utente)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 11. Gare ed eventi sociali
CREATE TABLE Gara (
    id_gara INT AUTO_INCREMENT PRIMARY KEY,
    id_scuderia INT NOT NULL,
    titolo VARCHAR(150) NOT NULL,
    tipo VARCHAR(50) NOT NULL DEFAULT 'Gara',
    data_gara DATE NOT NULL,
    luogo VARCHAR(150) NULL,
    CONSTRAINT fk_gara_scuderia
        FOREIGN KEY (id_scuderia) REFERENCES Scuderia(id_scuderia)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;
