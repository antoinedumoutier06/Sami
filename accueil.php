<?php
session_start();
require 'db.php';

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
        return 'images/basket.png';
    }
    return 'images/bar.png';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - SAMI</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <header>
        <nav class="navbar">
            <div class="nav-left">
                <a href="accueil.php">
                    <img src="images/0000.png" alt="Logo" class="u-logo-image u-logo-image-1">
                </a>
            </div>

            <form class="search-box" method="GET" action="accueil.php">
                <button type="submit"><img src="images/loupe-arrondie.png" alt="Rechercher" class="u-image1"></button>
                <input
                    type="text"
                    name="q"
                    value="<?= htmlspecialchars($recherche, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="Rechercher une sortie..."
                >
            </form>

            <ul class="nav-links">
                <li class="dropdown">
                    <a href="#" class="dropbtn">Sorties ▾</a>
                    <ul class="dropdown-content">
                        <li><a href="#mes-sorties">Mes sorties</a></li>
                        <li><a href="#autres-sorties">Autres sorties</a></li>
                        <li><a href="accueil.php">Toutes les sorties</a></li>
                    </ul>
                </li>
                <li>
                    <a href="#" class="icon-link">
                        <img src="images/enveloppe.png" alt="Messages" class="u-image1">
                    </a>
                </li>
                <li>
                    <a href="profil.php" class="profile-link" aria-label="Mon profil">
                        <img src="images/profil.jpg" alt="Photo de profil" class="profile-icon">
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <section>
        <main class="accueil">
            <h2>
                Accueil
                <?php if ($prenom !== '' || $pseudo !== ''): ?>
                    — <?= htmlspecialchars($prenom !== '' ? $prenom : $pseudo, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
            </h2>
            <a href="creer.php">Créer une sortie +</a>

            <section id="mes-sorties">
                <h2>Mes sorties</h2>
                <div class="liste-sorties">
                    <?php if (empty($mesSorties)): ?>
                        <p>Aucune sortie prévue pour le moment.</p>
                    <?php else: ?>
                        <?php foreach ($mesSorties as $sortie): ?>
                            <article>
                                <a href="sortie.php?id=<?= (int) $sortie['sor_id'] ?>" class="carte-lien">
                                    <img
                                        src="<?= htmlspecialchars(imageActivite($sortie['type_libelle']), ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($sortie['sor_nom'] ?? 'Sortie', ENT_QUOTES, 'UTF-8') ?>"
                                        class="u-logo-image u-logo-image-1"
                                    >
                                    <h3><?= htmlspecialchars($sortie['sor_nom'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><?= htmlspecialchars($sortie['sor_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php if (!empty($sortie['sor_date']) || !empty($sortie['ville_nom'])): ?>
                                        <small>
                                            <?= htmlspecialchars($sortie['sor_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                            <?= !empty($sortie['ville_nom']) ? ' - ' . htmlspecialchars($sortie['ville_nom'], ENT_QUOTES, 'UTF-8') : '' ?>
                                        </small>
                                    <?php endif; ?>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

            <section id="autres-sorties">
                <h2>Autres sorties</h2>
                <div class="liste-sorties">
                    <?php if (empty($autresSorties)): ?>
                        <p>Aucune autre sortie disponible pour le moment.</p>
                    <?php else: ?>
                        <?php foreach ($autresSorties as $sortie): ?>
                            <article>
                                <a href="sortie.php?id=<?= (int) $sortie['sor_id'] ?>" class="carte-lien">
                                    <img
                                        src="<?= htmlspecialchars(imageActivite($sortie['type_libelle']), ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($sortie['sor_nom'] ?? 'Sortie', ENT_QUOTES, 'UTF-8') ?>"
                                        class="u-logo-image u-logo-image-1"
                                    >
                                    <h3><?= htmlspecialchars($sortie['sor_nom'] ?? '', ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p><?= htmlspecialchars($sortie['sor_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php if (!empty($sortie['sor_date']) || !empty($sortie['ville_nom'])): ?>
                                        <small>
                                            <?= htmlspecialchars($sortie['sor_date'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                            <?= !empty($sortie['ville_nom']) ? ' - ' . htmlspecialchars($sortie['ville_nom'], ENT_QUOTES, 'UTF-8') : '' ?>
                                        </small>
                                    <?php endif; ?>
                                </a>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </section>

    <script>
      document.querySelectorAll(".liste-sorties").forEach(function(liste) {
        liste.addEventListener("wheel", function(event) {
          if (
            event.ctrlKey ||
            Math.abs(event.deltaX) >= Math.abs(event.deltaY)
          ) {
            return;
          }

          const maximum = liste.scrollWidth - liste.clientWidth;

          if (
            maximum <= 0 ||
            (event.deltaY > 0 && liste.scrollLeft >= maximum - 1) ||
            (event.deltaY < 0 && liste.scrollLeft <= 0)
          ) {
            return;
          }

          event.preventDefault();

          let mouvement = event.deltaY;

          if (event.deltaMode === 1) {
            mouvement *= 16;
          } else if (event.deltaMode === 2) {
            mouvement *= liste.clientWidth;
          }

          liste.scrollLeft += mouvement;
        }, { passive: false });
      });
    </script>
</body>
</html>