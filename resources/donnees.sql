USE sami;

-- 1. Villes
INSERT INTO ville (ville_id, ville_code_postal, ville_nom) VALUES
(1, '06000', 'Nice'),
(2, '06400', 'Cannes'),
(3, '06600', 'Antibes'),
(4, '69001', 'Lyon'),
(5, '75011', 'Paris');

-- 2. Lieux
INSERT INTO lieu (lieu_id, lieu_nom, lieu_ville_id) VALUES
(1, 'Le Wayne\'s Bar', 1),
(2, 'Terrain Basket Promenade du Paillon', 1),
(3, 'Le Pub du Port', 2),
(4, 'Complexe Sportif Saint-Claude', 3),
(5, 'Bar Le Sucre', 4),
(6, 'Playground Duperré', 5);

-- 3. Types d'activité
INSERT INTO type_activite (type_id, type_libelle) VALUES
(1, 'Bar & Soirée'),
(2, 'Basket & Sport'),
(3, 'Restaurant'),
(4, 'Concert & Musique'),
(5, 'Balade & Détente');

-- 4. États
INSERT INTO etat (etat_id, etat_libelle) VALUES
(1, 'Ouverte'),
(2, 'Complète'),
(3, 'Annulée'),
(4, 'Terminée');

-- 5. Profils
INSERT INTO profil (pro_id, pro_libelle) VALUES
(1, 'Administrateur'),
(2, 'Organisateur'),
(3, 'Participant');

-- 6. Utilisateurs (uti_id = 1 correspond à l'utilisateur test par défaut dans accueil.php)
INSERT INTO utilisateur (uti_id, uti_mdp, uti_pseudo, uti_nom, uti_prenom, uti_email) VALUES
(1, 'Sami06%', 'sami06', 'Benali', 'Sami', 'sami@exemple.fr'),
(2, 'Azerty123!', 'claire_n', 'Moreau', 'Claire', 'claire.moreau@exemple.fr'),
(3, 'Azerty123!', 'lucas_b', 'Roux', 'Lucas', 'lucas.roux@exemple.fr'),
(4, 'Azerty123!', 'ines_m', 'Laurent', 'Inès', 'ines.laurent@exemple.fr'),
(5, 'Azerty123!', 'tom_c', 'Girard', 'Tom', 'tom.girard@exemple.fr');

-- 7. Authentifier (attribution des profils aux utilisateurs)
INSERT INTO authentifier (auth_uti_id, auth_pro_id, auth_date_creation) VALUES
(1, 1, '2026-09-01'),
(1, 2, '2026-09-01'),
(2, 2, '2026-09-10'),
(3, 3, '2026-09-15'),
(4, 2, '2026-10-02'),
(5, 3, '2026-10-12');

-- 8. Sorties
INSERT INTO sortie (sor_id, sor_nom, sor_description, sor_date, sor_lieu_id, sor_type_id, sor_etat_id) VALUES
(1, 'Soirée tapas & musique live', 'Verre entre amis dans le Vieux-Nice avec concert acoustique.', '2026-12-18', 1, 1, 1),
(2, 'Match 3v3 Basket', 'Session basket détendue en fin d\'après-midi, tous niveaux bienvenus.', '2026-12-20', 2, 2, 1),
(3, 'Afterwork au port', 'Rencontre autour d\'un verre face aux bateaux à Cannes.', '2026-12-22', 3, 1, 1),
(4, 'Tournoi Basket indoor', 'Petit tournoi amical en salle avec équipes tirées au sort.', '2026-12-27', 4, 2, 1),
(5, 'Apéro rooftop Lyon', 'Soirée chill avec vue sur la Saône et playlist électro.', '2027-01-05', 5, 1, 1),
(6, 'Session streetball Duperré', 'Matchs rapides sur le terrain coloré du 9e arrondissement.', '2027-01-09', 6, 2, 2),
(7, 'Dîner de fin d\'année', 'Repas convivial pour fêter la fin des examens.', '2026-12-30', 1, 3, 1);

-- 9. Participations (les sorties de uti_id = 1 apparaîtront dans "Mes sorties", les autres dans "Autres sorties")
INSERT INTO participer (par_uti_id, par_sor_id, par_date_ajout) VALUES
(1, 1, '2026-12-10'),
(1, 2, '2026-12-11'),
(1, 7, '2026-12-12'),
(2, 1, '2026-12-11'),
(2, 3, '2026-12-12'),
(3, 2, '2026-12-12'),
(3, 4, '2026-12-13'),
(4, 5, '2026-12-13'),
(5, 6, '2026-12-14');
