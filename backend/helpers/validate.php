<?php
/**
 * Input Validation Helpers
 */

function validateRequired(array $data, array $fields): ?string
{
    foreach ($fields as $field) {
        if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
            return "The field '{$field}' is required.";
        }
    }
    return null;
}

function validateEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function validateMinLength(string $value, int $min): bool
{
    return mb_strlen(trim($value)) >= $min;
}

function validateNumeric(mixed $value): bool
{
    return is_numeric($value);
}

function validatePositive(mixed $value): bool
{
    return is_numeric($value) && (float)$value > 0;
}

function sanitizeString(string $value): string
{
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function createSlug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}
