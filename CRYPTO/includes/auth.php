<?php
// includes/auth.php
session_start();

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function register($username, $password) {
        // Vérifier si l'utilisateur existe
        $query = "SELECT id FROM utilisateur WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            return false; // Utilisateur existe déjà
        }
        
        // Hash du mot de passe
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        // Insérer l'utilisateur
        $query = "INSERT INTO utilisateur (username, password) VALUES (:username, :password)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':password', $hashedPassword);
        
        return $stmt->execute();
    }
    
    public function login($username, $password) {
        $query = "SELECT id, username, password, is_blocked, is_admin FROM utilisateur 
                  WHERE username = :username";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($user['is_blocked']) {
                return ['success' => false, 'message' => 'Compte bloqué'];
            }
            
            if(password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['is_admin'] = $user['is_admin'];
                return ['success' => true, 'message' => 'Connexion réussie'];
            }
        }
        
        return ['success' => false, 'message' => 'Identifiants incorrects'];
    }
    
    public function logout() {
        session_destroy();
        return true;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function isAdmin() {
        return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
    }
    
    public function blockUser($userId) {
        $query = "UPDATE utilisateur SET is_blocked = TRUE WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $userId);
        return $stmt->execute();
    }
    
    public function unblockUser($userId) {
        $query = "UPDATE utilisateur SET is_blocked = FALSE WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $userId);
        return $stmt->execute();
    }
    
    public function getAllUsers() {
        $query = "SELECT id, username, is_blocked, is_admin, created_at FROM utilisateur 
                  WHERE is_admin = FALSE ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>