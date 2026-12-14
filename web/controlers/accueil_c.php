<?php
session_start();
require '../connexionPDO.php';

// Redirige vers la connexion si l'utilisateur n'est pas authentifié
if (empty($_SESSION['uti_id'])) {
    header('Location: login.html');
    exit;
}

$userId    = (int) $_SESSION['uti_id'];
$pseudo    = $_SESSION['uti_pseudo'] ?? '';
$prenom    = $_SESSION['uti_prenom'] ?? '';
$recherche = trim($_GET['q'] ?? '');

// 1. Mes sorties (via la table participer)
$sqlMes = '
    SELECT
        s.sor_id,
        s.sor_nom,
        s.sor_description,
        s.sor_date,
        l.lieu_nom,
        v.ville_nom,
        t.type_libelle,
        e.etat_libelle
    FROM sortie s
    INNER JOIN participer p ON p.par_sor_id = s.sor_id
    LEFT JOIN lieu l ON l.lieu_id = s.sor_lieu_id
    LEFT JOIN ville v ON v.ville_id = l.lieu_ville_id
    LEFT JOIN type_activite t ON t.type_id = s.sor_type_id
    LEFT JOIN etat e ON e.etat_id = s.sor_etat_id
    WHERE p.par_uti_id = :user_id
';

$paramsMes = ['user_id' => $userId];
if ($recherche !== '') {
    $sqlMes .= ' AND (s.sor_nom LIKE :q OR s.sor_description LIKE :q OR v.ville_nom LIKE :q)';
    $paramsMes['q'] = '%' . $recherche . '%';
}
$sqlMes .= ' ORDER BY s.sor_date ASC';

$stmtMes = $pdo->prepare($sqlMes);
$stmtMes->execute($paramsMes);
$mesSorties = $stmtMes->fetchAll();

// 2. Autres sorties (auxquelles l'utilisateur ne participe pas encore)
$sqlAutres = '
    SELECT
        s.sor_id,
        s.sor_nom,
        s.sor_description,
        s.sor_date,
        l.lieu_nom,
        v.ville_nom,
        t.type_libelle,
        e.etat_libelle
    FROM sortie s
    LEFT JOIN lieu l ON l.lieu_id = s.sor_lieu_id
    LEFT JOIN ville v ON v.ville_id = l.lieu_ville_id
    LEFT JOIN type_activite t ON t.type_id = s.sor_type_id
    LEFT JOIN etat e ON e.etat_id = s.sor_etat_id
    WHERE s.sor_id NOT IN (
        SELECT par_sor_id FROM participer WHERE par_uti_id = :user_id
    )
';

$paramsAutres = ['user_id' => $userId];
if ($recherche !== '') {
    $sqlAutres .= ' AND (s.sor_nom LIKE :q OR s.sor_description LIKE :q OR v.ville_nom LIKE :q)';
    $paramsAutres['q'] = '%' . $recherche . '%';
}
$sqlAutres .= ' ORDER BY s.sor_date ASC';

$stmtAutres = $pdo->prepare($sqlAutres);
$stmtAutres->execute($paramsAutres);
$autresSorties = $stmtAutres->fetchAll();

// Choix d'image selon le type d'activité
function imageActivite(?string $typeLibelle): string
{
    $type = mb_strtolower(trim((string) $typeLibelle));
    if (str_contains($type, 'basket') || str_contains($type, 'sport')) {
        return '../pictures/basket.png';
    }
    return '../pictures/bar.png';
}
?>
