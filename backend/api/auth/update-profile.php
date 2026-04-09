<?php
/**
 * PUT /api/auth/update-profile
 * Update the authenticated user's profile.
 *
 * Headers: Authorization: Bearer <token>
 * Body: { name?, phone?, address?, city?, state?, zip? }
 */

require_once __DIR__ . '/../../config/cors.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/response.php';
require_once __DIR__ . '/../../helpers/validate.php';
require_once __DIR__ . '/../../middleware/auth.php';

setCorsHeaders();
requireMethod('PUT');

$user = authenticate();
$input = getJsonInput();

// Build dynamic update query
$allowedFields = ['name', 'phone', 'address', 'city', 'state', 'zip'];
$updates = [];
$params = [':id' => $user['id']];

foreach ($allowedFields as $field) {
    if (isset($input[$field])) {
        $updates[] = "{$field} = :{$field}";
        $params[":{$field}"] = sanitizeString($input[$field]);
    }
}

if (empty($updates)) {
    jsonError('No fields to update. Allowed fields: ' . implode(', ', $allowedFields));
}

// Validate name if provided
if (isset($input['name']) && !validateMinLength($input['name'], 2)) {
    jsonError('Name must be at least 2 characters.');
}

$updates[] = "updated_at = datetime('now')";
$sql = 'UPDATE users SET ' . implode(', ', $updates) . ' WHERE id = :id';

$db = getDB();
$db->prepare($sql)->execute($params);

// Return updated profile
$stmt = $db->prepare('
    SELECT id, name, email, phone, address, city, state, zip, role, created_at, updated_at
    FROM users WHERE id = :id
');
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch();
$profile['id'] = (int)$profile['id'];

jsonResponse(['user' => $profile]);
