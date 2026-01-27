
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
        $stmt = $pdo->prepare('DELETE FROM inscriptionns WHERE id_inscription = ?');
        $stmt->execute([$id_delete]);
        $success = "Inscription supprimée avec succès !";
    } catch(PDOException $e) {
        $error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Récupérer toutes les inscriptions avec jointures
try {
    $stmt = $pdo->query('
        SELECT 
            i.*,
            u.nom, u.prenom, u.email,
            f.titre as formation_titre,
            s.date_debut, s.date_fin
        FROM inscriptionns i
        JOIN utilisateur u ON i.id_user = u.id_user
        JOIN formation f ON i.id_formation = f.id_formation
        LEFT JOIN session_formation s ON i.id_session = s.id_session
        ORDER BY i.date_inscription DESC
    ');
    $inscriptions = $stmt->fetchAll();
} catch(PDOException $e) {
    $inscriptions = [];
    $error = "Erreur lors du chargement des inscriptions : " . $e->getMessage();
}

// Statistiques
$total_inscriptions = count($inscriptions);

// Inscriptions cette semaine
$inscriptions_semaine = 0;
foreach($inscriptions as $i) {
    $date_insc = strtotime($i['date_inscription']);
    $il_y_a_7_jours = strtotime('-7 days');
    if($date_insc >= $il_y_a_7_jours) {
        $inscriptions_semaine++;
    }
}

// Inscriptions ce mois
$inscriptions_mois = 0;
foreach($inscriptions as $i) {
    if(date('Y-m', strtotime($i['date_inscription'])) == date('Y-m')) {
        $inscriptions_mois++;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Inscriptions</title>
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
        
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 10px;
            text-transform: uppercase;
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #2f3e46;
        }
        
        .stat-card i {
            font-size: 40px;
            opacity: 0.2;
            margin-bottom: 10px;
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
            font-size: 14px;
        }
        
        td {
            padding: 15px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        tr:last-child td {
            border-bottom: none;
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
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
        
        .badge.active {
            background: #4caf50;
            color: white;
        }
        
        .badge.past {
            background: #999;
            color: white;
        }
        
        .badge.upcoming {
            background: #2196f3;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: #999;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.3;
        }
    </style>
</head>
<body>

<div class="header">
    <h1><i class="fas fa-user-graduate"></i> Gestion des Inscriptions</h1>
    <a href="admin.php" class="back-btn"><i class="fas fa-arrow-left"></i> Retour au Dashboard</a>
</div>

<div class="container">
    
    <?php if(isset($success)): ?>
        <div class="alert success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert error"><i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Statistiques -->
    <div class="stats">
        <div class="stat-card">
            <i class="fas fa-clipboard-list" style="color: #2196f3;"></i>
            <h3>Total Inscriptions</h3>
            <div class="number"><?php echo $total_inscriptions; ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-calendar-week" style="color: #ff9800;"></i>
            <h3>Cette Semaine</h3>
            <div class="number"><?php echo $inscriptions_semaine; ?></div>
        </div>
        <div class="stat-card">
            <i class="fas fa-calendar-alt" style="color: #9c27b0;"></i>
            <h3>Ce Mois</h3>
            <div class="number"><?php echo $inscriptions_mois; ?></div>
        </div>
    </div>
    
    <!-- Recherche -->
    <div class="search-box">
        <input type="text" id="searchInput" placeholder="🔍 Rechercher par nom, email ou formation..." onkeyup="searchTable()">
    </div>
    
    <!-- Table -->
    <div class="table-container">
        <h2 style="margin-bottom: 20px;"><i class="fas fa-list"></i> Liste des Inscriptions (<?php echo count($inscriptions); ?>)</h2>
        
        <?php if(count($inscriptions) > 0): ?>
        <table id="inscriptionsTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Utilisateur</th>
                    <th>Email</th>
                    <th>Formation</th>
                    <th>Session</th>
                    <th>Date Inscription</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($inscriptions as $i): ?>
                <?php
                    // Déterminer le statut de la session
                    $statut = 'upcoming';
                    $statut_text = 'À venir';
                    
                    if($i['date_debut'] && $i['date_fin']) {
                        $today = date('Y-m-d');
                        if($today < $i['date_debut']) {
                            $statut = 'upcoming';
                            $statut_text = 'À venir';
                        } elseif($today >= $i['date_debut'] && $today <= $i['date_fin']) {
                            $statut = 'active';
                            $statut_text = 'En cours';
                        } else {
                            $statut = 'past';
                            $statut_text = 'Terminée';
                        }
                    }
                ?>
                <tr>
                    <td><strong>#<?php echo $i['id_inscription']; ?></strong></td>
                    <td><strong><?php echo htmlspecialchars($i['nom'] . ' ' . $i['prenom']); ?></strong></td>
                    <td><?php echo htmlspecialchars($i['email']); ?></td>
                    <td><?php echo htmlspecialchars($i['formation_titre']); ?></td>
                    <td>
                        <?php if($i['date_debut'] && $i['date_fin']): ?>
                            <small>
                                Du <?php echo date('d/m/Y', strtotime($i['date_debut'])); ?>
                                au <?php echo date('d/m/Y', strtotime($i['date_fin'])); ?>
                            </small>
                        <?php else: ?>
                            <small style="color: #999;">Session non définie</small>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date('d/m/Y à H:i', strtotime($i['date_inscription'])); ?></td>
                    <td>
                        <span class="badge <?php echo $statut; ?>">
                            <?php echo $statut_text; ?>
                        </span>
                    </td>
                    <td>
                        <a href="?delete=<?php echo $i['id_inscription']; ?>" 
                           class="btn btn-danger" 
                           onclick="return confirm('⚠️ Êtes-vous sûr de vouloir supprimer cette inscription ?\n\nUtilisateur: <?php echo htmlspecialchars($i['nom'] . ' ' . $i['prenom']); ?>\nFormation: <?php echo htmlspecialchars($i['formation_titre']); ?>')">
                            <i class="fas fa-trash"></i> Supprimer
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            <p>Aucune inscription enregistrée</p>
        </div>
        <?php endif; ?>
    </div>
    
</div>

<script>
function searchTable() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toUpperCase();
    const table = document.getElementById('inscriptionsTable');
    
    if (!table) return;
    
    const tr = table.getElementsByTagName('tr');
    
    for (let i = 1; i < tr.length; i++) {
        let td = tr[i].getElementsByTagName('td');
        let found = false;
        
        // Chercher dans Utilisateur, Email et Formation (colonnes 1, 2 et 3)
        for (let j = 1; j < 4; j++) {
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