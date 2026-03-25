<?php
// index.php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if($auth->isLoggedIn()) {
    header("Location: chat.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Sécurisé</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="hero">
            <h1>Chat Sécurisé</h1>
            <p>Messages chiffrés de bout en bout</p>
            <div class="buttons">
                <a href="login.php" class="btn btn-primary">Se connecter</a>
                <a href="register.php" class="btn btn-secondary">S'inscrire</a>
            </div>
        </div>
    </div>
</body>
</html>