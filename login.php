<?php
ini_set('display_errors', '1');
error_reporting(E_ALL);

session_start();

// Si l'utilisateur est déjà connecté, on l'envoie directement sur l'accueil
if (!empty($_SESSION['uti_id'])) {
    header('Location: accueil.php');
    exit;
}

// Connexion à la base de données sami
$host     = '127.0.0.1';
$dbname   = 'sami';
$username = 'gestion';
$password = 'Sami06%';
$charset  = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

$erreur = '';
$identifiant = '';

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    $erreur = 'Erreur de connexion à la base de données : ' . $e->getMessage();
}

// Traitement du formulaire lors d'une requête POST
if ($erreur === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['username'] ?? '');
    $motDePasse  = $_POST['password'] ?? '';

    if ($identifiant === '' || $motDePasse === '') {
        $erreur = 'Veuillez remplir votre nom d\'utilisateur/email et votre mot de passe.';
    } else {
        $stmt = $pdo->prepare('
            SELECT uti_id, uti_pseudo, uti_nom, uti_prenom, uti_email, uti_mdp
            FROM utilisateur
            WHERE uti_pseudo = :pseudo OR uti_email = :email
            LIMIT 1
        ');
        $stmt->execute([
            'pseudo' => $identifiant,
            'email'  => $identifiant,
        ]);
        $utilisateur = $stmt->fetch();

        $mdpValide = false;
        if ($utilisateur) {
            $mdpStocke = (string) $utilisateur['uti_mdp'];
            $infoHash  = password_get_info($mdpStocke);

            if (!empty($infoHash['algo'])) {
                $mdpValide = password_verify($motDePasse, $mdpStocke);
            } else {
                $mdpValide = hash_equals($mdpStocke, $motDePasse);
            }
        }

        if (!$utilisateur || !$mdpValide) {
            $erreur = 'Identifiant ou mot de passe incorrect.';
        } else {
            session_regenerate_id(true);

            $_SESSION['uti_id']     = (int) $utilisateur['uti_id'];
            $_SESSION['uti_pseudo'] = $utilisateur['uti_pseudo'];
            $_SESSION['uti_prenom'] = $utilisateur['uti_prenom'];
            $_SESSION['uti_nom']    = $utilisateur['uti_nom'];

            header('Location: accueil.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - SAMI</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="styles_login.css">
</head>
<body>

    <section class="auth-section">
      <div class="auth-container">

        <!-- En-tête / Logo -->
        <div class="auth-header">
          <img src="images/0000.png" alt="Logo SAMI" class="auth-logo">
          <h1>Connexion à SAMI</h1>
          <p class="auth-subtitle">Retrouve tes amis et organise tes prochaines sorties !</p>
        </div>

        <?php if ($erreur !== ''): ?>
          <p class="auth-error" style="color: #b91c1c; background: #fee2e2; padding: 10px 12px; border-radius: 6px; margin-bottom: 16px;">
            <?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?>
          </p>
        <?php endif; ?>

        <!-- Formulaire de connexion -->
        <form class="auth-form" action="login.php" method="POST">
          <div class="form-group">
            <label for="username">Nom d'utilisateur / Email</label>
            <input
              type="text"
              id="username"
              name="username"
              value="<?= htmlspecialchars($identifiant, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="Entrer ton nom d'utilisateur"
              required
            >
          </div>

          <div class="form-group">
            <label for="password">Mot de passe</label>
            <input
              type="password"
              id="password"
              name="password"
              placeholder="Mot de passe"
              required
            >
          </div>
          <button type="submit" class="btn-primary">Se connecter</button>
        </form>
      </div>
    </section>

</body>
</html>