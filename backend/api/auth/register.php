<?php
/**
 * POST /api/auth/register
 * Register a new user account.
 *
 * Body: { name, email, password }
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
$error = validateRequired($input, ['name', 'email', 'password']);
if ($error) {
    jsonError($error);
}

$name = sanitizeString($input['name']);
$email = strtolower(trim($input['email']));
$password = $input['password'];

// Validate email format
if (!validateEmail($email)) {
    jsonError('Invalid email address.');
}

// Validate password length
if (!validateMinLength($password, 6)) {
    jsonError('Password must be at least 6 characters.');
}

// Validate name length
if (!validateMinLength($name, 2)) {
    jsonError('Name must be at least 2 characters.');
}

$db = getDB();

// Check if email already exists
$stmt = $db->prepare('SELECT id FROM users WHERE email = :email');
$stmt->execute([':email' => $email]);

if ($stmt->fetch()) {
    jsonError('An account with this email already exists.', 409);
}

// Hash password and create user
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

$stmt = $db->prepare('
    INSERT INTO users (name, email, password)
    VALUES (:name, :email, :password)
');
$stmt->execute([
    ':name' => $name,
    ':email' => $email,
    ':password' => $hashedPassword
]);

$userId = $db->lastInsertId();

// Generate auth token (valid for 7 days)
$token = generateToken();
$expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));

$stmt = $db->prepare('
    INSERT INTO sessions (user_id, token, expires_at)
    VALUES (:user_id, :token, :expires_at)
');
$stmt->execute([
    ':user_id' => $userId,
    ':token' => $token,
    ':expires_at' => $expiresAt
]);

jsonResponse([
    'user' => [
        'id' => (int)$userId,
        'name' => $name,
        'email' => $email,
        'role' => 'customer'
    ],
    'token' => $token,
    'expires_at' => $expiresAt
], 201);
