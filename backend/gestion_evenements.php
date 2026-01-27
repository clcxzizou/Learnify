<?php
session_start();
require 'config.php';

// Vérifier si admin
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM utilisateur WHERE id_user = ?');
$stmt->execute([$_SESSION['id_user']]);
$user = $stmt->fetch();

if (!$user || $user['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Traitement suppression
if (isset($_GET['delete'])) {
    $id_delete = $_GET['delete'];
    try {
        $stmt = $pdo->prepare('DELETE FROM evenements WHERE id_evenement = ?');
        $stmt->execute([$id_delete]);
        $success = "Événement supprimé avec succès !";
    } catch(PDOException $e) {
        $error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Récupérer tous les événements
$stmt = $pdo->query('SELECT * FROM evenements ORDER BY date_debut DESC');
$evenements = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Événements</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        
        body {
            background: #f5f5f5;
        }
        
        .header {
            background: linear-gradient(135deg, #2f3e46 0%, #1a252b 100%);
            color: white;
            padding: 20px 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 {
            font-size: 24px;
        }
        
        .back-btn {
            background: #52b788;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            transition: 0.3s;
        }
        
        .back-btn:hover {
            background: #2d6a4f;
        }
        
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .alert.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 20px;
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th {
            background: #2f3e46;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            margin: 2px;
            font-size: 13px;
            transition: 0.3s;
        }
        
        .btn-danger {
            background: #f44336;
            color: white;
        }
        
        .btn-danger:hover {
            background: #d32f2f;
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge.upcoming {
            background: #52b788;
            color: white;
        }
        
        .badge.past {
            background: #999;
            color: white;
        }
    </style>
</head>
<body>

<div class="header">
    <h1><i class="fas fa-calendar-alt"></i> Gestion des Événements</h1>
    <a href="admin.php" class="back-btn"><i class="fas fa-arrow-left"></i> Retour au Dashboard</a>
</div>

<div class="container">
    
    <?php if(isset($success)): ?>
        <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Recherche -->
    <div class="search-box">
        <input type="text" id="searchInput" placeholder="🔍 Rechercher un événement..." onkeyup="searchTable()">
    </div>
    
    <!-- Table -->
    <div class="table-container">
        <h2 style="margin-bottom: 20px;">📅 Liste des Événements (<?php echo count($evenements); ?>)</h2>
        <table id="eventsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Titre</th>
                    <th>Lieu</th>
                    <th>Date Début</th>
                    <th>Date Fin</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($evenements as $e): ?>
                <?php
                    $today = date('Y-m-d');
                    $is_upcoming = $e['date_debut'] >= $today;
                ?>
                <tr>
                    <td><?php echo $e['id_evenement']; ?></td>
                    <td><strong><?php echo htmlspecialchars($e['titre']); ?></strong></td>
                    <td><?php echo htmlspecialchars($e['lieu']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($e['date_debut'])); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($e['date_fin'])); ?></td>
                    <td>
                        <span class="badge <?php echo $is_upcoming ? 'upcoming' : 'past'; ?>">
                            <?php echo $is_upcoming ? 'À venir' : 'Passé'; ?>
                        </span>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $e['id_evenement']; ?>" 
                           class="btn btn-danger" 
                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet événement ?')">
                            <i class="fas fa-trash"></i> Supprimer
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
</div>

<script>
function searchTable() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('eventsTable');
    const tr = table.getElementsByTagName('tr');
    
    for (let i = 1; i < tr.length; i++) {
        let td = tr[i].getElementsByTagName('td');
        let found = false;
        
        for (let j = 1; j < 3; j++) {
            if (td[j]) {
                let txtValue = td[j].textContent || td[j].innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
        }
        
        tr[i].style.display = found ? '' : 'none';
    }
}
</script>

</body>
</html>