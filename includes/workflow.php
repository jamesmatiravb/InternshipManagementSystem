<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function redirect_to(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function flash_message(string $message, string $type = 'success'): void
{
    $_SESSION['flash_message'] = $message;
    $_SESSION['flash_type'] = $type === 'error' ? 'error' : 'success';
}

function intern_assignment(int $internId): ?array
{
    $query = database()->prepare('SELECT i.*, s.name AS supervisor_name FROM internships i JOIN users s ON s.id = i.supervisor_id WHERE i.intern_id = :intern_id AND i.status = \'active\' LIMIT 1');
    $query->execute(['intern_id' => $internId]);
    $assignment = $query->fetch();
    return $assignment ?: null;
}

function supervisor_interns(int $supervisorId): array
{
    $query = database()->prepare('SELECT i.id AS internship_id, i.start_date, i.end_date, i.required_hours, i.status AS internship_status, u.id, u.name, u.email FROM internships i JOIN users u ON u.id = i.intern_id WHERE i.supervisor_id = :supervisor_id ORDER BY u.name');
    $query->execute(['supervisor_id' => $supervisorId]);
    return $query->fetchAll();
}

function supervisor_owns_intern(int $supervisorId, int $internId): bool
{
    $query = database()->prepare('SELECT 1 FROM internships WHERE supervisor_id = :supervisor_id AND intern_id = :intern_id AND status = \'active\' LIMIT 1');
    $query->execute(['supervisor_id' => $supervisorId, 'intern_id' => $internId]);
    return $query->fetchColumn() !== false;
}

function app_url(string $path = ''): string
{
    return '/InternshipManagementSystem/' . ltrim($path, '/');
}
