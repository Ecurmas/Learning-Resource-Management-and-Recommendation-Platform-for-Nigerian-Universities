<?php

declare(strict_types=1);

session_start();

require_once dirname(__DIR__) . '/shared/Http.php';
require_once dirname(__DIR__) . '/shared/Validator.php';
require_once dirname(__DIR__) . '/shared/RateLimiter.php';
require_once dirname(__DIR__) . '/config/Database.php';
require_once dirname(__DIR__) . '/auth/AuthRepository.php';
require_once dirname(__DIR__) . '/auth/AuthService.php';
require_once dirname(__DIR__) . '/student/StudentRepository.php';
require_once dirname(__DIR__) . '/student/StudentService.php';
require_once dirname(__DIR__) . '/recommendation/RecommendationRepository.php';
require_once dirname(__DIR__) . '/recommendation/RecommendationService.php';
require_once dirname(__DIR__) . '/admin/AdminService.php';

$corsOrigin = Config::get('CORS_ORIGIN', '*') ?: '*';
header('Access-Control-Allow-Origin: ' . $corsOrigin);
if ($corsOrigin !== '*') {
    header('Access-Control-Allow-Credentials: true');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if (Http::method() === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $db = Database::connection();
    $students = new StudentRepository($db);
    $studentService = new StudentService($students);
    $auth = new AuthService(new AuthRepository($db), $studentService);
    $recommendations = new RecommendationRepository($db);
    $recommendationService = new RecommendationService($recommendations);
    $admin = new AdminService($recommendations);

    $path = Http::path();
    $method = Http::method();

    if ($method === 'POST' && $path === '/auth/signup') {
        RateLimiter::enforce('auth_signup', Config::int('RATE_LIMIT_AUTH_PER_MINUTE', 20));
        Http::json(['user' => $auth->signup(Http::body())], 201);
    }

    if ($method === 'POST' && $path === '/auth/login') {
        RateLimiter::enforce('auth_login', Config::int('RATE_LIMIT_AUTH_PER_MINUTE', 20));
        Http::json(['user' => $auth->login(Http::body())]);
    }

    if ($method === 'POST' && $path === '/auth/logout') {
        $auth->logout();
        Http::json(['logged_out' => true]);
    }

    if ($method === 'GET' && $path === '/auth/me') {
        $auth->syncUniversityProfileIfPresent();
        $user = $auth->currentUser();
        Http::json(['user' => $user, 'authenticated' => $user !== null]);
    }

    if ($method === 'POST' && $path === '/recommend') {
        RateLimiter::enforce('recommend', Config::int('RATE_LIMIT_RECOMMEND_PER_MINUTE', 60));
        $user = $auth->requireUser();
        $body = Http::body();
        $userId = (int) $user['id'];
        $result = $recommendationService->recommend($userId, Validator::keywords($body['keywords'] ?? []), [
            'profile' => $students->findProfile($userId) ?: [],
            'support_category' => Validator::string($body['support_category'] ?? '', 'support_category', 0, 80),
            'support_challenges' => Validator::keywords($body['support_challenges'] ?? []),
        ]);

        Http::json(['recommendations' => $result]);
    }

    if ($path === '/profile') {
        $user = $auth->requireUser();
        RateLimiter::enforce('profile', Config::int('RATE_LIMIT_PROFILE_PER_MINUTE', 60));
        if ($method === 'GET') {
            $auth->syncUniversityProfileIfPresent();
            Http::json(['profile' => $studentService->profile((int) $user['id'])]);
        }

        if ($method === 'POST') {
            $body = Http::body();
            Http::json(['profile' => $studentService->saveProfile((int) $user['id'], $body)]);
        }
    }

    if ($method === 'GET' && $path === '/admin/resources') {
        $user = $auth->requireStaffOrAdmin();
        RateLimiter::enforce('admin_resources', Config::int('RATE_LIMIT_ADMIN_PER_MINUTE', 60));
        Http::json(['resources' => $user['role'] === 'staff' ? $recommendations->resourcesForOwner((int) $user['id']) : $admin->resources()]);
    }

    if ($method === 'POST' && $path === '/admin/resources') {
        $user = $auth->requireStaffOrAdmin();
        RateLimiter::enforce('admin_resources', Config::int('RATE_LIMIT_ADMIN_PER_MINUTE', 60));
        $ownerId = $user['role'] === 'staff' ? (int) $user['id'] : null;
        $id = $admin->createResource(Http::body(), $ownerId);
        Http::json(['id' => $id], 201);
    }

    if (preg_match('#^/admin/resources/(\d+)$#', $path, $matches)) {
        $auth->requireAdmin();
        RateLimiter::enforce('admin_resources', Config::int('RATE_LIMIT_ADMIN_PER_MINUTE', 60));
        $id = (int) $matches[1];

        if ($method === 'PUT') {
            $admin->updateResource($id, Http::body());
            Http::json(['updated' => true]);
        }

        if ($method === 'DELETE') {
            $admin->deleteResource($id);
            Http::json(['deleted' => true]);
        }
    }

    if ($method === 'GET' && $path === '/staff/analytics') {
        $user = $auth->requireStaffOrAdmin();
        $ownerId = $user['role'] === 'staff' ? (int) $user['id'] : null;
        Http::json([
            'resources' => $ownerId ? $recommendations->resourcesForOwner($ownerId) : $admin->resources(),
            'analytics' => $ownerId ? $recommendations->analyticsForOwner($ownerId) : [],
        ]);
    }

    if ($method === 'GET' && $path === '/admin/students') {
        $auth->requireAdmin();
        RateLimiter::enforce('admin_students', Config::int('RATE_LIMIT_ADMIN_PER_MINUTE', 60));
        Http::json(['students' => $studentService->allProfiles()]);
    }

    Http::json(['error' => 'Endpoint not found.'], 404);
} catch (PDOException $exception) {
    Http::json(['error' => 'Database error. Check configuration and schema.'], 500);
} catch (Throwable $exception) {
    Http::json(['error' => $exception->getMessage()], 500);
}
