<?php
require 'config.php';
require 'init.php';

// Vérifier que l'utilisateur est connecté et est formateur
if(!isset($_SESSION['is_logged']) || strtolower($_SESSION['role']) !== 'formateur'){
    header('Location: http://localhost/learnify/backend/accueil.php');
    exit;
}

// Récupérer l'id du formateur
$stmt = $pdo->prepare("SELECT id_user, nom FROM utilisateur WHERE role = 'formateur'");
$stmt->execute();
$formateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
$user_id = null;

// Ici, si tu as plusieurs formateurs dans la session, adapte la logique
// Pour l'instant on récupère le premier formateur trouvé
$user_id = $formateurs[0]['id_user'] ?? 1; // fallback si pas trouvé

$message = '';

// Ajouter une formation
if (isset($_POST['ajouter'])) {

    $titre = $_POST['titre'];
    $description = $_POST['description'];
    $prix = $_POST['prix'];

    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $places = $_POST['places'];

    $image = $_FILES['image']['name'] ?? 'default.png';
    if (!empty($_FILES['image']['tmp_name'])) {
        move_uploaded_file($_FILES['image']['tmp_name'], "../assets/img/" . $image);
    }

    /* 1️⃣ INSERT FORMATION (sans dates) */
    $stmt = $pdo->prepare("
        INSERT INTO formations 
        (titre, description, prix, statut, id_formateur, image, date_creation)
        VALUES (?, ?, ?, 'brouillon', ?, ?, NOW())
    ");
    $stmt->execute([
        $titre,
        $description,
        $prix,
        $user_id,
        $image
    ]);

    // récupérer l'id de la formation créée
    $id_formation = $pdo->lastInsertId();

    /* 2️⃣ INSERT SESSION liée à la formation */
    $stmt = $pdo->prepare("
        INSERT INTO session_formation 
        (id_formation, date_debut, date_fin, places_totales)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        $id_formation,
        $date_debut,
        $date_fin,
        $places
    ]);
}



// Récupérer les formations du formateur
$stmt = $pdo->prepare("SELECT * FROM formations WHERE id_formateur = ?");
$stmt->execute([$user_id]);
$formations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fonction pour compter les étudiants inscrits à une formation
function nbEtudiants($pdo, $id_formation){
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM inscriptionns WHERE id_formation = ?");
    $stmt->execute([$id_formation]);
    return (int)$stmt->fetchColumn();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Teacher Dashboard - Learnify</title>
    <style>
        body { font-family:'Segoe UI',sans-serif; background:#f5f6fa; padding:20px; }
        h1, h2 { color:#2d3436; }
        .message { padding:10px 15px; background:#dff9fb; color:#2d3436; border-radius:5px; margin-bottom:20px; font-weight:500; }

        /* Form */
        form { background:#fff; padding:15px; border-radius:8px; box-shadow:0 4px 15px rgba(0,0,0,0.08); margin-bottom:30px; max-width:500px; }
        form input, form textarea, form select { width:100%; padding:8px; margin-bottom:10px; border-radius:5px; border:1px solid #ccc; }
        form button { padding:10px 15px; background:#0984e3; color:#fff; border:none; border-radius:6px; font-weight:600; cursor:pointer; }
        form button:hover { background:#74b9ff; }

        /* Table */
        table { width:100%; border-collapse:collapse; background:#fff; border-radius:8px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); margin-bottom:30px; }
        table th, table td { padding:12px; text-align:left; border-bottom:1px solid #eee; }
        table th { background:#0984e3; color:#fff; }
        table tr:hover { background:#f1f2f6; }

        .btn { padding:6px 10px; background:#00b894; color:#fff; border:none; border-radius:5px; cursor:pointer; }
        .btn:hover { background:#55efc4; }
    </style>
</head>
<body>

<h1>Teacher Dashboard</h1>

<?php if($message) echo "<div class='message'>$message</div>"; ?>

<h2>Ajouter une formation</h2>

<form method="post" enctype="multipart/form-data">
    <input type="text" name="titre" placeholder="Titre de la formation" required>

    <textarea name="description" placeholder="Description de la formation" required></textarea>

    <input type="number" name="prix" placeholder="Prix en DA" min="0" required>

    <input type="datetime-local" name="date_debut" required>

    <input type="datetime-local" name="date_fin" required>

    <input type="number" name="places" placeholder="Nombre de places" min="1" required>

    <input type="file" name="image">

    <button type="submit" name="ajouter">Ajouter la formation</button>
</form>


<h2>Mes formations</h2>
<?php if($formations): ?>
    <table>
        <tr>
            <th>Titre</th>
            <th>Description</th>
            <th>Prix</th>
            <th>Statut</th>
            <th>Étudiants inscrits</th>
            <th>Actions</th>
        </tr>
        <?php foreach($formations as $f): ?>
            <tr>
                <td><?= htmlspecialchars($f['titre']) ?></td>
                <td><?= htmlspecialchars(substr($f['description'],0,100)) ?>...</td>
                <td><?= $f['prix']==0 ? 'Gratuit' : number_format($f['prix'],0,',',' ').' DA' ?></td>
                <td><?= htmlspecialchars($f['statut']) ?></td>
                <td><?= nbEtudiants($pdo, $f['id_formation']) ?></td>
                <td><button class="btn">Voir étudiants</button></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php else: ?>
    <p>Aucune formation ajoutée pour le moment.</p>
<?php endif; ?>

</body>
</html>
