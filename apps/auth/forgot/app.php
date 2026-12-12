<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;
require_once __DIR__ . "/../../../src/PHPMailer/Exception.php";
require_once __DIR__ . "/../../../src/PHPMailer/PHPMailer.php";
require_once __DIR__ . "/../../../src/PHPMailer/SMTP.php";

$profileTag = SessionManager::auth_required();
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $currentPassword  = (string) ($_POST["currentpassword"] ?? "");
  $newPassword  = (string) ($_POST["newpassword"] ?? "");
  $confirmPassword  = (string) ($_POST["confirmpassword"] ?? "");
  if ($currentPassword === "" || $newPassword === "" || $confirmPassword === "") {
    msg_set("Missing required password input");
    redir_loc("/auth/reset");
  }
  if ($newPassword !== $confirmPassword) {
    msg_set("Confirm password did not match");
    redir_loc("/auth/reset");
  }
  if (mb_strlen($newPassword) < 8 || mb_strlen($newPassword) > 255) {
    msg_set("Password must between 8 to 255 characters");
    redir_loc("/auth/reset");
  }

  $fetch_existing = DB::query("SELECT email, username, password FROM account where profile_tag = ? LIMIT 1", [$profileTag])->fetch_assoc();
  if (!$fetch_existing) {
    msg_set("Account inexistent");
    redir_loc("/settings");
  }
  $username = (string) $fetch_existing["username"];
  $email = (string) $fetch_existing["email"];
  $storedPass = (string) $fetch_existing["password"];
  if (!password_verify($currentPassword, $storedPass)) {
    msg_set("Invalid current password");
    redir_loc("/auth/login");
  }

  $emailEnabled = strtolower((string) tsr_env("DISABLE_SMTP", "true")) !== "false";
  $resetCodeId = genId();
  $resetCodeId = random_int(1010, 9999);
  $codeExpiration = $emailEnabled ? null : date("Y-m-d H:i:s", time() + 1800);
  try {
    DB::beginTransaction();
    DB::query("INSERT INTO reset_code (id, profile_tag, code, expiration) VALUES (?, ?, ?, ?)", [$resetCodeId, $profileTag, $resetCode, $codeExpiration]);
    if ($emailEnabled === "false") {
      $resetCodeHtml = htmlspecialchars($resetCode, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      $usernameHtml  = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
      $mail = new PHPMailer(true);
      $mail->isSMTP();
      $mail->Host     = (string) tsr_env("SMTP_HOST", "smtp.example.com");
      $mail->SMTPAuth = true;
      $mail->Username = (string) tsr_env("SMTP_USER", "");
      $mail->Password = (string) tsr_env("SMTP_PASS", "");
      $mail->Port     = (string) tsr_env("SMTP_PORT", 587);
      $mail->SMTPSecure = ($mail->Port === 465) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
      $mail->Charset  = PHPMailer::CHARSET_UTF8;
      $mail->setFrom((string) tsr_env("SMTP_FROM", (string) tsr_env("SMTP_USER", "")), (string) tsr_env("SMTP_FROM_NAME", "Porosive"));
      $mail->addAddress($email, $username);
      $mail->isHtml(true);
      $mail->Subject  = "Notice on account password reset request"; 
      $mail->Body     = 
        "Hi <b>{$usernameHtml}</b>,<br><br>" .
        "Copy this code to reset your password. It expires in 30 minutes:<br><br>" .
        "<span style=\"display:inline-block;padding:12px 16px;" .
        "border:1px solid #ccc;border-radius:4px;background:#f5f5f5;" .
        "font-family:monospace;font-size:20px;letter-spacing:2px;user-select:text;\">" .
        "{$resetCodeHtml}</span><br><br>" .
        "If you didn't request this, you can ignore this email.";
      $mail->AltBody  = 
        "Hi {$username},\n\n" .
        "Copy this code to reset your password. It expires in 30 minutes:\n\n" .
        "{$resetCode}\n\n" .
        "If you didn't request this, you can ignore this email.";
      $mail->send();
    }
    DB::commit();
    if ($emailEnabled === "true") {
      msg_set("Account password updated!");
    } else {
      msg_set("Account password updated! Please check the your email to confirm it");
    }
    redir_loc("auth/login");
  } catch (\Throwable $e) {
    DB::rollback();
    error_log("Error when registrating account: " . $e->getMessage());
    msg_set("Failed to register account");
    redir_loc("/auth/register");
  }
}

$meta["body_class"] = "w-full h-screen flex flex-row bg-def-1 overflow-hidden";
$meta["title"] = "Tesserarius / Reset Password";
?>
<form class="m-auto px-6 py-3 min-w-[400px] w-[40vw] h-full portrait:h-max flex flex-col items-center justify-center gap-2 bg-slate-600 portrait:rounded-md z-[5]" action="<?= e($base_path) ?>/auth/register" method="post" onsubmit="return checkPass()">
  <?= csrf_field() ?>
  <h1 class="mx-auto text-center text-xl font-extrabold">RESET PASSWORD</h1>
  
  <div class="mx-auto w-[88%] flex flex-col">
    <label for="currentpassword">Current Password</label>
    <input class="inptxt border-b border-gray-400" type="password" id="currentpassword" name="currentpassword" placeholder="The current password" minlength="8" autocomplete="off" tabindex="1" required>
  </div>
  <div class="mx-auto w-[88%] flex flex-col">
    <label for="newpassword">New Password</label>
    <input type="password" class="inptxt border-b border-gray-400" id="newpassword" name="newpassword" placeholder="New password" minlength="8" autocomplete="off" tabindex="2" required>
  </div>
  <div class="mx-auto w-[88%] flex flex-col">
    <label for="confirmpassword">Confirm Password</label>
    <input type="password" class="inptxt border-b border-gray-400" id="confirmpassword" name="confirmpassword" placeholder="Input the correct password..." minlength="8" autocomplete="off" tabindex="3" required>
  </div>
  <div class="mx-auto w-[88%] flex flex-col">
    <button type="submit" class="p-2 text-lg font-bold bg-yellow-500 hover:bg-yellow-400 rounded-md cursor-pointer" tabindex="5">save new password</button>
  </div>
  <div class="mx-auto mt-2 w-[88%] flex flex-col gap-1">
    <p class="text-center">Having problem? <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="7">Check documentation</a></p>
  </div>
</form>
<div class="relative hidden w-[60vw] h-full md:block text-transparent z-[5]">.</div>