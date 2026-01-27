<?php
session_start();
require 'config.php';
require 'init.php';

$panier = $_SESSION['panier'] ?? [];
$message = '';

// Valider les inscriptions si le bouton est cliqué
if(isset($_POST['valider'])) {
    foreach($panier as $item){
        $id_user = $_SESSION['id_user'];
        $id_formation = $item['id_formation'];
        $id_session = $item['id_session'];

        // Vérifier qu’il reste des places et que l’utilisateur n’est pas déjà inscrit
        if(placesDisponibles($pdo, $id_session) > 0 && !estInscrit($pdo, $id_user, $id_formation, $id_session)) {
            // Ajouter dans la table inscription
            $stmt = $pdo->prepare("INSERT INTO inscriptionns (id_user, id_formation, id_session) VALUES (?,?,?)");
            $stmt->execute([$id_user, $id_formation, $id_session]);

            // Décrémenter les places restantes
            $stmt2 = $pdo->prepare("UPDATE session_formation SET places_restantes = places_restantes - 1 WHERE id_session = ?");
            $stmt2->execute([$id_session]);
        }
    }

    // Vider le panier
    $_SESSION['panier'] = [];
    $panier = [];
    $message = "Inscription(s) validée(s) avec succès !";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Panier - Learnify</title>
    <style>
        body { font-family:'Segoe UI',sans-serif; background:#f5f6fa; padding:20px; }
        h1 { margin-bottom:20px; color:#2d3436; }
        .message { padding:10px 15px; background:#dff9fb; color:#2d3436; border-radius:5px; margin-bottom:20px; font-weight:500; }
        .card { background:#fff; display:flex; border-radius:10px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); margin-bottom:20px; }
        .card img { width:150px; height:100px; object-fit:cover; }
        .card-content { padding:15px; display:flex; flex-direction:column; justify-content:space-between; flex:1; }
        .card-content h3 { font-size:1.1rem; margin-bottom:8px; color:#2d3436; }
        .card-content p { margin-bottom:5px; color:#636e72; font-size:0.95rem; }
        .btn { display:inline-block; padding:10px 15px; background:#0984e3; color:#fff; border-radius:6px; font-weight:600; text-decoration:none; border:none; cursor:pointer; }
        .btn:hover { background:#74b9ff; }
        .btn-disabled { background:#b2bec3; cursor:not-allowed; color:#fff; border:none; padding:10px 15px; border-radius:6px; }
    </style>
</head>
<body>

<h1>Mon panier</h1>

<?php if($message) echo "<div class='message'>$message</div>"; ?>

<?php if(empty($panier)): ?>
    <p>Votre panier est vide.</p>
<?php else: ?>
    <?php foreach($panier as $item): ?>
        <?php
            $stmt = $pdo->prepare("SELECT f.*, u.nom AS formateur FROM formations f JOIN utilisateur u ON f.id_formateur=u.id_user WHERE f.id_formation=?");
            $stmt->execute([$item['id_formation']]);
            $formation = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt2 = $pdo->prepare("SELECT * FROM session_formation WHERE id_session=?");
            $stmt2->execute([$item['id_session']]);
            $session = $stmt2->fetch(PDO::FETCH_ASSOC);

            $inscrits = nbInscriptions($pdo, $item['id_session']);
        ?>
        <div class="card">
            <img src="http://localhost/learnify/assets/img/<?= htmlspecialchars($formation['image']) ?>" alt="formation">
            <div class="card-content">
                <h3><?= htmlspecialchars($formation['titre']) ?></h3>
                <p><?= htmlspecialchars(substr($formation['description'],0,100)) ?>...</p>
                <p>Session: <?= $session ? $session['date_debut']." au ".$session['date_fin']." ($inscrits/".$session['places_totales'].")" : 'N/A' ?></p>
                <p>Formateur: <?= htmlspecialchars($formation['formateur']) ?></p>
                <p>Prix: <?= $formation['prix']==0 ? 'Gratuit' : number_format($formation['prix'],0,',',' ').' DA' ?></p>
            </div>
        </div>
    <?php endforeach; ?>

    <form method="post">
        <button type="submit" name="valider" class="btn">Valider les inscriptions</button>
    </form>
<?php endif; ?>

</body>
</html>
