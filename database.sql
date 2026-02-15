-- Create database
CREATE DATABASE IF NOT EXISTS todo_list;
USE todo_list;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(100) UNIQUE NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Projects table
CREATE TABLE projets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(200) NOT NULL,
    couleur VARCHAR(7) DEFAULT '#007bff'
);

-- Tasks table
CREATE TABLE taches (
    id INT PRIMARY KEY AUTO_INCREMENT,
    projet_id INT,
    titre VARCHAR(300) NOT NULL,
    description TEXT,
    priorite ENUM('basse', 'normale', 'haute') DEFAULT 'normale',
    statut ENUM('a_faire', 'en_cours', 'termine') DEFAULT 'a_faire',
    date_echeance DATE,
    ordre INT DEFAULT 0,
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (projet_id) REFERENCES projets(id) ON DELETE CASCADE
);

-- Tags table
CREATE TABLE etiquettes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(50) NOT NULL,
    couleur VARCHAR(7) DEFAULT '#6c757d'
);

-- Task-Tag association table
CREATE TABLE taches_etiquettes (
    tache_id INT,
    etiquette_id INT,
    PRIMARY KEY (tache_id, etiquette_id),
    FOREIGN KEY (tache_id) REFERENCES taches(id) ON DELETE CASCADE,
    FOREIGN KEY (etiquette_id) REFERENCES etiquettes(id) ON DELETE CASCADE
);

-- Task history table
CREATE TABLE taches_historique (
    id INT PRIMARY KEY AUTO_INCREMENT,
    tache_id INT NOT NULL,
    action VARCHAR(255) NOT NULL,
    ancienne_valeur TEXT,
    nouvelle_valeur TEXT,
    date_action TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tache_id) REFERENCES taches(id) ON DELETE CASCADE
);
