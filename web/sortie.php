<?php
session_start();

if (empty($_SESSION['uti_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$userId   = (int) $_SESSION['uti_id'];
$sortieId = (int) ($_GET['id'] ?? 0);

if ($sortieId <= 0) {
    header('Location: accueil.php');
    exit;
}

$erreur  = '';
$message = '';

// Traitement du bouton Rejoindre / Quitter la sortie
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'rejoindre') {
        $stmtJoin = $pdo->prepare('
            INSERT IGNORE INTO participer (par_uti_id, par_sor_id, par_date_ajout)
            VALUES (:uti_id, :sor_id, CURDATE())
        ');
        $stmtJoin->execute([
            'uti_id' => $userId,
            'sor_id' => $sortieId,
        ]);
        $message = 'Vous participez désormais à cette sortie.';
    } elseif ($action === 'quitter') {
        $stmtLeave = $pdo->prepare('
            DELETE FROM participer
            WHERE par_uti_id = :uti_id AND par_sor_id = :sor_id
        ');
        $stmtLeave->execute([
            'uti_id' => $userId,
            'sor_id' => $sortieId,
        ]);
        $message = 'Vous vous êtes désinscrit de cette sortie.';
    }
}

// Récupération des détails de la sortie et de l'organisateur
$stmtSortie = $pdo->prepare('
    SELECT
        s.sor_id,
        s.sor_nom,
        s.sor_description,
        s.sor_date,
        s.sor_id_createur,
        l.lieu_nom,
        v.ville_nom,
        v.ville_code_postal,
        t.type_libelle,
        e.etat_libelle,
        u.uti_prenom AS createur_prenom,
        u.uti_nom AS createur_nom,
        u.uti_pseudo AS createur_pseudo
    FROM sortie s
    LEFT JOIN lieu l ON l.lieu_id = s.sor_lieu_id
    LEFT JOIN ville v ON v.ville_id = l.lieu_ville_id
    LEFT JOIN type_activite t ON t.type_id = s.sor_type_id
    LEFT JOIN etat e ON e.etat_id = s.sor_etat_id
    LEFT JOIN utilisateur u ON u.uti_id = s.sor_id_createur
    WHERE s.sor_id = :id
    LIMIT 1
');
$stmtSortie->execute(['id' => $sortieId]);
$sortie = $stmtSortie->fetch();

if (!$sortie) {
    header('Location: accueil.php');
    exit;
}

// Récupération des participants
$stmtParticipants = $pdo->prepare('
    SELECT
        u.uti_id,
        u.uti_prenom,
        u.uti_nom,
        u.uti_pseudo,
        p.par_date_ajout
    FROM participer p
    INNER JOIN utilisateur u ON u.uti_id = p.par_uti_id
    WHERE p.par_sor_id = :sor_id
    ORDER BY p.par_date_ajout ASC, u.uti_prenom ASC
');
$stmtParticipants->execute(['sor_id' => $sortieId]);
$participants = $stmtParticipants->fetchAll();

$estInscrit = false;
foreach ($participants as $p) {
    if ((int) $p['uti_id'] === $userId) {
        $estInscrit = true;
        break;
    }
}

function initialesParticipant(array $p): string
{
    $prenom = trim((string) ($p['uti_prenom'] ?? ''));
    $nom    = trim((string) ($p['uti_nom'] ?? ''));
    $pseudo = trim((string) ($p['uti_pseudo'] ?? ''));

    $i1 = $prenom !== '' ? mb_substr($prenom, 0, 1) : ($pseudo !== '' ? mb_substr($pseudo, 0, 1) : '?');
    $i2 = $nom !== '' ? mb_substr($nom, 0, 1) : '';

    return mb_strtoupper($i1 . $i2, 'UTF-8');
}

function nomAfficheParticipant(array $p): string
{
    $prenom = trim((string) ($p['uti_prenom'] ?? ''));
    $nom    = trim((string) ($p['uti_nom'] ?? ''));
    $pseudo = trim((string) ($p['uti_pseudo'] ?? ''));

    $complet = trim($prenom . ' ' . $nom);
    return $complet !== '' ? $complet : $pseudo;
}

$organisateurNom = nomAfficheParticipant([
    'uti_prenom' => $sortie['createur_prenom'] ?? '',
    'uti_nom'    => $sortie['createur_nom'] ?? '',
    'uti_pseudo' => $sortie['createur_pseudo'] ?? '',
]);
if ($organisateurNom === '') {
    $organisateurNom = 'Organisateur inconnu';
}

$createurId = (int) ($sortie['sor_id_createur'] ?? 0);

$lieuComplet = trim(
    ($sortie['lieu_nom'] ?? '')
    . (!empty($sortie['ville_nom']) ? ', ' . $sortie['ville_nom'] : '')
    . (!empty($sortie['ville_code_postal']) ? ' (' . $sortie['ville_code_postal'] . ')' : '')
);
if ($lieuComplet === '') {
    $lieuComplet = 'Lieu à préciser';
}

$recherche = trim($_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($sortie['sor_nom'] ?? 'Sortie', ENT_QUOTES, 'UTF-8') ?> - SAMI</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="styles_sortie.css">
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
                    <a href="accueil.php" class="dropbtn">Sorties ▾</a>
                    <ul class="dropdown-content">
                        <li><a href="accueil.php#mes-sorties">Mes sorties</a></li>
                        <li><a href="accueil.php#autres-sorties">Autres sorties</a></li>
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
                        <img src="images/profil.avif" alt="Photo de profil" class="profile-icon">
                    </a>
                </li>
            </ul>
        </nav>
    </header>

    <section class="roblox-details-page">
      <div class="main-container">

        <div class="back-nav">
          <a href="accueil.php"><span>← Retour aux sorties</span></a>
        </div>

        <?php if ($message !== ''): ?>
            <p class="sortie-success" style="color: #166534; background: #dcfce7; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php if ($erreur !== ''): ?>
            <p class="sortie-error" style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <div class="game-header-grid">

          <div class="game-banner">
            <span class="badge-tag">
              <?= htmlspecialchars($sortie['type_libelle'] ?? 'Sortie', ENT_QUOTES, 'UTF-8') ?>
            </span>
          </div>

          <div class="action-panel">
            <div>
              <span class="subtitle-tag">
                <?= htmlspecialchars($sortie['etat_libelle'] ?? 'Sortie', ENT_QUOTES, 'UTF-8') ?>
              </span>
              <h1><?= htmlspecialchars($sortie['sor_nom'] ?? '', ENT_QUOTES, 'UTF-8') ?></h1>
              <p><?= htmlspecialchars($sortie['sor_description'] ?? 'Aucune description.', ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="stats-grid">
              <div class="stat-box">
                <span class="stat-label">Participants</span>
                <span class="stat-value"><?= count($participants) ?></span>
              </div>
              <div class="stat-box">
                <span class="stat-label">Statut</span>
                <span class="stat-value text-emerald">
                  <?= htmlspecialchars($sortie['etat_libelle'] ?? 'Ouverte', ENT_QUOTES, 'UTF-8') ?>
                </span>
              </div>
            </div>

            <div class="action-buttons-group">
              <form method="POST" action="sortie.php?id=<?= (int) $sortie['sor_id'] ?>">
                <?php if ($estInscrit): ?>
                  <button type="submit" name="action" value="quitter" class="btn-join">
                    Quitter la sortie
                  </button>
                <?php else: ?>
                  <button type="submit" name="action" value="rejoindre" class="btn-join">
                    Rejoindre la sortie 🚀
                  </button>
                <?php endif; ?>
              </form>
              <div class="sub-buttons">
                <button type="button" class="btn-sub" onclick="navigator.clipboard?.writeText(window.location.href)">
                  🔗 Partager
                </button>
              </div>
            </div>
          </div>

        </div>

        <div class="info-participants-grid">

          <div class="info-card">
            <h2>Informations</h2>
            <div class="info-list">
              <div class="info-item">
                <span>👤</span>
                <div>
                  <span class="info-title">Organisateur</span>
                  <span class="info-desc">
                    <?= htmlspecialchars($organisateurNom, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </div>
              </div>
              <div class="info-item">
                <span>📅</span>
                <div>
                  <span class="info-title">Date</span>
                  <span class="info-desc">
                    <?= htmlspecialchars($sortie['sor_date'] ?? 'Date à définir', ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </div>
              </div>
              <div class="info-item">
                <span>📍</span>
                <div>
                  <span class="info-title">Lieu</span>
                  <span class="info-desc">
                    <?= htmlspecialchars($lieuComplet, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <div class="participants-card">
            <div class="card-header-flex">
              <h2>Participants (<?= count($participants) ?>)</h2>
              <span class="see-all"><?= count($participants) ?> inscrit(s)</span>
            </div>

            <div class="avatars-grid">
              <?php if (empty($participants)): ?>
                <p>Aucun participant pour le moment.</p>
              <?php else: ?>
                <?php foreach ($participants as $participant): ?>
                  <?php $estOrganisateur = ((int) $participant['uti_id'] === $createurId && $createurId > 0); ?>
                  <div class="avatar-box">
                    <div class="avatar-circle <?= $estOrganisateur ? 'emerald-border' : '' ?>">
                      <?= htmlspecialchars(initialesParticipant($participant), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div>
                      <span class="avatar-name">
                        <?= htmlspecialchars(nomAfficheParticipant($participant), ENT_QUOTES, 'UTF-8') ?>
                      </span>
                      <span class="avatar-role <?= $estOrganisateur ? 'text-emerald' : '' ?>">
                        <?= $estOrganisateur ? 'Organisateur' : 'Participant' ?>
                      </span>
                    </div>
                  </div>
                <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

        </div>

      </div>
    </section>

    <footer class="pied-page"></footer>

</body>
</html>