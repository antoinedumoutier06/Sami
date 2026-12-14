<?php
session_start();

if (empty($_SESSION['uti_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'db.php';

$userId  = (int) $_SESSION['uti_id'];
$erreur  = '';

$nomEvenement = '';
$typeActivite = '';
$dateSortie   = '';
$heureDebut   = '';
$description  = '';
$lieuNom      = '';
$codePostal   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomEvenement = trim($_POST['nom_evenement'] ?? '');
    $typeActivite = trim($_POST['type_activite'] ?? '');
    $dateSortie   = trim($_POST['date_sortie'] ?? '');
    $heureDebut   = trim($_POST['heure_debut'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $lieuNom      = trim($_POST['lieu'] ?? '');
    $codePostal   = trim($_POST['code_postale'] ?? '');

    if ($nomEvenement === '') {
        $erreur = 'Veuillez indiquer un nom d\'événement.';
    } elseif ($dateSortie === '') {
        $erreur = 'Veuillez indiquer une date pour la sortie.';
    } elseif (mb_strlen($nomEvenement) > 50) {
        $erreur = 'Le nom de l\'événement ne doit pas dépasser 50 caractères.';
    } elseif (mb_strlen($description) > 300) {
        $erreur = 'La description ne doit pas dépasser 300 caractères.';
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Type d'activité (optionnel)
            $typeId = null;
            if ($typeActivite !== '') {
                $libelleType = mb_convert_case($typeActivite, MB_CASE_TITLE, 'UTF-8');
                $stmtType = $pdo->prepare('SELECT type_id FROM type_activite WHERE LOWER(type_libelle) = LOWER(:libelle) LIMIT 1');
                $stmtType->execute(['libelle' => $libelleType]);
                $typeRow = $stmtType->fetch();

                if ($typeRow) {
                    $typeId = (int) $typeRow['type_id'];
                } else {
                    $stmtInsType = $pdo->prepare('INSERT INTO type_activite (type_libelle) VALUES (:libelle)');
                    $stmtInsType->execute(['libelle' => mb_substr($libelleType, 0, 50)]);
                    $typeId = (int) $pdo->lastInsertId();
                }
            }

            // 2. Ville (si code postal renseigné)
            $villeId = null;
            if ($codePostal !== '') {
                $cpNettoye = mb_substr(preg_replace('/\s+/', '', $codePostal), 0, 5);
                $stmtVille = $pdo->prepare('SELECT ville_id FROM ville WHERE ville_code_postal = :cp LIMIT 1');
                $stmtVille->execute(['cp' => $cpNettoye]);
                $villeRow = $stmtVille->fetch();

                if ($villeRow) {
                    $villeId = (int) $villeRow['ville_id'];
                } else {
                    $stmtInsVille = $pdo->prepare('INSERT INTO ville (ville_code_postal, ville_nom) VALUES (:cp, :nom)');
                    $stmtInsVille->execute([
                        'cp'  => $cpNettoye,
                        'nom' => 'Ville ' . $cpNettoye,
                    ]);
                    $villeId = (int) $pdo->lastInsertId();
                }
            }

            // 3. Lieu (si renseigné)
            $lieuId = null;
            if ($lieuNom !== '') {
                $stmtLieu = $pdo->prepare('SELECT lieu_id FROM lieu WHERE lieu_nom = :nom LIMIT 1');
                $stmtLieu->execute(['nom' => mb_substr($lieuNom, 0, 50)]);
                $lieuRow = $stmtLieu->fetch();

                if ($lieuRow) {
                    $lieuId = (int) $lieuRow['lieu_id'];
                } else {
                    $stmtInsLieu = $pdo->prepare('INSERT INTO lieu (lieu_nom, lieu_ville_id) VALUES (:nom, :ville_id)');
                    $stmtInsLieu->execute([
                        'nom'      => mb_substr($lieuNom, 0, 50),
                        'ville_id' => $villeId,
                    ]);
                    $lieuId = (int) $pdo->lastInsertId();
                }
            }

            // 4. État par défaut : "Ouverte"
            $stmtEtat = $pdo->prepare('SELECT etat_id FROM etat WHERE etat_libelle = :libelle LIMIT 1');
            $stmtEtat->execute(['libelle' => 'Ouverte']);
            $etatRow = $stmtEtat->fetch();

            if ($etatRow) {
                $etatId = (int) $etatRow['etat_id'];
            } else {
                $stmtInsEtat = $pdo->prepare('INSERT INTO etat (etat_libelle) VALUES (:libelle)');
                $stmtInsEtat->execute(['libelle' => 'Ouverte']);
                $etatId = (int) $pdo->lastInsertId();
            }

            // Si une heure de début est saisie, on l'ajoute à la description (la colonne sor_date est de type DATE)
            $descriptionFinale = $description;
            if ($heureDebut !== '') {
                $prefixeHeure = 'Heure : ' . $heureDebut;
                $descriptionFinale = $descriptionFinale !== ''
                    ? $prefixeHeure . ' — ' . $descriptionFinale
                    : $prefixeHeure;
            }
            $descriptionFinale = mb_substr($descriptionFinale, 0, 300);

            // 5. Insertion de la sortie
            $stmtSortie = $pdo->prepare('
                INSERT INTO sortie (
                    sor_nom,
                    sor_description,
                    sor_date,
                    sor_lieu_id,
                    sor_type_id,
                    sor_etat_id
                ) VALUES (
                    :nom,
                    :description,
                    :date_sortie,
                    :lieu_id,
                    :type_id,
                    :etat_id
                )
            ');
            $stmtSortie->execute([
                'nom'         => mb_substr($nomEvenement, 0, 50),
                'description' => $descriptionFinale,
                'date_sortie' => $dateSortie,
                'lieu_id'     => $lieuId,
                'type_id'     => $typeId,
                'etat_id'     => $etatId,
            ]);

            $nouvelleSortieId = (int) $pdo->lastInsertId();

            // 6. Inscrire le créateur dans participer
            $stmtPart = $pdo->prepare('
                INSERT INTO participer (par_uti_id, par_sor_id, par_date_ajout)
                VALUES (:uti_id, :sor_id, CURDATE())
            ');
            $stmtPart->execute([
                'uti_id' => $userId,
                'sor_id' => $nouvelleSortieId,
            ]);

            $pdo->commit();

            header('Location: sortie.php?id=' . $nouvelleSortieId);
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $erreur = 'Impossible de créer la sortie : ' . $e->getMessage();
        }
    }
}

$recherche = trim($_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une sortie - SAMI</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="styles_creer.css">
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

    <main>
        <h1>Créer une nouvelle sortie</h1>

        <?php if ($erreur !== ''): ?>
            <p class="creer-error" style="color: #b91c1c; background: #fee2e2; padding: 10px 14px; border-radius: 6px; margin-bottom: 16px;">
                <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <form class="creer-layout" action="creer.php" method="POST">
            <div class="creer-card">
                <div class="creer-grid">
                    <!-- Colonne gauche : Détails et Localisation -->
                    <div class="creer-col-gauche">
                        <section class="form-section">
                            <h2>Détails de la Sortie</h2>

                            <div class="form-group">
                                <label for="nom-evenement">Nom de l'événement</label>
                                <input
                                    type="text"
                                    id="nom-evenement"
                                    name="nom_evenement"
                                    maxlength="50"
                                    value="<?= htmlspecialchars($nomEvenement, ENT_QUOTES, 'UTF-8') ?>"
                                    placeholder="e.g., Pique-nique au Parc"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="type-activite">Type d'activité</label>
                                <select id="type-activite" name="type_activite">
                                    <option value="" <?= $typeActivite === '' ? 'selected' : '' ?> disabled>e.g., Restaurant, Cinéma, Randonnée</option>
                                    <option value="restaurant" <?= $typeActivite === 'restaurant' ? 'selected' : '' ?>>Restaurant</option>
                                    <option value="cinema" <?= $typeActivite === 'cinema' ? 'selected' : '' ?>>Cinéma</option>
                                    <option value="randonnee" <?= $typeActivite === 'randonnee' ? 'selected' : '' ?>>Randonnée</option>
                                    <option value="sport" <?= $typeActivite === 'sport' ? 'selected' : '' ?>>Sport</option>
                                    <option value="bar" <?= $typeActivite === 'bar' ? 'selected' : '' ?>>Bar</option>
                                </select>
                            </div>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label for="date-sortie">Date</label>
                                    <input
                                        type="date"
                                        id="date-sortie"
                                        name="date_sortie"
                                        value="<?= htmlspecialchars($dateSortie, ENT_QUOTES, 'UTF-8') ?>"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label for="heure-debut">Heure de début</label>
                                    <input
                                        type="time"
                                        id="heure-debut"
                                        name="heure_debut"
                                        value="<?= htmlspecialchars($heureDebut, ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="description">Description</label>
                                <textarea
                                    id="description"
                                    name="description"
                                    rows="4"
                                    maxlength="300"
                                    placeholder="e.g., Détails, ce qu'il faut apporter..."
                                ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                        </section>

                        <section class="form-section">
                            <h2>Localisation</h2>

                            <div class="form-row-2">
                                <div class="form-group">
                                    <label for="lieu">Lieu</label>
                                    <input
                                        type="text"
                                        id="lieu"
                                        name="lieu"
                                        maxlength="50"
                                        value="<?= htmlspecialchars($lieuNom, ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="e.g., Parc des Buttes-Chaumont"
                                    >
                                </div>

                                <div class="form-group">
                                    <label for="code-postale">Code Postale</label>
                                    <input
                                        type="text"
                                        id="code-postale"
                                        name="code_postale"
                                        maxlength="5"
                                        value="<?= htmlspecialchars($codePostal, ENT_QUOTES, 'UTF-8') ?>"
                                        placeholder="06100"
                                    >
                                </div>
                            </div>
                        </section>
                    </div>

                    <!-- Colonne droite : Participants + Actions -->
                    <div class="creer-col-droite">
                        <section class="form-section participants-section">
                            <h2>Participants</h2>

                            <div class="form-group">
                                <label for="recherche-amis">Inviter des amis</label>
                                <div class="invite-input-group">
                                    <input type="text" id="recherche-amis" placeholder="Tape des amis ou sélectionnent...">
                                    <button type="button" class="btn-ajouter-ami" aria-label="Ajouter un ami">+</button>
                                </div>

                                <ul class="amis-dropdown" aria-label="Liste d'amis suggérés">
                                    <li class="ami-item is-selected">
                                        <img src="images/profil.png" alt="Sarah M." class="ami-avatar">
                                        <span class="ami-nom">Sarah M.</span>
                                    </li>
                                    <li class="ami-item">
                                        <img src="images/profil.png" alt="Thomas G." class="ami-avatar">
                                        <span class="ami-nom">Thomas G.</span>
                                    </li>
                                    <li class="ami-item">
                                        <img src="images/profil.png" alt="Carnoa N." class="ami-avatar">
                                        <span class="ami-nom">Carnoa N.</span>
                                    </li>
                                </ul>
                            </div>

                            <div class="invites-selectionnes" id="invites-selectionnes"></div>
                        </section>

                        <div class="creer-actions">
                            <button type="submit" class="btn-creer">CRÉER LA SORTIE</button>
                            <a href="accueil.php" class="btn-annuler">Annuler</a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
</body>
</html>