<?php
// admin.php
require_once 'config/database.php';
require_once 'includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if(!$auth->isLoggedIn() || !$auth->isAdmin()) {
    header("Location: login.php");
    exit();
}

// Gérer le blocage/déblocage
if(isset($_POST['block_user'])) {
    $auth->blockUser($_POST['user_id']);
    header("Location: admin.php");
    exit();
}

if(isset($_POST['unblock_user'])) {
    $auth->unblockUser($_POST['user_id']);
    header("Location: admin.php");
    exit();
}

$users = $auth->getAllUsers();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Gestion des utilisateurs</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <div class="admin-container">
            <div class="admin-header">
                <h2>Panel d'administration</h2>
                <div class="admin-actions">
                    <a href="chat.php" class="btn btn-primary">Retour au chat</a>
                    <a href="logout.php" class="btn btn-logout">Déconnexion</a>
                </div>
            </div>
            
            <h3>Gestion des utilisateurs</h3>
            <table class="user-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom d'utilisateur</th>
                        <th>Date d'inscription</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($users as $user): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo $user['created_at']; ?></td>
                        <td>
                            <?php if($user['is_blocked']): ?>
                                <span class="badge badge-blocked">Bloqué</span>
                            <?php else: ?>
                                <span class="badge badge-active">Actif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($user['is_blocked']): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="unblock_user" class="btn btn-success">Débloquer</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <button type="submit" name="block_user" class="btn btn-danger">Bloquer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>