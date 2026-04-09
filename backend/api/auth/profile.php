<?php
/**
 * GET /api/auth/profile
 * Get the authenticated user's profile.
 *
 * Headers: Authorization: Bearer <token>
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('GET');

$user = authenticate();

$db = getDB();

$stmt = $db->prepare('
    SELECT id, name, email, phone, address, city, state, zip, role, created_at
    FROM users WHERE id = :id
');
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch();

if (!$profile) {
    jsonError('User not found.', 404);
}

$profile['id'] = (int)$profile['id'];

jsonResponse(['user' => $profile]);
