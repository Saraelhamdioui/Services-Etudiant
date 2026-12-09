<?php
namespace App\Services;
use App\Core\Database;

/** Supprime les anciens jetons de reconnexion automatique lors de la transition. */
final class StudentTrust {
    private const COOKIE = 'ensa_student_verified';

    public function __construct(private Database $db) {}

    public function forget(): void {
        if (!array_key_exists(self::COOKIE, $_COOKIE)) return;
        $token = $_COOKIE[self::COOKIE];
        unset($_COOKIE[self::COOKIE]);
        setcookie(self::COOKIE, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return;
        try {
            $this->db->execute('DELETE FROM appareils_etudiants WHERE jeton_hash=?', [hash('sha256', $token)]);
        } catch (\Throwable $error) {
            // La table peut être absente sur une ancienne installation. Aucun jeton ne permet plus de se connecter.
            error_log('StudentTrust::forget '.$error->getMessage());
        }
    }
}
