<?php
session_start();

if (empty($_SESSION['uti_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$userId  = (int) $_SESSION['uti_id'];
$erreur  = '';
$message = '';

// Traitement de la mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prenom = trim($_POST['prenom'] ?? '');
    $nom    = trim($_POST['nom'] ?? '');
    $email  = trim($_POST['email'] ?? '');

    if ($prenom === '' || $nom === '' || $email === '') {
        $erreur = 'Veuillez remplir le prénom, le nom et l\'adresse e-mail.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Veuillez saisir une adresse e-mail valide.';
    } elseif (mb_strlen($prenom) > 30 || mb_strlen($nom) > 30 || mb_strlen($email) > 50) {
        $erreur = 'Un des champs dépasse la taille maximale autorisée.';
    } else {
        // Vérifie que l'e-mail n'est pas déjà pris par un autre compte
        $stmtVerif = $pdo->prepare('
            SELECT uti_id
            FROM utilisateur
            WHERE uti_email = :email AND uti_id != :id
            LIMIT 1
        ');
        $stmtVerif->execute([
            'email' => $email,
            'id'    => $userId,
        ]);

        if ($stmtVerif->fetch()) {
            $erreur = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
        } else {
            $stmtUpdate = $pdo->prepare('
                UPDATE utilisateur
                SET uti_prenom = :prenom,
                    uti_nom    = :nom,
                    uti_email  = :email
                WHERE uti_id = :id
            ');
            $stmtUpdate->execute([
                'prenom' => $prenom,
                'nom'    => $nom,
                'email'  => $email,
                'id'     => $userId,
            ]);

            $_SESSION['uti_prenom'] = $prenom;
            $_SESSION['uti_nom']    = $nom;

            $message = 'Vos informations personnelles ont bien été enregistrées.';
        }
    }
}

// Récupération de l'utilisateur connecté
$stmtUser = $pdo->prepare('
    SELECT uti_id, uti_pseudo, uti_nom, uti_prenom, uti_email
    FROM utilisateur
    WHERE uti_id = :id
    LIMIT 1
');
$stmtUser->execute(['id' => $userId]);
$utilisateur = $stmtUser->fetch();

if (!$utilisateur) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// Nombre de participations
$stmtPart = $pdo->prepare('
    SELECT COUNT(*) AS total
    FROM participer
    WHERE par_uti_id = :id
');
$stmtPart->execute(['id' => $userId]);
$nbParticipations = (int) ($stmtPart->fetch()['total'] ?? 0);

// La table `sortie` actuelle n'a pas encore de colonne `sor_createur_id`
$nbSortiesCreees = 0;

$prenomAffichage = $utilisateur['uti_prenom'] ?? '';
$nomAffichage    = $utilisateur['uti_nom'] ?? '';
$pseudoAffichage = $utilisateur['uti_pseudo'] ?? '';
$emailAffichage  = $utilisateur['uti_email'] ?? '';
$nomComplet      = trim($prenomAffichage . ' ' . $nomAffichage) ?: $pseudoAffichage;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon profil - SAMI</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="styles_profil.css">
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
                <input type="text" name="q" placeholder="Rechercher une sortie...">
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

    <main class="profil-page">
        <h1>Mon profil</h1>

        <?php if ($message !== ''): ?>
            <p class="profil-success" style="color: #166534; background: #dcfce7; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php if ($erreur !== ''): ?>
            <p class="profil-error" style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <div class="profil-card">
            <section class="profil-header">
                <img src="images/profil.avif" alt="Photo de profil" class="profil-avatar">
                <div class="profil-identite">
                    <h2><?= htmlspecialchars($nomComplet, ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($pseudoAffichage !== ''): ?>
                        <p>@<?= htmlspecialchars($pseudoAffichage, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
                <a href="creer.html" class="btn-profil-action">Créer une sortie +</a>
            </section>

            <section class="profil-stats">
                <div class="stat-box">
                    <span class="stat-chiffre"><?= $nbSortiesCreees ?></span>
                    <span class="stat-label">Sorties créées</span>
                </div>
                <div class="stat-box">
                    <span class="stat-chiffre"><?= $nbParticipations ?></span>
                    <span class="stat-label">Participations</span>
                </div>
            </section>

            <section class="profil-section">
                <h2>Informations personnelles</h2>

                <form class="profil-form" action="profil.php" method="POST">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="prenom">Prénom</label>
                            <input
                                type="text"
                                id="prenom"
                                name="prenom"
                                maxlength="30"
                                value="<?= htmlspecialchars($prenomAffichage, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                        <div class="form-group">
                            <label for="nom">Nom</label>
                            <input
                                type="text"
                                id="nom"
                                name="nom"
                                maxlength="30"
                                value="<?= htmlspecialchars($nomAffichage, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="form-row-2">
                        <div class="form-group">
                            <label for="email">Adresse e-mail</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                maxlength="50"
                                value="<?= htmlspecialchars($emailAffichage, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                        </div>
                    </div>

                    <div class="profil-actions">
                        <button type="submit" class="btn-enregistrer">Enregistrer</button>
                        <a href="logout.php" class="btn-deconnexion">Se déconnecter</a>
                    </div>
                </form>
            </section>
        </div>
    </main>

    <footer class="pied-page"></footer>
</body>
</html>