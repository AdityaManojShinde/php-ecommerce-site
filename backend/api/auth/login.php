<?php
/**
 * POST /api/auth/login
 * Authenticate a user and return a token.
 *
 * Body: { email, password }
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validate.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('POST');

$input = getJsonInput();

// Validate required fields
$error = validateRequired($input, ['email', 'password']);
if ($error) {
    jsonError($error);
}

$email = strtolower(trim($input['email']));
$password = $input['password'];

if (!validateEmail($email)) {
    jsonError('Invalid email address.');
}

$db = getDB();

// Find user by email
$stmt = $db->prepare('SELECT * FROM users WHERE email = :email');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    jsonError('Invalid email or password.', 401);
}

// Clean up any expired sessions for this user
$db->prepare('DELETE FROM sessions WHERE user_id = :uid AND expires_at < datetime("now")')
   ->execute([':uid' => $user['id']]);

// Generate new auth token (valid for 7 days)
$token = generateToken();
$expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));

$stmt = $db->prepare('
    INSERT INTO sessions (user_id, token, expires_at)
    VALUES (:user_id, :token, :expires_at)
');
$stmt->execute([
    ':user_id' => $user['id'],
    ':token' => $token,
    ':expires_at' => $expiresAt
]);

jsonResponse([
    'user' => [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role']
    ],
    'token' => $token,
    'expires_at' => $expiresAt
]);
