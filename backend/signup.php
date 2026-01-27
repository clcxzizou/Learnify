<?php

require "config.php"; 


    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm = $_POST['confirm'];
    $role = $_POST['role'];

   
   if (isset($_POST['password'], $_POST['confirm'])) {
    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    if ($password !== $confirm) {
        echo "Les mots de passe ne correspondent pas !";
    } else {
        echo "Tout est bon ✅";
    }
}

   
    $stmt = $pdo->prepare("SELECT * FROM utilisateur WHERE nom = :u OR email = :e");
    $stmt->execute([
        'u' => $username,
        'e' => $email
    ]);

    if ($stmt->fetch()) {
        die("Nom d'utilisateur ou email déjà utilisé");
    }

   
    $hash = password_hash($password, PASSWORD_DEFAULT);

    
    $stmt = $pdo->prepare(
        "INSERT INTO utilisateur (nom, email, mot_de_passe,	date_inscription, role) 
         VALUES (:u, :e, :p, :d, :r)"
    );
    $stmt->execute([
        'u' => $username,
        'e' => $email,
        'p' => $hash,
        'd' => date("Y-m-d H:i:s"),
        'r' => $role,
    ]);

    echo "Inscription réussie ! Vous pouvez maintenant <a href='http://localhost/learnify/login.html'>vous connecter</a>.";

?>


