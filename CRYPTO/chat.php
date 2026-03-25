<?php
// chat.php
require_once 'config/database.php';
require_once 'includes/auth.php';
require_once 'includes/encryption.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);

if(!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$encryption = new Encryption();
$algorithms = $encryption->getAvailableAlgorithms();

// Variables pour le déchiffrement
$decrypted_message = null;
$decrypt_error = null;
$current_message = null;

// Envoyer un message avec clé et algorithme
if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $titre = htmlspecialchars($_POST['titre']);
    $contenu = $_POST['contenu'];
    $cle = $_POST['cle_chiffrement'];
    $algorithme = $_POST['algorithme'];
    $id_user = $_SESSION['user_id'];
    
    // Vérifier que la clé a au moins 6 caractères
    if(strlen($cle) < 6) {
        $error = "La clé de chiffrement doit contenir au moins 6 caractères";
    } else {
        // Chiffrer le message avec la clé et l'algorithme
        $contenu_chiffre = $encryption->encrypt($contenu, $cle, $algorithme);
        
        // Récupérer l'ID de l'algorithme
        $algo_query = "SELECT id FROM algorithmes WHERE libelle = :algo";
        $algo_stmt = $db->prepare($algo_query);
        $algo_stmt->bindParam(':algo', $algorithme);
        $algo_stmt->execute();
        $algo_row = $algo_stmt->fetch(PDO::FETCH_ASSOC);
        $id_algorithme = $algo_row['id'];
        
        // Stocker dans la base de données
        $query = "INSERT INTO message (titre, contenu_chiffre, cle_chiffrement, id_user, id_algorithme) 
                  VALUES (:titre, :contenu, :cle, :id_user, :id_algorithme)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':titre', $titre);
        $stmt->bindParam(':contenu', $contenu_chiffre);
        $stmt->bindParam(':cle', $cle);
        $stmt->bindParam(':id_user', $id_user);
        $stmt->bindParam(':id_algorithme', $id_algorithme);
        
        if($stmt->execute()) {
            $success = "Message envoyé avec succès !";
        } else {
            $error = "Erreur lors de l'envoi du message";
        }
    }
}

// Déchiffrer un message
if(isset($_POST['decrypt_message'])) {
    $message_id = $_POST['message_id'];
    $cle = $_POST['cle_dechiffrement'];
    
    // Récupérer le message
    $query = "SELECT m.*, a.libelle as algorithme_nom 
              FROM message m 
              JOIN algorithmes a ON m.id_algorithme = a.id 
              WHERE m.id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $message_id);
    $stmt->execute();
    $current_message = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($current_message) {
        // Déchiffrer le message avec la clé fournie
        $decrypted = $encryption->decrypt(
            $current_message['contenu_chiffre'], 
            $cle, 
            $current_message['algorithme_nom']
        );
        
        if($decrypted === false) {
            $decrypt_error = "Erreur de déchiffrement : Clé incorrecte !";
        } else {
            $decrypted_message = $decrypted;
        }
    }
}

// Compter le nombre de messages envoyés par l'utilisateur
$query = "SELECT COUNT(*) as total FROM message WHERE id_user = :id_user";
$stmt = $db->prepare($query);
$stmt->bindParam(':id_user', $_SESSION['user_id']);
$stmt->execute();
$message_count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Récupérer tous les messages
$query = "SELECT m.*, u.username, a.libelle as algorithme_nom 
          FROM message m 
          JOIN utilisateur u ON m.id_user = u.id 
          JOIN algorithmes a ON m.id_algorithme = a.id 
          ORDER BY m.date_envoi DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Sécurisé - <?php echo htmlspecialchars($_SESSION['username']); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .message-card {
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        .message-card:hover {
            transform: translateX(5px);
            border-left: 4px solid #667eea;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .badge-count {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 14px;
            display: inline-block;
            margin-top: 5px;
        }
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            animation: fadeIn 0.3s;
        }
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 30px;
            border-radius: 10px;
            width: 80%;
            max-width: 500px;
            animation: slideDown 0.3s;
        }
        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            color: #999;
        }
        .close:hover {
            color: #333;
        }
        .decrypted-content {
            background: #e8f5e9;
            padding: 15px;
            border-radius: 5px;
            margin-top: 15px;
            border-left: 4px solid #4caf50;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <div class="chat-header">
            <div>
                <h2>🔐 Chat Sécurisé</h2>
                <div class="badge-count">
                    📊 Messages envoyés: <?php echo $message_count; ?>
                </div>
            </div>
            <div class="user-info">
                <span>👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <?php if($auth->isAdmin()): ?>
                    <a href="admin.php" class="btn btn-admin">👑 Admin</a>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-logout">🚪 Déconnexion</a>
            </div>
        </div>
        
        <!-- Formulaire d'envoi de message -->
        <div class="message-form">
            <h3>✏️ Nouveau message chiffré</h3>
            <?php if(isset($error)): ?>
                <div class="alert alert-error">❌ <?php echo $error; ?></div>
            <?php endif; ?>
            <?php if(isset($success)): ?>
                <div class="alert alert-success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>📌 Titre du message</label>
                    <input type="text" name="titre" required placeholder="Saisissez le titre...">
                </div>
                <div class="form-group">
                    <label>💬 Message à chiffrer</label>
                    <textarea name="contenu" rows="4" required placeholder="Saisissez votre message..."></textarea>
                </div>
                <div class="form-group">
                    <label>🔑 Clé de chiffrement</label>
                    <input type="password" name="cle_chiffrement" required placeholder="Minimum 6 caractères">
                    <small style="color: #666;">⚠️ Gardez cette clé précieusement ! Elle sera nécessaire pour déchiffrer le message.</small>
                </div>
                <div class="form-group">
                    <label>⚙️ Algorithme de chiffrement</label>
                    <select name="algorithme" required>
                        <?php foreach($algorithms as $key => $value): ?>
                            <option value="<?php echo $key; ?>"><?php echo $value; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="send_message" class="btn btn-primary">
                    🔒 Chiffrer et envoyer
                </button>
            </form>
        </div>
        
        <!-- Liste des messages -->
        <div class="messages-list">
            <h3>📩 Messages reçus (Cliquez sur un message pour le déchiffrer)</h3>
            <?php if(count($messages) == 0): ?>
                <div class="alert alert-info">📭 Aucun message pour le moment</div>
            <?php else: ?>
                <?php foreach($messages as $message): ?>
                    <div class="message-card" onclick="openDecryptModal(<?php echo $message['id']; ?>, '<?php echo htmlspecialchars($message['titre']); ?>', '<?php echo htmlspecialchars($message['username']); ?>', '<?php echo htmlspecialchars($message['algorithme_nom']); ?>', '<?php echo htmlspecialchars($message['date_envoi']); ?>')">
                        <div class="message-header">
                            <strong>📌 <?php echo htmlspecialchars($message['titre']); ?></strong>
                            <small>👤 De: <?php echo htmlspecialchars($message['username']); ?></small>
                            <small>📅 Date: <?php echo date('d/m/Y H:i', strtotime($message['date_envoi'])); ?></small>
                            <small>🔒 Algorithme: <?php echo htmlspecialchars($message['algorithme_nom']); ?></small>
                        </div>
                        <div class="message-content">
                            <span style="color: #666;">🔐 [Message chiffré] - Cliquez pour déchiffrer avec votre clé</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Modal pour le déchiffrement -->
    <div id="decryptModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeDecryptModal()">&times;</span>
            <h3>🔓 Déchiffrement du message</h3>
            <div id="messageInfo"></div>
            
            <form method="POST" action="" id="decryptForm">
                <input type="hidden" name="message_id" id="message_id">
                <div class="form-group">
                    <label>🔑 Clé de déchiffrement</label>
                    <input type="password" name="cle_dechiffrement" id="cle_dechiffrement" 
                           required placeholder="Entrez la clé utilisée pour le chiffrement">
                    <small>💡 La clé doit être identique à celle utilisée lors du chiffrement</small>
                </div>
                <button type="submit" name="decrypt_message" class="btn btn-primary">
                    🔓 Déchiffrer le message
                </button>
            </form>
            
            <?php if($decrypted_message): ?>
                <div class="decrypted-content">
                    <strong>✅ Message déchiffré :</strong>
                    <div style="margin-top: 10px; padding: 10px; background: white; border-radius: 5px;">
                        <?php echo nl2br(htmlspecialchars($decrypted_message)); ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <?php if($decrypt_error): ?>
                <div class="alert alert-error" style="margin-top: 15px;">
                    ❌ <?php echo $decrypt_error; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function openDecryptModal(id, titre, username, algorithme, date) {
            document.getElementById('message_id').value = id;
            document.getElementById('cle_dechiffrement').value = '';
            
            document.getElementById('messageInfo').innerHTML = `
                <div class="alert-info" style="padding: 10px; margin-bottom: 15px;">
                    <strong>📌 Titre:</strong> ${titre}<br>
                    <strong>👤 Expéditeur:</strong> ${username}<br>
                    <strong>📅 Date:</strong> ${date}<br>
                    <strong>🔒 Algorithme utilisé:</strong> ${algorithme}<br>
                    <hr>
                    <small>⚠️ Pour déchiffrer ce message, vous avez besoin de la clé utilisée lors du chiffrement.</small>
                </div>
            `;
            
            document.getElementById('decryptModal').style.display = 'block';
        }
        
        function closeDecryptModal() {
            document.getElementById('decryptModal').style.display = 'none';
            // Recharger la page pour effacer les messages de déchiffrement
            location.reload();
        }
        
        // Fermer le modal en cliquant en dehors
        window.onclick = function(event) {
            let modal = document.getElementById('decryptModal');
            if (event.target == modal) {
                closeDecryptModal();
            }
        }
        
        // Si le formulaire a été soumis et qu'il y a un résultat, garder le modal ouvert
        <?php if($decrypted_message || $decrypt_error): ?>
        document.getElementById('decryptModal').style.display = 'block';
        <?php endif; ?>
    </script>
</body>
</html>