<?php

//Charge et execute le code php de connexion a la BDD (__DIR__ renvoie le chemin complet du fichier actuel)
// le script s'arrête si le fichier n'existe pas ou si il y a une erreur grâce a require
require_once __DIR__ . '/../connexion.php';

function rechercheSorties(mysqli $mysqli, string $recherche = ''): array
{
    if ($recherche !== '') {
        $stmt = $mysqli->prepare('SELECT * FROM sortie WHERE nom LIKE ?');
        $like = '%' . $recherche . '%';
        $stmt->bind_param('s', $like);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
        $stmt->close();
        return $rows;
    }

    $result = $mysqli->query('SELECT id, nom, email FROM utilisateurs');
    if (!$result) {
        return [];
    }

    $rows = $result->fetch_all(MYSQLI_ASSOC);
    $result->free();
    return $rows;
}