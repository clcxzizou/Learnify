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

// Traitement modification profil admin
if (isset($_POST['update_profile'])) {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $email = $_POST['email'];
    
    try {
        $stmt = $pdo->prepare('UPDATE utilisateur SET nom = ?, prenom = ?, email = ? WHERE id_user = ?');
        $stmt->execute([$nom, $prenom, $email, $_SESSION['id_user']]);
        $success = "Profil mis à jour avec succès !";
        
        // Recharger les données
        $stmt = $pdo->prepare('SELECT * FROM utilisateur WHERE id_user = ?');
        $stmt->execute([$_SESSION['id_user']]);
        $user = $stmt->fetch();
    } catch(PDOException $e) {
        $error = "Erreur : " . $e->getMessage();
    }
}

// Traitement changement mot de passe
if (isset($_POST['change_password'])) {
    $old_password = $_POST['old_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($old_password, $user['mot_de_passe'])) {
        if ($new_password === $confirm_password) {
            $hashed = password_hash($new_password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare('UPDATE utilisateur SET mot_de_passe = ? WHERE id_user = ?');
                $stmt->execute([$hashed, $_SESSION['id_user']]);
                $success_pwd = "Mot de passe changé avec succès !";
            } catch(PDOException $e) {
                $error_pwd = "Erreur : " . $e->getMessage();
            }
        } else {
            $error_pwd = "Les mots de passe ne correspondent pas !";
        }
    } else {
        $error_pwd = "Ancien mot de passe incorrect !";
    }
}

// Statistiques système
$total_users = $pdo->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
$total_sessions = $pdo->query('SELECT COUNT(*) FROM session_formation')->fetchColumn();
$total_inscriptions = $pdo->query('SELECT COUNT(*) FROM inscriptionns')->fetchColumn();
$total_events = $pdo->query('SELECT COUNT(*) FROM evenements')->fetchColumn();

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres</title>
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
            max-width: 1000px;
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
        
        .settings-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        
        .settings-section h2 {
            margin-bottom: 20px;
            color: #2f3e46;
            border-bottom: 2px solid #52b788;
            padding-bottom: 10px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #2f3e46;
        }
        
        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #52b788;
        }
        
        .btn-submit {
            background: #52b788;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: 0.3s;
        }
        
        .btn-submit:hover {
            background: #2d6a4f;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #52b788;
        }
        
        .info-item strong {
            display: block;
            color: #666;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .info-item span {
            font-size: 20px;
            font-weight: bold;
            color: #2f3e46;
        }
    </style>
</head>
<body>

<div class="header">
    <h1><i class="fas fa-cog"></i> Paramètres du Système</h1>
    <a href="admin.php" class="back-btn"><i class="fas fa-arrow-left"></i> Retour au Dashboard</a>
</div>

<div class="container">
    
    <!-- Informations système -->
    <div class="settings-section">
        <h2><i class="fas fa-info-circle"></i> Informations du Système</h2>
        <div class="info-grid">
            <div class="info-item">
                <strong>Total Utilisateurs</strong>
                <span><?php echo $total_users; ?></span>
            </div>
            <div class="info-item">
                <strong>Total Sessions</strong>
                <span><?php echo $total_sessions; ?></span>
            </div>
            <div class="info-item">
                <strong>Total Inscriptions</strong>
                <span><?php echo $total_inscriptions; ?></span>
            </div>
            <div class="info-item">
                <strong>Total Événements</strong>
                <span><?php echo $total_events; ?></span>
            </div>
        </div>
    </div>
    
    <!-- Profil Admin -->
    <div class="settings-section">
        <h2><i class="fas fa-user-shield"></i> Mon Profil Administrateur</h2>
        
        <?php if(isset($success)): ?>
            <div class="alert success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error)): ?>
            <div class="alert error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label><i class="fas fa-user"></i> Nom</label>
                <input type="text" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-user"></i> Prénom</label>
                <input type="text" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-envelope"></i> Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            
            <button type="submit" name="update_profile" class="btn-submit">
                <i class="fas fa-save"></i> Mettre à jour le profil
            </button>
        </form>
    </div>
    
    <!-- Changement mot de passe -->
    <div class="settings-section">
        <h2><i class="fas fa-lock"></i> Changer le Mot de Passe</h2>
        
        <?php if(isset($success_pwd)): ?>
            <div class="alert success"><?php echo $success_pwd; ?></div>
        <?php endif; ?>
        
        <?php if(isset($error_pwd)): ?>
            <div class="alert error"><?php echo $error_pwd; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label><i class="fas fa-key"></i> Ancien Mot de Passe</label>
                <input type="password" name="old_password" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-key"></i> Nouveau Mot de Passe</label>
                <input type="password" name="new_password" required>
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-key"></i> Confirmer le Nouveau Mot de Passe</label>
                <input type="password" name="confirm_password" required>
            </div>
            
            <button type="submit" name="change_password" class="btn-submit">
                <i class="fas fa-lock"></i> Changer le mot de passe
            </button>
        </form>
    </div>
    
    <!-- Actions système -->
    <div class="settings-section">
        <h2><i class="fas fa-tools"></i> Actions Système</h2>
        <p style="margin-bottom: 15px; color: #666;">Gérez la plateforme et effectuez des actions administratives.</p>
        
        <a href="gestion_users.php" class="btn-submit" style="display: inline-block; text-decoration: none; margin-right: 10px;">
            <i class="fas fa-users"></i> Gérer les Utilisateurs
        </a>
        
        <a href="statistiques.php" class="btn-submit" style="display: inline-block; text-decoration: none; background: #2196f3;">
            <i class="fas fa-chart-bar"></i> Voir les Statistiques
        </a>
    </div>
    
</div>

</body>
</html>