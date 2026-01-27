
<?php
require "config.php";
require 'init.php';

// Récupération des données du formulaire
$email = $_POST["email"] ?? '';
$password = $_POST["password"] ?? '';

if(!$email || !$password){
    echo "Veuillez remplir tous les champs !";
    exit;
}

// Vérifier si l'utilisateur existe
$stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if($user && password_verify($password, $user["mot_de_passe"])){

    // ✅ AJOUT : Stocker l'id_user en session (TRÈS IMPORTANT !)
    $_SESSION['id_user'] = $user['id_user'];  // ← LIGNE AJOUTÉE
    $_SESSION['role'] = $user['role'];
    $_SESSION['nom'] = $user['nom'];
    $_SESSION['is_logged'] = true;

    // Vérifier le rôle en minuscule
    $role = strtolower($_SESSION['role']);

    if($role === 'apprenant'){
        header('Location: http://localhost/learnify/backend/accueil.php');
        exit;
    }
    elseif($role === 'formateur'){
        header('Location: http://localhost/learnify/backend/teacher_dashboard.php');
        exit;
    }
    elseif($role === 'admin'){
        header('Location: http://localhost/learnify/backend/admin_pannel.php');  // ← CHANGÉ admin_pannel.php en admin.php
        exit;
    }
    else {
        echo "Rôle inconnu !";
        exit;
    }

} else {
    echo "Identifiants incorrects !";
}
