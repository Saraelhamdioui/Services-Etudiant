<?php
namespace App\Services;

final class StudentSession {
    public static function current(): ?array {
        $student = $_SESSION['student_greeting'] ?? null;
        if (!is_array($student) || !is_string($student['identity_stamp'] ?? null) || ($_SESSION['student_greeting_until'] ?? 0) <= time()) {
            self::clear();
            return null;
        }
        return $student;
    }

    public static function remember(array $student): void {
        self::clear();
        session_regenerate_id(true);
        unset($_SESSION['csrf']);
        $_SESSION['student_greeting'] = [
            'id_etudiant' => (int)$student['id_etudiant'],
            'prenom' => $student['prenom'],
            'nom' => $student['nom'],
            'identity_stamp' => self::stamp($student),
        ];
        $_SESSION['student_greeting_until'] = time() + 3600;
    }

    public static function stamp(array $student): string {
        return hash('sha256', serialize([(int)$student['id_etudiant'], strtolower($student['email']), (string)$student['numero_apogee'], strtoupper($student['cin'])]));
    }

    public static function clear(): void {
        unset($_SESSION['student_greeting'], $_SESSION['student_greeting_until'], $_SESSION['depot_confirmation'], $_SESSION['depot_pending']);
    }

    public static function logout(): void {
        self::clear();
        unset($_SESSION['csrf']);
        session_regenerate_id(true);
    }
}
