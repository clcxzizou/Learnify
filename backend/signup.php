<?php $connect = new mysqli("localhost", "root", "", "learnify");

$username = $_POST['username'];
$email = $_POST['email'];
$password = $_POST['password'];


$sql = "INSERT INTO utilisateur (nom, email, mot_de_passe) VALUES
($username, $email, $password)";

$res = $connect->prepare($sql);
if ($res){
    echo "utilisateur enregistré avec succées";
}
else{
    echo "erreur : " . mysql_error();
}

mysql_close($connect)
?>