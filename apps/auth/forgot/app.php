<?php
declare(strict_types=1);
if (SessionManager::webSessionVerify() !== null) return redir_loc("/");
$emailEnabled = strtolower((string) tsr_env("DISABLE_SMTP", "true")) !== "false";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;
require_once __DIR__ . "/../../../src/PHPMailer/Exception.php";
require_once __DIR__ . "/../../../src/PHPMailer/PHPMailer.php";
require_once __DIR__ . "/../../../src/PHPMailer/SMTP.php";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email  = (string) ($_POST["email"] ?? "");
  if ($email === "") {
    msg_set("Email required");
    redir_loc("/auth/forgot");
  }
  $fetch_existing = DB::query("SELECT profile_tag, username FROM account where email = ? LIMIT 1", [$email])->fetch_assoc();
  if (!$fetch_existing) {
    msg_set("Account inexistent");
    redir_loc("/auth/forgot");
  }
  $username = (string) $fetch_existing["username"];
  $profileTag = (string) $fetch_existing["profile_tag"];
  $mailDisabled = !smtp_enabled();
  if (smtp_enabled()) {
    $recId = genId();
    $codeState = "requested";
    $recoveryCodeId = bin2hex(random_bytes(32));
    $hashedRecoveryCodeId = $mailDisabled ? null : hash("sha256", $recoveryCodeId);
    $codeExpiration = $emailEnabled ? null : date("Y-m-d H:i:s", time() + 1800);
    try {
      DB::beginTransaction();
      DB::query("INSERT INTO recovery_logs (id, profile_tag, code_state, recovery_code_hash, code_expires) VALUES (?, ?, ?, ?, ?)", [$recId, $profileTag, $codeState, $hashedRecoveryCodeId, $codeExpiration]);
        $isHTTPS        = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($_SERVER["SERVER_PORT"] ?? null) == 443 || (strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https");
        $scheme         = $isHTTPS ? "https" : "http";
        $host           = $_SERVER["HTTP_HOST"] ?? "localhost";
        $usernameHtml   = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
        $recoveryURL  = $scheme . "://" . $host . $base_path . "/auth/recover?id=" . urlencode($recId) . "&code=" . urlencode($recoveryCodeId);
        $safeUrl        = e($recoveryURL);
        $subject        = "Tesserarius Account Recovery";
        $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tesserarius Account Recovery</title>
</head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#f4f4f6;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="padding:40px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background-color:#16181f;border:1px solid #262934;border-top:3px solid #2ce053;border-radius:10px;overflow:hidden;">
          <tr>
            <td style="padding:28px 32px 20px 32px;border-bottom:1px solid #262934;">
              <div style="font-size:18px;font-weight:800;letter-spacing:3px;color:#ffffff;text-transform:uppercase;">
                TESSERARIUS
              </div>
              <div style="margin-top:4px;font-size:11px;letter-spacing:1.5px;color:#9ca3af;text-transform:uppercase;">
                account recovery
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <h1 style="margin:0 0 12px 0;font-size:22px;font-weight:700;color:#ffffff;line-height:1.3;">
                Confirm your account recovery
              </h1>
              <p style="margin:0 0 20px 0;font-size:15px;line-height:1.6;color:#d1d5db;">
                Hi <strong style="color:#ffffff;">{$usernameHtml}</strong>, we got request for your Tesserarius account recovery. Confirm your account.
              </p>
              <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:28px 0;">
                <tr>
                  <td align="center" bgcolor="#2ce053" style="border-radius:6px;">
                    <a href="{$safeUrl}" target="_blank" style="display:inline-block;padding:14px 28px;font-size:14px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:#0b0c10;text-decoration:none;border-radius:6px;">
                      Recover Account
                    </a>
                  </td>
                </tr>
              </table>
              <p style="margin:0 0 20px 0;font-size:13px;line-height:1.5;color:#9ca3af;">
                This link will expire in <strong style="color:#f4f4f6;">30 minutes</strong>. If the button doesn't work, copy and paste this URL into your browser:
              </p>
              <div style="padding:12px 14px;background-color:#0f1117;border:1px solid #262934;border-radius:6px;font-family:Consolas,'Courier New',monospace;font-size:12px;line-height:1.5;color:#2ce053;word-break:break-all;">
                {$safeUrl}
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:20px 32px;background-color:#11131a;border-top:1px solid #262934;font-size:12px;line-height:1.6;color:#6b7280;">
              You received this email because a request has been made for your Tesserarius account recovery. If this wasn't you, you can ignore it.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
      $altBody  = "Hi " . $username . ",\n\n We received a request for your account recovery\nOpen this link to continue recover your account (valid for 30 minutes):\n" . $recoveryURL;
      $mailResult = tsr_send_mail(
        $email,
        $username,
        $subject,
        $htmlBody,
        $altBody
      );
      if (!$mailResult["ok"]) {
        throw new \RuntimeException("SMTP failed: " . (string) $mailResult["error"]);
      }
      DB::commit();
      if (smtp_enabled()) {
        msg_set("Recovery requested! Please check the your email to  it");
      }
      redir_loc("auth/login");
    } catch (\Throwable $e) {
      DB::rollback();
      error_log("Error: " . $e->getMessage());
      msg_set("Failed to recover account");
      redir_loc("/auth/forgot");
    }
  } else {
    msg_set("Cannot request recovery email with SMTP disabled!");
  }
};

$meta["body_class"] = "w-full h-screen flex flex-row bg-def-1 overflow-hidden";
$meta["title"] = "Tesserarius / Reset Password";
?>
<?php if (!$emailEnabled): ?>
<section class="relative mx-auto w-full h-full md:w-[75%] flex flex-col md:flex-row items-center justify-center overflow-x-hidden border-x border-solid border-x-(--borders)">
  <form class="relative px-5 w-full h-full flex flex-col justify-center gap-3 text-base font-medium bg-blur z-10" action="<?= e($base_path) ?>/auth/forgot" method="post" onsubmit="return checkEmail()">
    <?= csrf_field() ?>
    <div class="mx-auto w-[88%] flex flex-col">
      <label for="email">Recover Email</label>
      <input type="text" class="inptxt border border[var(--borders)]" id="email" name="email" placeholder="Write a valid email to recover..." minlenght="5" autocomplete="off" tabindex="1" required>
    </div>
    <div class="mx-auto w-[88%] flex justify-end">
      <button type="submit" class="p-2 text-lg font-bold text-[var(--accent)] hover:invert rounded-md cursor-pointer" tabindex="5">Request →</button>
    </div>
    <div class="mx-auto mt-2 w-[88%] flex flex-col gap-1">
      <p class="text-center">Check your email after sending the sending request. <a href="<?= e($base_path) ?>/auth/login" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="6">go back to login</a></p>
      <p class="text-center">Having other problem? <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="7">Check documentation</a></p>
    </div>
  </form>
  <Image class="invert absolute inset-0 lg:relative my-auto w-full h-full bg-[image:var(--background)] overflow-hidden object-cover z-0" src="<?= public_sls('/img/contoour5.png') ?>" alt=""/>
</section>
<script>
  function checkEmail() {
    const email = document.getElementById("email");
    if (!email || email.value.indexOf("@") === -1) {
      alerter("Invalid email!");
      return false;
    }
    return true;
  }
</script>
<?php else: ?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<section class="relative mx-auto w-full h-full md:w-[75%] flex flex-col md:flex-row items-center justify-center gap-2 overflow-x-hidden bg-(--accent) border-x border-solid border-x-(--borders)">
  <div class="relative px-5 w-full h-full flex flex-col items-center justify-center bg-blur z-10">
    <h1 class="mx-auto text-center text-2xl font-extrabold">Forgot password?</h1>
    <h2 class="mx-auto text-center text-lg">Mail your account to ask for password reset</h2>
    <div class="mx-auto flex gap-2">
      <a href="mailto:support@porosive.org" class="px-5 py-2 text-lg font-bold bg-[var(--surface)] hover:invert rounded-md cursor-pointer">email us</a>
      <a href="<?= e($base_path) ?>/settings" class="px-5 py-2 text-lg font-bold bg-[var(--surface)] hover:invert rounded-md cursor-pointer">back to login</a>
    </div>
  </div>
</section>
<?php endif; ?>
