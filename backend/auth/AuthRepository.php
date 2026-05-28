<?php

declare(strict_types=1);

final class AuthRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function countUsers(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, full_name, email, role, external_student_id, created_at FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT id, full_name, email, password_hash, role, external_student_id, created_at FROM users WHERE email = :email');
        $stmt->execute(['email' => mb_strtolower($email)]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findByExternalStudentId(string $externalStudentId): ?array
    {
        $stmt = $this->db->prepare('SELECT id, full_name, email, role, external_student_id, created_at FROM users WHERE external_student_id = :external_student_id');
        $stmt->execute(['external_student_id' => $externalStudentId]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function create(string $fullName, string $email, string $passwordHash, string $role = 'student', ?string $externalStudentId = null): array
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, role, external_student_id, created_at, updated_at)
             VALUES (:full_name, :email, :password_hash, :role, :external_student_id, NOW(), NOW())'
        );
        $stmt->execute([
            'full_name' => $fullName,
            'email' => mb_strtolower($email),
            'password_hash' => $passwordHash,
            'role' => $role,
            'external_student_id' => $externalStudentId,
        ]);

        return $this->findById((int) $this->db->lastInsertId()) ?: [];
    }

    public function createUniversityUser(array $sessionStudent): array
    {
        $externalId = (string) ($sessionStudent['student_id'] ?? $sessionStudent['matric_no'] ?? $sessionStudent['id']);
        $email = mb_strtolower((string) ($sessionStudent['email'] ?? ($externalId . '@university.local')));
        $name = (string) ($sessionStudent['full_name'] ?? $sessionStudent['name'] ?? $externalId);

        $existing = $this->findByExternalStudentId($externalId) ?: $this->findByEmail($email);
        if ($existing) {
            return $existing;
        }

        return $this->create($name, $email, password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT), 'student', $externalId);
    }
}
