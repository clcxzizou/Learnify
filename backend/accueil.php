<?php
session_start();
require 'config.php';
require 'init.php';

// Initialiser le panier si pas encore fait
if(!isset($_SESSION['panier'])) $_SESSION['panier'] = [];

// Ajouter au panier
if (isset($_GET['add']) && isset($_GET['session'])) {
    $id_formation = (int)$_GET['add'];
    $id_session = (int)$_GET['session'];

    // Vérifier si déjà dans le panier
    $dejaDansPanier = false;
    foreach ($_SESSION['panier'] as $item) {
        if ($item['id_formation'] == $id_formation && $item['id_session'] == $id_session) {
            $dejaDansPanier = true;
            break;
        }
    }

    if (!$dejaDansPanier) {
        $_SESSION['panier'][] = ['id_formation' => $id_formation, 'id_session' => $id_session];
        $message = "Formation ajoutée au panier !";
    }
}

// Récupérer toutes les formations
$stmt = $pdo->query("SELECT f.*, u.nom AS formateur FROM formations f JOIN utilisateur u ON f.id_formateur = u.id_user");
$formations = $stmt->fetchAll();

$stmt1 = $pdo->prepare("SELECT * FROM evenements WHERE date_debut > NOW() ORDER BY date_debut ASC LIMIT 5");
$stmt1->execute();
$evenements = $stmt1->fetchAll();

// Fonction pour compter les inscriptions d'une session

?>

<!DOCTYPE html>
<html>
<head>
    <title>Accueil - Learnify</title>
    <style>
        body { font-family: Arial; }
        nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; height: 60px;}
        nav a { margin: 0 10px; text-decoration: none; color: #0984e3; font-weight: bold; }
        .formations { display: flex; flex-wrap: wrap; gap: 20px; justify-content: center}
        .card { border: 1px solid #ccc; padding: 15px; border-radius: 8px; width: 500px; }
        .card img { width: 100%; height: 150px; object-fit: cover; border-radius: 5px; }
        .btn { padding: 8px 12px; background: #0984e3; color: white; text-decoration: none; border-radius: 5px; display:inline-block; }
        .btn-disabled { background: #aaa; cursor: not-allowed; color: white; border: none; padding: 8px 12px; border-radius: 5px; display:inline-block; }
        .description{height: 40px; overflow: hidden; text-overflow: ellipsis;}
        .hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 60px 80px;
    background: linear-gradient(to right, #f6f8fc, #e8eef9);
}

.hero-text {
    max-width: 50%;
}

.hero-text h1 {
    font-size: 2.5em;
    color: #213e69;
}

.hero-text p {
    font-size: 1.1em;
    margin-top: 15px;
}

.hero-img {
    width: 40%;
    border-radius: 20px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
}

.evenements{
     display: flex; flex-wrap: wrap; gap: 20px; justify-content: center;
}

    </style>
</head>
<body>

<nav>
    <div>
        <h2>Learnify</h2>
    </div>
    <div>
        <a href="#">Formations</a>
        <a href="#">Événements</a>
        <a href="#">FAQ</a>
        <a href="#">About Us</a>
    </div>
    <div class="profile-container">
        <img src="http://localhost/learnify/assets/img/avatar.png" alt="profile" style="width:40px; border-radius:50%;">
        <?= htmlspecialchars($_SESSION['nom']) ?>
        <a href="panier.php">Panier (<?= count($_SESSION['panier']) ?>)</a>
    </div>
</nav>


<header class="hero">
        <div class="hero-text">
            <h1>Bienvenue sur notre plateforme de formation !</h1>
            <p>Découvrez nos cours les plus suivis dans divers domaines : développement web, 
                marketing digital, gestion de projet, et bien plus encore.</p>
        </div>
        <img src="../assets/img/illustration-mini-home-formation--jpg-8099.jpg" alt="Illustration formation" class="hero-img">
    </header>


    <h1>Formation disponibles</h1>

<?php if(isset($message)) echo "<p style='color:green;'>$message</p>"; ?>

<div class="formations">
    <?php if ($formations): ?>
        <?php foreach ($formations as $f): ?>
            <?php 
                // Récupérer la première session disponible pour la formation
                $stmtSession = $pdo->prepare("SELECT * FROM session_formation WHERE id_formation = ? ORDER BY date_debut LIMIT 1");
                $stmtSession->execute([$f['id_formation']]);
                $session = $stmtSession->fetch(PDO::FETCH_ASSOC);

                $dejaInscrit = $session ? estInscrit($pdo, $_SESSION['id_user'], $f['id_formation'], $session['id_session']) : false;
                $places = $session ? placesDisponibles($pdo, $session['id_session']) : 0;
                $inscrits = $session ? nbInscriptions($pdo, $session['id_session']) : 0;

                $dansPanier = false;
                foreach($_SESSION['panier'] as $item){
                    if($item['id_formation']==$f['id_formation'] && $session && $item['id_session']==$session['id_session']){
                        $dansPanier = true;
                        break;
                    }
                }
            ?>
            <div class="card">
                <img src="http://localhost/learnify/assets/img/<?= htmlspecialchars($f['image']) ?>" alt="formation">
                <h3><?= htmlspecialchars($f['titre']) ?></h3>
                <p class="description"><?= htmlspecialchars(substr($f['description'],0,90)) ?>...</p>
                <p>Formateur: <?= htmlspecialchars($f['formateur']) ?></p>
                <p>Prix: <?= $f['prix']==0 ? 'Gratuit' : number_format($f['prix'],0,',',' ').' DA' ?></p>
                <p>
                    Session: <?= $session ? $session['date_debut']." au ".$session['date_fin']." ($inscrits/".$session['places_totales'].")" : 'Pas de session' ?>
                </p>

                <?php if(!$session): ?>
                    <button class="btn-disabled" disabled>Pas de session</button>
                <?php elseif($dejaInscrit): ?>
                    <button class="btn-disabled" disabled>Déjà inscrit</button>
                <?php elseif($places <= 0): ?>
                    <button class="btn-disabled" disabled>Complet</button>
                <?php elseif($dansPanier): ?>
                    <button class="btn-disabled" disabled>Dans le panier</button>
                <?php else: ?>
                    <a href="accueil.php?add=<?= $f['id_formation'] ?>&session=<?= $session['id_session'] ?>" class="btn">Ajouter au panier</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Aucune formation disponible pour le moment.</p>
    <?php endif; ?>

    
</div>

<h1>Nos prochains événements</h1>
<div class="evenements">
    <?php if ($evenements): ?>
        <?php foreach ($evenements as $e): ?>
            <div class="card event-card">
                <h3><?= htmlspecialchars($e['titre']) ?></h3>
                <p><?= htmlspecialchars(substr($e['description'],0,90)) ?>...</p>
                <p><strong>Lieu :</strong> <?= htmlspecialchars($e['lieu']) ?></p>
                <p><strong>Du :</strong> <?= date('d/m/Y H:i', strtotime($e['date_debut'])) ?> 
                   <strong>Au :</strong> <?= date('d/m/Y H:i', strtotime($e['date_fin'])) ?></p>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Aucun événement à venir pour le moment.</p>
    <?php endif; ?>
</div>

</body>
</html>
