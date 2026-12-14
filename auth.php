<?php
/**
 * Include this at the very top of every page (before any HTML output).
 * It starts the session and gives you two helpers:
 *   is_logged_in()   -> true/false
 *   current_user()   -> array with id, full_name, email, phone, role, ward_name (or null)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool {
    return isset($_SESSION["user_id"]);
}

function current_user(): ?array {
    return $_SESSION["user"] ?? null;
}

/** Call this at the top of a page that must not be viewed while logged out. */
function require_login(string $redirect_to = "login.php"): void {
    if (!is_logged_in()) {
        header("Location: " . $redirect_to);
        exit;
    }
}

/** Call this at the top of a page restricted to certain roles, e.g. require_role(['admin']). */
function require_role(array $roles): void {
    require_login();
    if (!in_array(current_user()["role"], $roles, true)) {
        http_response_code(403);
        die("You don't have access to this page.");
    }
}
