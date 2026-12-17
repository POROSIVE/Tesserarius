<?php
declare(strict_types=1);
$id = trim((string) ($_GET["id"] ?? ""));
$code = trim((string) ($_GET["code"] ?? ""));
if ($id === "" || $code === "" || !preg_match("/^[a-zA-Z0-9-]+$/", $id)) {
  msg_set("Invalid code");
  redir_loc("/");
}
$codeHash = hash("sha256", $code);
$recover = DB::query(
    "SELECT id, profile_tag, code_expires FROM recovery_logs WHERE id = ? AND recovery_code_hash = ? LIMIT 1",
    [$id, $codeHash]
)->fetch_assoc();
if (!$recover) {
    msg_set("Invalid code used");
    redir_loc("/auth/login");
}
if (empty($recover["code_expires"]) || strtotime((string) $recover["code_expires"]) < time()) {
    msg_set("Link expired");
    redir_loc("/auth/login");
}
$profile_tag = (string) $recover["profile_tag"];
$fetch_user = DB::query("SELECT approval_state FROM account WHERE profile_tag = ? LIMIT 1", [$profile_tag])->fetch_assoc();
if (!$fetch_user) {
  msg_set("Cannot find recovered user");
  redir_loc("/auth/login");
}
if ($fetch_user["approval_state"] !== "approved") {
  msg_set("The account is currently inaccessible");
  redir_loc("/auth/login");
}
session_regenerate_id(true);
$previous_location = get_prev_loc("");
$ipAddress = get_client_ip();
$clientOs = mb_substr(trim((string) ($_POST['os'] ?? 'Browser')), 0, 100);
$lastLog = date('d/m/Y H:i');
$singleDayTTL = 86400;
$result = SessionManager::createSession(
  profile_tag: $profile_tag,
  osid: e($clientOs),
  clientType: "web",
  ipAddress: $ipAddress,
  ttl: $singleDayTTL,
  setCookie: false
);
if ($result["ok"]) {
  DB::query(
      "UPDATE recovery_logs SET code_state = 'recovered', recovery_code_hash = NULL, code_expires = NULL, recovered_at = NOW() WHERE id = ?",
      [$id]
  );
  msg_set("recovery succeeded! You may now reset your password.");
  redir_loc("/auth/reset");
} else {
  msg_set($result["error"]);
  redir_loc("/auth/forgot");
}
