<?php
// ════════════════════════════════════════
// DDS — Auth Helper
// Include this at the top of every protected page.
// ════════════════════════════════════════

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sessionUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function requireAuth(): void {
    if (!sessionUser()) {
        header('Location: login.php');
        exit;
    }
}

function requireRole(array $roles): void {
    requireAuth();
    if (!in_array(sessionUser()['role'], $roles, true)) {
        // Redirect to appropriate dashboard instead of showing an error
        $role = sessionUser()['role'];
        if ($role === 'admin') {
            header('Location: admin.php');
        } elseif ($role === 'stock') {
            header('Location: stock-dashboard.php');
        } elseif ($role === 'inspecteur') {
            header('Location: inspecteur.php');
        } elseif ($role === 'transporteur') {
            header('Location: transporteur.php');
        } else {
            header('Location: login.php');
        }
        exit;
    }
}

function userInitials(): string {
    $u = sessionUser();
    if (!$u) return '??';
    $parts = explode(' ', $u['name']);
    $initials = '';
    foreach ($parts as $p) {
        if ($p !== '') $initials .= strtoupper($p[0]);
        if (strlen($initials) >= 2) break;
    }
    return $initials ?: '??';
}

function roleLabel(): string {
    $labels = [
        'admin'        => 'Administrateur',
        'stock'        => 'Gestionnaire Stock',
        'inspecteur'   => 'Inspecteur',
        'transporteur' => 'Transporteur',
    ];
    $u = sessionUser();
    return $labels[$u['role'] ?? ''] ?? 'Utilisateur';
}
