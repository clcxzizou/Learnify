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
        $stmt = $pdo->prepare('DELETE FROM utilisateur WHERE id_user = ?');
        $stmt->execute([$id_delete]);
        $success = "Utilisateur supprimé avec succès !";
    } catch(PDOException $e) {
        $error = "Erreur lors de la suppression : " . $e->getMessage();
    }
}

// Traitement modification de rôle
if (isset($_POST['change_role'])) {
    $id_user = $_POST['id_user'];
    $new_role = $_POST['new_role'];
    try {
        $stmt = $pdo->prepare('UPDATE utilisateur SET role = ? WHERE id_user = ?');
        $stmt->execute([$new_role, $id_user]);
        $success = "Rôle modifié avec succès !";
    } catch(PDOException $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Récupérer tous les utilisateurs
$stmt = $pdo->query('SELECT * FROM utilisateur ORDER BY date_inscription DESC');
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs</title>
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
        }
        
        .stat-card .number {
            font-size: 32px;
            font-weight: bold;
            color: #2f3e46;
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
        
        .badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        
        .badge.admin {
            background: #ff9800;
            color: white;
        }
        
        .badge.formateur {
            background: #9c27b0;
            color: white;
        }
        
        .badge.apprenant {
            background: #2196f3;
            color: white;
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
        
        .btn-edit {
            background: #2196f3;
            color: white;
        }
        
        .btn-edit:hover {
            background: #1976d2;
        }
        
        select {
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 5px;
            margin-right: 5px;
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
    </style>
</head>
<body>

<div class="header">
    <h1><i class="fas fa-users"></i> Gestion des Utilisateurs</h1>
    <a href="admin.php" class="back-btn"><i class="fas fa-arrow-left"></i> Retour au Dashboard</a>
</div>

<div class="container">
    
    <?php if(isset($success)): ?>
        <div class="alert success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if(isset($error)): ?>
        <div class="alert error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Statistiques -->
    <div class="stats">
        <div class="stat-card">
            <h3>Total Utilisateurs</h3>
            <div class="number"><?php echo count($users); ?></div>
        </div>
        <div class="stat-card">
            <h3>Apprenants</h3>
            <div class="number"><?php echo count(array_filter($users, fn($u) => strtolower($u['role']) === 'apprenant')); ?></div>
        </div>
        <div class="stat-card">
            <h3>Formateurs</h3>
            <div class="number"><?php echo count(array_filter($users, fn($u) => strtolower($u['role']) === 'formateur')); ?></div>
        </div>
        <div class="stat-card">
            <h3>Administrateurs</h3>
            <div class="number"><?php echo count(array_filter($users, fn($u) => strtolower($u['role']) === 'admin')); ?></div>
        </div>
    </div>
    
    <!-- Recherche -->
    <div class="search-box">
        <input type="text" id="searchInput" placeholder="🔍 Rechercher par nom, prénom ou email..." onkeyup="searchTable()">
    </div>
    
    <!-- Table -->
    <div class="table-container">
        <table id="usersTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Rôle</th>
                    <th>Date d'inscription</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td><?php echo $u['id_user']; ?></td>
                    <td><?php echo htmlspecialchars($u['nom']); ?></td>
                    <td><?php echo htmlspecialchars($u['prenom']); ?></td>
                    <td><?php echo htmlspecialchars($u['email']); ?></td>
                    <td>
                        <span class="badge <?php echo strtolower($u['role']); ?>">
                            <?php echo ucfirst($u['role']); ?>
                        </span>
                    </td>
                    <td><?php echo date('d/m/Y', strtotime($u['date_inscription'])); ?></td>
                    <td>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="id_user" value="<?php echo $u['id_user']; ?>">
                            <select name="new_role">
                                <option value="apprenant" <?php if($u['role'] === 'apprenant') echo 'selected'; ?>>Apprenant</option>
                                <option value="formateur" <?php if($u['role'] === 'formateur') echo 'selected'; ?>>Formateur</option>
                                <option value="admin" <?php if($u['role'] === 'admin') echo 'selected'; ?>>Admin</option>
                            </select>
                            <button type="submit" name="change_role" class="btn btn-edit">
                                <i class="fas fa-edit"></i> Modifier
                            </button>
                        </form>
                        
                        <?php if($u['id_user'] != $_SESSION['id_user']): ?>
                        <a href="?delete=<?php echo $u['id_user']; ?>" 
                           class="btn btn-danger" 
                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')">
                            <i class="fas fa-trash"></i> Supprimer
                        </a>
                        <?php endif; ?>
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
    const table = document.getElementById('usersTable');
    const tr = table.getElementsByTagName('tr');
    
    for (let i = 1; i < tr.length; i++) {
        let td = tr[i].getElementsByTagName('td');
        let found = false;
        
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