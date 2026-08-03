<?php
declare(strict_types=1);

if (!defined('AGENCYWA')) {
    exit;
}

function current_owner(): ?array
{
    if (empty($_SESSION['owner_id'])) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email FROM owners WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['owner_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function require_owner(): array
{
    $owner = current_owner();
    if (!$owner) {
        flash('danger', 'Please login.');
        redirect('admin/login.php');
    }
    return $owner;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function require_user(): array
{
    $user = current_user();
    if (!$user) {
        flash('danger', 'Please login.');
        redirect('login.php');
    }
    return $user;
}
