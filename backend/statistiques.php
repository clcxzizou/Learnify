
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

// ===== STATISTIQUES AVANCÉES =====

// Total utilisateurs par rôle
try {
    $stmt = $pdo->query('SELECT role, COUNT(*) as count FROM utilisateur GROUP BY role');
    $users_by_role = $stmt->fetchAll();
} catch(PDOException $e) {
    $users_by_role = [];
}

// Inscriptions par mois (6 derniers mois)
try {
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(date_inscription, '%Y-%m') as mois, COUNT(*) as count
        FROM utilisateur
        WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY mois
        ORDER BY mois ASC
    ");
    $inscriptions_par_mois = $stmt->fetchAll();
} catch(PDOException $e) {
    $inscriptions_par_mois = [];
}

// Formations les plus populaires (top 5) - CORRIGÉ
try {
    $stmt = $pdo->query("
        SELECT f.titre, COUNT(i.id_inscription) as inscriptions
        FROM formation f
        LEFT JOIN session_formation s ON f.id_formation = s.id_formation
        LEFT JOIN inscriptionns i ON s.id_session = i.id_session
        GROUP BY f.id_formation
        ORDER BY inscriptions DESC
        LIMIT 5
    ");
    $top_formations = $stmt->fetchAll();
} catch(PDOException $e) {
    $top_formations = [];
    $error_formations = $e->getMessage();
}

// Événements à venir
try {
    $stmt = $pdo->query('
        SELECT COUNT(*) as count
        FROM evenements
        WHERE date_debut >= CURDATE()
    ');
    $evenements_a_venir = $stmt->fetch()['count'];
} catch(PDOException $e) {
    $evenements_a_venir = 0;
}

// Taux de remplissage des sessions
try {
    $stmt = $pdo->query('
        SELECT 
            COUNT(DISTINCT i.id_session) as sessions_avec_inscriptions,
            COUNT(DISTINCT s.id_session) as total_sessions
        FROM session_formation s
        LEFT JOIN inscriptionns i ON s.id_session = i.id_session
    ');
    $taux_data = $stmt->fetch();
    $taux_remplissage = $taux_data['total_sessions'] > 0 
        ? round(($taux_data['sessions_avec_inscriptions'] / $taux_data['total_sessions']) * 100, 2)
        : 0;
} catch(PDOException $e) {
    $taux_remplissage = 0;
    $taux_data = ['sessions_avec_inscriptions' => 0, 'total_sessions' => 0];
}

// Nouvelles inscriptions cette semaine
try {
    $stmt = $pdo->query('
        SELECT COUNT(*) as count
        FROM utilisateur
        WHERE date_inscription >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ');
    $nouvelles_inscriptions = $stmt->fetch()['count'];
} catch(PDOException $e) {
    $nouvelles_inscriptions = 0;
}

// Statistiques formations
try {
    $total_formations = $pdo->query('SELECT COUNT(*) FROM formation')->fetchColumn();
    $formations_actives = $pdo->query("SELECT COUNT(*) FROM formation WHERE statut = 'active'")->fetchColumn();
} catch(PDOException $e) {
    $total_formations = 0;
    $formations_actives = 0;
}

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Learnify</title>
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
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffeeba;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        .stat-card h3 {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-number {
            font-size: 42px;
            font-weight: bold;
            color: #2f3e46;
            margin-bottom: 10px;
        }
        
        .stat-icon {
            font-size: 40px;
            opacity: 0.2;
            float: right;
            margin-top: -60px;
        }
        
        .chart-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }
        
        .chart-container h2 {
            margin-bottom: 20px;
            color: #2f3e46;
            font-size: 20px;
            border-bottom: 2px solid #52b788;
            padding-bottom: 10px;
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
        
        tr:last-child td {
            border-bottom: none;
        }
        
        .progress-bar {
            width: 100%;
            height: 30px;
            background: #eee;
            border-radius: 15px;
            overflow: hidden;
            margin-top: 10px;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #52b788 0%, #2d6a4f 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            transition: 0.3s;
        }
        
        .two-cols {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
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
        
        @media (max-width: 768px) {
            .two-cols {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <h1><i class="fas fa-chart-bar"></i> Statistiques Avancées</h1>
    <a href="admin.php" class="back-btn"><i class="fas fa-arrow-left"></i> Retour au Dashboard</a>
</div>

<div class="container">
    
    <?php if(isset($error_formations)): ?>
        <div class="alert">
            <i class="fas fa-exclamation-triangle"></i> 
            Note: Erreur lors du chargement des formations populaires. 
            <?php echo htmlspecialchars($error_formations); ?>
        </div>
    <?php endif; ?>
    
    <!-- Stats principales -->
    <h2 style="margin-bottom: 20px; color: #2f3e46;"><i class="fas fa-tachometer-alt"></i> Vue d'ensemble</h2>
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Nouvelles inscriptions (7j)</h3>
            <div class="stat-number"><?php echo $nouvelles_inscriptions; ?></div>
            <i class="fas fa-user-plus stat-icon" style="color: #2196f3;"></i>
        </div>
        
        <div class="stat-card">
            <h3>Événements à venir</h3>
            <div class="stat-number"><?php echo $evenements_a_venir; ?></div>
            <i class="fas fa-calendar-check stat-icon" style="color: #9c27b0;"></i>
        </div>
        
        <div class="stat-card">
            <h3>Taux de remplissage</h3>
            <div class="stat-number"><?php echo $taux_remplissage; ?>%</div>
            <i class="fas fa-percentage stat-icon" style="color: #ff9800;"></i>
        </div>
        
        <div class="stat-card">
            <h3>Sessions actives</h3>
            <div class="stat-number"><?php echo $taux_data['sessions_avec_inscriptions']; ?></div>
            <i class="fas fa-chalkboard-teacher stat-icon" style="color: #f44336;"></i>
        </div>
        
        <div class="stat-card">
            <h3>Total Formations</h3>
            <div class="stat-number"><?php echo $total_formations; ?></div>
            <i class="fas fa-book stat-icon" style="color: #00bcd4;"></i>
        </div>
        
        <div class="stat-card">
            <h3>Formations Actives</h3>
            <div class="stat-number"><?php echo $formations_actives; ?></div>
            <i class="fas fa-check-circle stat-icon" style="color: #4caf50;"></i>
        </div>
    </div>
    
    <div class="two-cols">
        <!-- Utilisateurs par rôle -->
        <div class="chart-container">
            <h2><i class="fas fa-users"></i> Répartition des utilisateurs</h2>
            <?php if(count($users_by_role) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Rôle</th>
                        <th>Nombre</th>
                        <th>Pourcentage</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $total_users_stat = array_sum(array_column($users_by_role, 'count'));
                    foreach($users_by_role as $role): 
                        $percentage = $total_users_stat > 0 ? round(($role['count'] / $total_users_stat) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><strong><?php echo ucfirst(htmlspecialchars($role['role'])); ?></strong></td>
                        <td><?php echo $role['count']; ?></td>
                        <td>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $percentage; ?>%">
                                    <?php echo $percentage; ?>%
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <p>Aucune donnée disponible</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Top 5 formations -->
        <div class="chart-container">
            <h2><i class="fas fa-fire"></i> Top 5 Formations</h2>
            <?php if(count($top_formations) > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Formation</th>
                        <th style="text-align: center;">Inscriptions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($top_formations as $formation): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($formation['titre']); ?></td>
                        <td style="text-align: center;">
                            <strong style="color: #52b788; font-size: 18px;">
                                <?php echo $formation['inscriptions']; ?>
                            </strong>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <p>Aucune formation disponible</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Inscriptions par mois -->
    <?php if(count($inscriptions_par_mois) > 0): ?>
    <div class="chart-container">
        <h2><i class="fas fa-chart-line"></i> Évolution des inscriptions (6 derniers mois)</h2>
        <table>
            <thead>
                <tr>
                    <th>Mois</th>
                    <th style="text-align: center;">Nombre d'inscriptions</th>
                    <th>Graphique</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $max_inscriptions = max(array_column($inscriptions_par_mois, 'count'));
                $mois_fr = [
                    'January' => 'Janvier', 'February' => 'Février', 'March' => 'Mars',
                    'April' => 'Avril', 'May' => 'Mai', 'June' => 'Juin',
                    'July' => 'Juillet', 'August' => 'Août', 'September' => 'Septembre',
                    'October' => 'Octobre', 'November' => 'Novembre', 'December' => 'Décembre'
                ];
                
                foreach($inscriptions_par_mois as $mois): 
                    $percentage = $max_inscriptions > 0 ? ($mois['count'] / $max_inscriptions) * 100 : 0;
                    $date_obj = date('F Y', strtotime($mois['mois'] . '-01'));
                    $mois_en = date('F', strtotime($mois['mois'] . '-01'));
                    $annee = date('Y', strtotime($mois['mois'] . '-01'));
                    $mois_traduit = $mois_fr[$mois_en] . ' ' . $annee;
                ?>
                <tr>
                    <td><strong><?php echo $mois_traduit; ?></strong></td>
                    <td style="text-align: center;">
                        <strong style="font-size: 18px; color: #2f3e46;">
                            <?php echo $mois['count']; ?>
                        </strong>
                    </td>
                    <td>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $percentage; ?>%">
                                <?php echo $mois['count']; ?> inscriptions
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="chart-container">
        <h2><i class="fas fa-chart-line"></i> Évolution des inscriptions</h2>
        <div class="empty-state">
            <i class="fas fa-chart-line"></i>
            <p>Pas encore de données d'inscription pour les 6 derniers mois</p>
        </div>
    </div>
    <?php endif; ?>
    
</div>

</body>
</html>