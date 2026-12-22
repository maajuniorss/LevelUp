<?php
/**
 * Token CSRF sederhana untuk seluruh formulir LEVELUP.
 * File ini harus dipanggil setelah session_start().
 */
function csrf_token(): string
{
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["csrf_token"];
}

function csrf_validate($token): bool
{
    return isset($_SESSION["csrf_token"]) &&
        is_string($token) &&
        hash_equals($_SESSION["csrf_token"], $token);
}
?>
