<?php
declare(strict_types=1);
$id = trim((string) ($_GET["id"] ?? ""));
$token = trim((string) ($_GET["token"] ?? ""));
if ($id === "" || $token === "" || !preg_match("/^[a-zA-Z0-9-]+$/", $id)) {
  msg_set("Invalid activation link");
  redir_loc("/");
}
$tokenHash = hash("sha256", $token)
$user = DB::query(
    "SELECT id, approval_state, activation_expires FROM account WHERE id = ? AND activation_token_hash = ? LIMIT 1",
    [(int) $id, $tokenHash]
)->fetch_assoc();
if (!$user) {
    msg_set("Account is already activated or token is invalid");
    redir_loc("/auth/login");
}
if (empty($user["activation_expires"]) || strtotime((string) $user["activation_expires"]) < time()) {
    msg_set("Activation link expired");
    redir_loc("/auth/login");
}
DB::query(
    "UPDATE account SET approval_state = 'approved', activation_token_hash = NULL, activation_expires = NULL, activated_at = NOW() WHERE id = ?",
    [$id]
);
msg_set("Activation succeeded! You may now sign in.");
redir_loc("/auth/login");
