<?php
require "config.php"; 


$stmt = $pdo->query("SELECT * FROM formation ORDER BY date_creation DESC");
$formations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Nos formations</title>
    <style>
        .formation {
            border: 1px solid #ccc;
            padding: 15px;
            margin-bottom: 10px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <h1>Liste des formations</h1>

    <?php if($formations): ?>
        <?php foreach($formations as $f): ?>
            <div class="formation">
                <h2><?php echo htmlspecialchars($f['titre']); ?></h2>
                <p><?php echo htmlspecialchars($f['description']); ?></p>
                <p>Auteur: <?php echo htmlspecialchars($f['auteur']); ?></p>
                <p>Prix: <?php echo htmlspecialchars($f['prix']); ?> €</p>
                <a href="inscription.php?id=<?php echo $f['id']; ?>">S'inscrire</a>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>Aucune formation disponible pour le moment.</p>
    <?php endif; ?>
</body>
</html>
