DROP DATABASE IF EXISTS sami;
CREATE DATABASE sami;
USE sami;


CREATE TABLE ville (
    ville_id INTEGER PRIMARY KEY AUTO_INCREMENT,
    ville_code_postal CHAR(5),
    ville_nom VARCHAR(30)
);


CREATE TABLE lieu (
    lieu_id INTEGER PRIMARY KEY AUTO_INCREMENT,
    lieu_nom VARCHAR(50),
    lieu_ville_id INTEGER REFERENCES ville (ville_id)
);


CREATE TABLE type_activite (
    type_id INTEGER PRIMARY KEY AUTO_INCREMENT,
    type_libelle VARCHAR(50)
);


CREATE TABLE etat (
    etat_id INTEGER PRIMARY KEY AUTO_INCREMENT,
    etat_libelle VARCHAR(30)
);


CREATE TABLE utilisateur (
    uti_id INTEGER PRIMARY KEY AUTO_INCREMENT,
    uti_mdp VARCHAR(30),
    uti_pseudo VARCHAR(30),
    uti_nom VARCHAR(30),
    uti_prenom VARCHAR(30),
    uti_email VARCHAR(50)
);

CREATE TABLE sortie (
    sor_id INTEGER PRIMARY KEY AUTO_INCREMENT,
    sor_nom VARCHAR(50),
    sor_description VARCHAR(300),
    sor_date DATE,
    sor_id_createur INTEGER REFERENCES utilisateur (uti_id),
    sor_lieu_id INTEGER REFERENCES lieu (lieu_id),
    sor_type_id INTEGER REFERENCES type_activite (type_id),
    sor_etat_id INTEGER REFERENCES etat (etat_id)
);

CREATE TABLE profil (
    pro_id INTEGER PRIMARY KEY AUTO_INCREMENT,
    pro_libelle VARCHAR(30)
);

CREATE TABLE authentifier (
    auth_uti_id INTEGER REFERENCES utilisateur (uti_id),
    auth_pro_id INTEGER REFERENCES profil (pro_id),
    auth_date_creation DATE,
    PRIMARY KEY (auth_uti_id, auth_pro_id)
);

CREATE TABLE participer (
    par_uti_id INTEGER REFERENCES utilisateur (uti_id),
    par_sor_id INTEGER REFERENCES sortie (sor_id),
    par_date_ajout DATE,
    PRIMARY KEY (par_uti_id, par_sor_id)
);


CREATE USER IF NOT EXISTS 'gestion'@'localhost' IDENTIFIED BY 'Sami06%';

GRANT SELECT, INSERT, UPDATE, DELETE ON sami.* TO 'gestion'@'localhost';

FLUSH PRIVILEGES;

CREATE USER IF NOT EXISTS 'gestion'@'%' IDENTIFIED BY 'Sami06%';

GRANT SELECT, INSERT, UPDATE, DELETE ON sami.* TO 'gestion'@'%';

FLUSH PRIVILEGES;

