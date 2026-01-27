

<?php
session_start();
require 'config.php';

// Vérifier si utilisateur connecté
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}

// Récupérer les infos de l'utilisateur connecté
$stmt = $pdo->prepare('SELECT * FROM utilisateur WHERE id_user = ?');
$stmt->execute([$_SESSION['id_user']]);
$user = $stmt->fetch();

// Vérifier si c'est un admin
if (!$user || $user['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// ===== STATISTIQUES =====
try {
    // Compter utilisateurs
    $total_users = $pdo->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
    
    // Compter sessions
    $total_sessions = $pdo->query('SELECT COUNT(*) FROM session_formation')->fetchColumn();
    
    // Compter inscriptions
    $total_inscriptions = $pdo->query('SELECT COUNT(*) FROM inscriptionns')->fetchColumn();
    
    // Compter événements
    $total_events = $pdo->query('SELECT COUNT(*) FROM evenements')->fetchColumn();
    
} catch(PDOException $e) {
    $total_users = 0;
    $total_sessions = 0;
    $total_inscriptions = 0;
    $total_events = 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Learnify</title>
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
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #2f3e46 0%, #1a252b 100%);
            color: white;
            padding: 20px 40px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header h1 {
            font-size: 28px;
            margin-bottom: 5px;
        }
        
        .header p {
            opacity: 0.8;
            font-size: 14px;
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
        }
        
        /* Welcome */
        .welcome {
            background: linear-gradient(135deg, #52b788 0%, #2d6a4f 100%);
            color: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .welcome h2 {
            font-size: 24px;
            margin-bottom: 10px;
        }
        
        /* Stats Grid */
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
            letter-spacing: 1px;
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
        
        .stat-card:nth-child(1) .stat-number,
        .stat-card:nth-child(1) .stat-icon { color: #2196f3; }
        
        .stat-card:nth-child(2) .stat-number,
        .stat-card:nth-child(2) .stat-icon { color: #9c27b0; }
        
        .stat-card:nth-child(3) .stat-number,
        .stat-card:nth-child(3) .stat-icon { color: #ff9800; }
        
        .stat-card:nth-child(4) .stat-number,
        .stat-card:nth-child(4) .stat-icon { color: #f44336; }
        
        /* Menu */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .menu-item {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #2f3e46;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: 0.3s;
        }
        
        .menu-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            background: #52b788;
            color: white;
        }
        
        .menu-item i {
            font-size: 40px;
            margin-bottom: 15px;
            display: block;
        }
        
        .menu-item h3 {
            font-size: 16px;
        }
        
        .logout-btn {
            background: #f44336;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 30px;
            display: inline-block;
            text-decoration: none;
        }
        
        .logout-btn:hover {
            background: #d32f2f;
        }
    </style>
</head>
<body>

<!-- Header -->
<div class="header">
    <h1>🎓 Learnify - Administration</h1>
    <p>Tableau de bord administrateur</p>
</div>

<!-- Container -->
<div class="container">
    
    <!-- Welcome -->
    <div class="welcome">
        <h2>👋 Bienvenue, <?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?> !</h2>
        <p>Email: <?php echo htmlspecialchars($user['email']); ?></p>
    </div>
    
    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Utilisateurs</h3>
            <div class="stat-number"><?php echo $total_users; ?></div>
            <i class="fas fa-users stat-icon"></i>
        </div>
        
        <div class="stat-card">
            <h3>Sessions</h3>
            <div class="stat-number"><?php echo $total_sessions; ?></div>
            <i class="fas fa-chalkboard-teacher stat-icon"></i>
        </div>
        
        <div class="stat-card">
            <h3>Inscriptions</h3>
            <div class="stat-number"><?php echo $total_inscriptions; ?></div>
            <i class="fas fa-user-graduate stat-icon"></i>
        </div>
        
        <div class="stat-card">
            <h3>Événements</h3>
            <div class="stat-number"><?php echo $total_events; ?></div>
            <i class="fas fa-calendar-alt stat-icon"></i>
        </div>
    </div>
    
    <!-- Menu -->
    <h2 style="margin-bottom: 20px; color: #2f3e46;">⚙️ Gestion</h2>
    <div class="menu-grid">
        <!-- ✅ LIENS CORRECTS VERS LES VRAIES PAGES -->
        <a href="gestion_users.php" class="menu-item">
            <i class="fas fa-users"></i>
            <h3>Gérer les utilisateurs</h3>
        </a>
        
        <a href="gestion_sessions.php" class="menu-item">
            <i class="fas fa-chalkboard-teacher"></i>
            <h3>Gérer les sessions</h3>
        </a>
        
        <a href="gestion_inscriptions.php" class="menu-item">
            <i class="fas fa-user-graduate"></i>
            <h3>Gérer les inscriptions</h3>
        </a>
        
        <a href="gestion_evenements.php" class="menu-item">
            <i class="fas fa-calendar-alt"></i>
            <h3>Gérer les événements</h3>
        </a>
        
        <a href="statistiques.php" class="menu-item">
            <i class="fas fa-chart-bar"></i>
            <h3>Statistiques</h3>
        </a>
        
        <a href="parametres.php" class="menu-item">
            <i class="fas fa-cog"></i>
            <h3>Paramètres</h3>
        </a>
    </div>
    
    <center>
        <a href="logout.php" class="logout-btn">
            <i class="fas fa-sign-out-alt"></i> Déconnexion
        </a>
    </center>
    
</div>

</body>
</html>



