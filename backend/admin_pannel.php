<?php
require 'config.php';
require 'init.php';


$stmt = $pdo->prepare('select * from utilisateur where id_user = ?');
$stmt->execute([$_SESSION['id_user']]);
$user = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Learnify</title>
    <link rel="stylesheet" href="assets/admin_style.css">
    <style>
        /* ===== Global ===== */
        * { margin:0; padding:0; box-sizing:border-box; font-family: 'Arial', sans-serif; }
        body { display:flex; min-height:100vh; background:#f4f7f9; }
        
        /* ===== Sidebar ===== */
        .sidebar {
            width: 220px;
            background:#2f3e46;
            color:white;
            display:flex;
            flex-direction:column;
            padding:20px 0;
        }
        .sidebar h2 { text-align:center; margin-bottom:20px; }
        .sidebar ul { list-style:none; }
        .sidebar ul li { padding:15px 20px; cursor:pointer; transition:0.3s; }
        .sidebar ul li:hover { background:#354f52; }
        
        /* ===== Main Content ===== */
        .main-content { flex:1; padding:20px; }
        .navbar {
            height:60px;
            background:white;
            display:flex;
            align-items:center;
            justify-content:flex-end;
            padding:0 20px;
            box-shadow:0 2px 5px rgba(0,0,0,0.1);
            margin-bottom:20px;
        }
        .navbar img { width:40px; height:40px; border-radius:50%; margin-left:10px; }
        .navbar span { font-weight:bold; margin-left:10px; }
        
        /* ===== Cards ===== */
        .cards { display:flex; gap:20px; flex-wrap:wrap; }
        .card {
            background:white;
            flex:1 1 200px;
            padding:20px;
            border-radius:10px;
            box-shadow:0 3px 8px rgba(0,0,0,0.1);
            transition:0.3s;
        }
        .card:hover { box-shadow:0 6px 12px rgba(0,0,0,0.15); }
        .card h3 { margin-bottom:10px; color:#2f3e46; }
        .card p { color:#555; }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h2>Admin Panel</h2>
    <ul>
        <li>Dashboard</li>
        <li>Gestion Users</li>
        <li>Gestion Formations</li>
        
    </ul>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Navbar -->
    <div class="navbar">
        <span><?php echo htmlspecialchars($user['nom']); ?></span>
        <img src="uploads/<?php echo htmlspecialchars($user['photo']); ?>" alt="avatar">
    </div>

    <h1>Bienvenue <?php echo htmlspecialchars($user['nom']); ?> !</h1>
    <p>Voici le tableau de bord de votre plateforme Learnify.</p>

    <!-- Exemple de Cards -->
    <div class="cards">
        <div class="card">
            <h3>Utilisateurs</h3>
            <p>Nombre total : 120</p>
        </div>
        <div class="card">
            <h3>Formations</h3>
            <p>Nombre total : 45</p>
        </div>
        <div class="card">
            <h3>Certifications</h3>
            <p>Nombre total : 30</p>
        </div>
        <div class="card">
            <h3>Messages</h3>
            <p>Messages en attente : 8</p>
        </div>
    </div>
</div>

</body>
</html>
