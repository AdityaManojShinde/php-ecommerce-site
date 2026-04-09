<?php
/**
 * Auth Middleware
 * Validates Bearer token and returns user data.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/response.php';

function authenticate(): array
{
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (empty($authHeader) || !str_starts_with($authHeader, 'Bearer ')) {
        jsonError('Authentication required. Please provide a valid token.', 401);
    }

    $token = substr($authHeader, 7);

    if (empty($token)) {
        jsonError('Invalid token.', 401);
    }

    $db = getDB();

    // Check token validity and expiration
    $stmt = $db->prepare('
        SELECT s.user_id, s.expires_at, u.id, u.name, u.email, u.role
        FROM sessions s
        JOIN users u ON s.user_id = u.id
        WHERE s.token = :token
    ');
    $stmt->execute([':token' => $token]);
    $session = $stmt->fetch();

    if (!$session) {
        jsonError('Invalid or expired token.', 401);
    }

    // Check expiration
    if (strtotime($session['expires_at']) < time()) {
        // Clean up expired session
        $db->prepare('DELETE FROM sessions WHERE token = :token')
           ->execute([':token' => $token]);
        jsonError('Token has expired. Please log in again.', 401);
    }

    return [
        'id' => $session['user_id'],
        'name' => $session['name'],
        'email' => $session['email'],
        'role' => $session['role']
    ];
}

function generateToken(): string
{
    return bin2hex(random_bytes(32));
}
