<?php

declare(strict_types=1);

final class AuthService
{
    public function __construct(
        private readonly AuthRepository $users,
        private readonly StudentService $students
    ) {
    }

    public function signup(array $body): array
    {
        $fullName = Validator::string($body['full_name'] ?? '', 'full_name', 2, 120);
        $email = $this->email($body['email'] ?? '');
        $password = Validator::string($body['password'] ?? '', 'password', 8, 200);

        if ($this->users->findByEmail($email)) {
            Http::json(['error' => 'An account with this email already exists.'], 409);
        }

        $requestedRole = Validator::string($body['role'] ?? 'student', 'role', 0, 20);
        $role = $this->roleForNewUser($email, $requestedRole);
        $user = $this->users->create($fullName, $email, password_hash($password, PASSWORD_DEFAULT), $role);
        $_SESSION['user_id'] = (int) $user['id'];

        $this->students->saveProfile((int) $user['id'], [
            'full_name' => $fullName,
            'department' => $body['department'] ?? '',
            'level' => $body['level'] ?? '',
            'current_courses' => $body['current_courses'] ?? [],
            'academic_goals' => $body['academic_goals'] ?? '',
            'learning_style' => $body['learning_style'] ?? '',
            'preferred_resource_types' => $body['preferred_resource_types'] ?? [],
            'support_needs' => $body['support_needs'] ?? [],
        ]);

        return $this->publicUser($user);
    }

    public function login(array $body): array
    {
        $email = $this->email($body['email'] ?? '');
        $password = Validator::string($body['password'] ?? '', 'password', 1, 200);
        $user = $this->users->findByEmail($email);

        if (!$user || !password_verify($password, (string) $user['password_hash'])) {
            Http::json(['error' => 'Invalid email or password.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];

        return $this->publicUser($user);
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], (bool) $params['secure'], (bool) $params['httponly']);
        }
        session_destroy();
    }

    public function currentUser(): ?array
    {
        $universityUser = $this->resolveUniversitySessionUser();
        if ($universityUser) {
            $_SESSION['user_id'] = (int) $universityUser['id'];
            return $this->publicUser($universityUser);
        }

        $userId = $_SESSION['user_id'] ?? null;
        if (!is_numeric($userId)) {
            return null;
        }

        $user = $this->users->findById((int) $userId);
        return $user ? $this->publicUser($user) : null;
    }

    public function requireUser(): array
    {
        $user = $this->currentUser();
        if (!$user) {
            Http::json(['error' => 'Authentication required.'], 401);
        }

        return $user;
    }

    public function requireAdmin(): array
    {
        $user = $this->requireUser();
        if (($user['role'] ?? 'student') !== 'admin') {
            Http::json(['error' => 'Admin access required.'], 403);
        }

        return $user;
    }

    public function requireStaffOrAdmin(): array
    {
        $user = $this->requireUser();
        if (!in_array($user['role'] ?? 'student', ['admin', 'staff'], true)) {
            Http::json(['error' => 'Staff access required.'], 403);
        }

        return $user;
    }

    public function syncUniversityProfileIfPresent(): ?array
    {
        $sessionStudent = $this->sessionStudent();
        if (!$sessionStudent) {
            return null;
        }

        $user = $this->resolveUniversitySessionUser();
        if (!$user) {
            return null;
        }

        $profile = [
            'user_id' => (int) $user['id'],
            'full_name' => $sessionStudent['full_name'] ?? $sessionStudent['name'] ?? '',
            'department' => $sessionStudent['department'] ?? $sessionStudent['faculty'] ?? '',
            'level' => $sessionStudent['level'] ?? '',
            'current_courses' => $sessionStudent['current_courses'] ?? $sessionStudent['courses'] ?? [],
            'academic_goals' => $sessionStudent['academic_goals'] ?? '',
            'learning_style' => $sessionStudent['learning_style'] ?? '',
            'preferred_resource_types' => $sessionStudent['preferred_resource_types'] ?? [],
            'support_needs' => $sessionStudent['support_needs'] ?? [],
        ];
        $this->students->saveProfile((int) $user['id'], $profile);

        return $profile;
    }

    private function resolveUniversitySessionUser(): ?array
    {
        $sessionStudent = $this->sessionStudent();
        if (!$sessionStudent) {
            return null;
        }

        return $this->users->createUniversityUser($sessionStudent);
    }

    private function sessionStudent(): ?array
    {
        $candidates = [
            $_SESSION['student_profile'] ?? null,
            $_SESSION['student'] ?? null,
            $_SESSION['user'] ?? null,
        ];

        foreach ($candidates as $candidate) {
            if (is_array($candidate) && (isset($candidate['student_id']) || isset($candidate['matric_no']) || isset($candidate['id']))) {
                return $candidate;
            }
        }

        if (isset($_SESSION['student_id'])) {
            return [
                'student_id' => $_SESSION['student_id'],
                'email' => $_SESSION['student_email'] ?? null,
                'full_name' => $_SESSION['student_name'] ?? null,
                'department' => $_SESSION['student_department'] ?? null,
                'level' => $_SESSION['student_level'] ?? null,
                'current_courses' => $_SESSION['student_courses'] ?? [],
            ];
        }

        return null;
    }

    private function roleForNewUser(string $email, string $requestedRole): string
    {
        $adminEmails = array_filter(array_map('trim', explode(',', Config::get('ADMIN_EMAILS', '') ?? '')));
        if ($this->users->countUsers() === 0 || in_array(mb_strtolower($email), array_map('mb_strtolower', $adminEmails), true)) {
            return 'admin';
        }

        if ($requestedRole === 'staff') {
            return 'staff';
        }

        return 'student';
    }

    private function email(mixed $value): string
    {
        $email = mb_strtolower(Validator::string($value, 'email', 5, 190));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Http::json(['error' => 'email must be a valid email address.'], 422);
        }

        return $email;
    }

    private function publicUser(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'external_student_id' => $user['external_student_id'] ?? null,
        ];
    }
}
