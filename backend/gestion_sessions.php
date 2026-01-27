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
        $stmt = $pdo->prepare('DELETE FROM session_formation WHERE id_session = ?');
        $stmt->execute([$id_delete]);
        $success = "Session supprimée avec succès !";
    } catch(PDOException $e) {
        $error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Récupérer toutes les sessions
$stmt = $pdo->query('
    SELECT s.*, COUNT(i.id_inscription) as nb_inscriptions
    FROM session_formation s
    LEFT JOIN inscriptionns i ON s.id_session = i.id_session
    GROUP BY s.id_session
    ORDER BY s.date_debut DESC
');
$sessions = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Sessions</title>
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
        
        .btn-info {
            background: #2196f3;
            color: white;
        }
        
        .btn-info:hover {
            background: #1976d2;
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
            background: #52b788;
            color: white;
        }
    </style>
</head>
<body>

<div class="header">
    <h1><i class="fas fa-chalkboard-teacher"></i> Gestion des Sessions de Formation</h1>
    <a href="admin_pannel.php" class="back-btn"><i class="fas fa-arrow-left"></i> Retour au Dashboard</a>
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
        <input type="text" id="searchInput" placeholder="🔍 Rechercher une session..." onkeyup="searchTable()">
    </div>
    
    <!-- Table -->
    <div class="table-container">
        <h2 style="margin-bottom: 20px;">📚 Liste des Sessions (<?php echo count($sessions); ?>)</h2>
        <table id="sessionsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Titre</th>
                    <th>Description</th>
                    <th>Date Début</th>
                    <th>Date Fin</th>
                    <th>Inscriptions</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($sessions as $s): ?>
                <tr>
                    <td><?php echo $s['id_session']; ?></td>
                    <td><strong><?php echo htmlspecialchars($s['titre']); ?></strong></td>
                    <td><?php echo htmlspecialchars(substr($s['description'], 0, 100)) . '...'; ?></td>
                    <td><?php echo date('d/m/Y', strtotime($s['date_debut'])); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($s['date_fin'])); ?></td>
                    <td><span class="badge"><?php echo $s['nb_inscriptions']; ?> inscrits</span></td>
                    <td>
                        <a href="view_session.php?id=<?php echo $s['id_session']; ?>" class="btn btn-info">
                            <i class="fas fa-eye"></i> Détails
                        </a>
                        <a href="?delete=<?php echo $s['id_session']; ?>" 
                           class="btn btn-danger" 
                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette session ?')">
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
    const table = document.getElementById('sessionsTable');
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