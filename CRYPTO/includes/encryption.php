<?php
// includes/encryption.php
class Encryption {
    
    /**
     * Chiffrer un message avec une clé spécifique et un algorithme
     */
    public function encrypt($data, $key, $algorithm) {
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($algorithm));
        $encrypted = openssl_encrypt($data, $algorithm, $key, 0, $iv);
        
        // Stocker l'IV avec le message chiffré
        $result = base64_encode($iv . $encrypted);
        
        return $result;
    }
    
    /**
     * Déchiffrer un message avec une clé spécifique et un algorithme
     */
    public function decrypt($encryptedData, $key, $algorithm) {
        $data = base64_decode($encryptedData);
        $ivLength = openssl_cipher_iv_length($algorithm);
        $iv = substr($data, 0, $ivLength);
        $encrypted = substr($data, $ivLength);
        
        return openssl_decrypt($encrypted, $algorithm, $key, 0, $iv);
    }
    
    /**
     * Récupérer les algorithmes disponibles
     */
    public function getAvailableAlgorithms() {
        return [
            'AES-256-CBC' => 'AES-256-CBC (256 bits)',
            'AES-128-CBC' => 'AES-128-CBC (128 bits)',
            'DES-EDE3-CBC' => 'DES-EDE3-CBC (Triple DES)'
        ];
    }
}
?>