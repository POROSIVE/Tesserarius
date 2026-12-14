<?php
declare(strict_types=1);  
if (SessionManager::webSessionVerify() !== null) return redir_loc("/");
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $email     = trim((string) ($_POST["email"] ?? ""));
  $username  = trim((string) ($_POST["username"] ?? ""));
  $password  = (string) ($_POST["password"] ?? "");
  if ($email === "" || $username === "" || $password === "") {
    msg_set("Missing credentials, please try again");
    redir_loc("/auth/register");
  }
  if (mb_strlen($username) > 255 || !preg_match("/^[A-Za-z0-9_.-]+$/", $username)) {
    msg_set("Invalid username");
    redir_loc("/auth/register");
  }
  if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 500) {
    msg_set("Invalid email address");
    redir_loc("/auth/register");
  }
  if (mb_strlen($password) < 8 || mb_strlen($password) > 255) {
    msg_set("Password must between 8 to 255 characters");
    redir_loc("/auth/register");
  }

  $fetch_existing = DB::query("SELECT username, email FROM account where (username = ? OR email = ?) AND approval_state = 'approved' LIMIT 1", [$username, $email])->fetch_assoc();
  if ($fetch_existing) {
    if ($fetch_existing["username"] === $username) {
      msg_set("Username taken");
      redir_loc("/auth/register");
    }
    if ($fetch_existing["email"] === $email) {
      msg_set("Account with this email already exist");
      redir_loc("/auth/register");
    }
  }

  $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
  $newAccountId = genId();
  $newProfileId = genId();
  $newProfileTag = genId();
  $registeredDate = date("d-m-Y");
  $ownedSoftware = [];
  $ownedBadges = [];
  $preferences = [
    "private"  => false, 
    "themes"  => "0",
    "showcased"  => "",
    "allow_invites"  => false,
  ];
  $eOwnSoft = json_encode($ownedSoftware, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
  $eOwnBadges = json_encode($ownedBadges, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
  $ePref = json_encode($preferences, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
  $autoApprove = !smtp_enabled();
  $approvalState = $autoApprove ? "approved" : "pending";
  $activationToken = bin2hex(random_bytes(32));
  $hashedActivationToken = $autoApprove ? null : hash("sha256", $activationToken);
  $activationExpiration = $autoApprove ? null : date("Y-m-d H:i:s", time() + 3600);
  try {
    DB::beginTransaction();
    DB::query("INSERT INTO account (id, profile_tag, username, password, email, approval_state, activation_token_hash, activation_expires) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", [$newAccountId, $newProfileTag, $username, $hashedPassword, $email, $approvalState, $hashedActivationToken, $activationExpiration]);
    DB::query("INSERT INTO profile (id, profile_tag, profile_name, profile_desc, profile_join, collection, badges, preferences) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?)", [$newProfileId, $newProfileTag, $username, "", $eOwnSoft, $eOwnBadges, $ePref]);
    if (smtp_enabled()) {
      $isHTTPS        = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($_SERVER["SERVER_PORT"] ?? null) == 443 || (strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https");
      $scheme         = $isHTTPS ? "https" : "http";
      $host           = $_SERVER["HTTP_HOST"] ?? "localhost";
      $usernameHtml   = htmlspecialchars($username, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
      $activationUrl  = $scheme . "://" . $host . $base_path . "/auth/activate?id=" . urlencode($newAccountId) . "&token=" . urlencode($activationToken);
      $safeUrl        = e($activationUrl);
      $subject        = "Activate your Tesserarius Account";
      $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Activate your Tesserarius Account</title>
</head>
<body style="margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#f4f4f6;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="padding:40px 16px;">
    <tr>
      <td align="center">
        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px;background-color:#16181f;border:1px solid #262934;border-top:3px solid #eab308;border-radius:10px;overflow:hidden;">
          <tr>
            <td style="padding:28px 32px 20px 32px;border-bottom:1px solid #262934;">
              <div style="font-size:18px;font-weight:800;letter-spacing:3px;color:#ffffff;text-transform:uppercase;">
                TESSERARIUS
              </div>
              <div style="margin-top:4px;font-size:11px;letter-spacing:1.5px;color:#9ca3af;text-transform:uppercase;">
                Account Verification &middot; Porosive
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:32px;">
              <h1 style="margin:0 0 12px 0;font-size:22px;font-weight:700;color:#ffffff;line-height:1.3;">
                Activate your account
              </h1>
              <p style="margin:0 0 20px 0;font-size:15px;line-height:1.6;color:#d1d5db;">
                Hi <strong style="color:#ffffff;">{$usernameHtml}</strong>, thanks alot for trying out Tesserarius. Confirm your email address below to unlock your account.
              </p>
              <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:28px 0;">
                <tr>
                  <td align="center" bgcolor="#eab308" style="border-radius:6px;">
                    <a href="{$safeUrl}" target="_blank" style="display:inline-block;padding:14px 28px;font-size:14px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:#0b0c10;text-decoration:none;border-radius:6px;">
                      Activate Account
                    </a>
                  </td>
                </tr>
              </table>
              <p style="margin:0 0 20px 0;font-size:13px;line-height:1.5;color:#9ca3af;">
                This link will expire in <strong style="color:#f4f4f6;">1 hour</strong>. If the button doesn't work, copy and paste this URL into your browser:
              </p>
              <div style="padding:12px 14px;background-color:#0f1117;border:1px solid #262934;border-radius:6px;font-family:Consolas,'Courier New',monospace;font-size:12px;line-height:1.5;color:#eab308;word-break:break-all;">
                {$safeUrl}
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:20px 32px;background-color:#11131a;border-top:1px solid #262934;font-size:12px;line-height:1.6;color:#6b7280;">
              You received this email because an account was registered on Tesserarius with this address. If this wasn't you, you can ignore it.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
      $altBody  = "Hello " . $username . ",\n\nOpen this link to activate your account (valid for 1 hour):\n" . $activationUrl;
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
    }
    DB::commit();
    if ($autoApprove) {
      msg_set("Account Registered! You can login immediately");
    } else {
      msg_set("Account created! Please check the your email to activate it");
    }
    redir_loc("auth/login");
  } catch (\Throwable $e) {
    DB::rollback();
    error_log("Error when registering account: " . $e->getMessage());
    msg_set("Failed to register account");
    redir_loc("/auth/register");
  }
}

$meta["body_class"] = "w-full h-screen flex item-center bg-def-1 overflow-hidden";
$meta["title"] = "Tesserarius / Register";
?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<section class="relative mx-auto w-full h-full md:w-[75%] flex flex-col md:flex-row items-center justify-center overflow-x-hidden border-x border-solid border-x-(--borders)">
  <form class="relative px-5 w-full h-full flex flex-col justify-center gap-3 text-base font-medium bg-blur z-10" action="<?= e($base_path) ?>/auth/register" method="post" onsubmit="return checkEmail()">
    <?= csrf_field() ?>
    <h1 class="mx-auto text-center text-xl font-extrabold">REGISTER</h1>
    <div class="mx-auto w-[88%] flex flex-col">
      <label for="email">Email</label>
      <input type="text" class="inptxt border-b border-gray-400" id="email" name="email" placeholder="Write a valid email..." minlenght="5" autocomplete="off" tabindex="1" required>
    </div>
    <div class="mx-auto w-[88%] flex flex-col">
      <label for="username">Username</label>
      <input type="text" class="inptxt border-b border-gray-400" id="username" name="username" placeholder="Account username..." autocomplete="off" tabindex="2" required>
    </div>
    <div class="mx-auto w-[88%] flex flex-col">
      <label for="password">Password</label>
      <input type="password" class="inptxt border-b border-gray-400" id="password" name="password" placeholder="Input the correct password..." minlenght="8" autocomplete="off" tabindex="3" required>
    </div>
    <div class="mx-auto w-[88%] flex flex-col">
      <button type="submit" class="p-2 text-lg font-bold bg-yellow-500 hover:bg-yellow-400 rounded-md cursor-pointer" tabindex="5">REGISTER</button>
    </div>
    <div class="mx-auto mt-2 w-[88%] flex flex-col gap-1">
      <p class="text-center">Already have an account? <a href="<?= e($base_path) ?>/auth/login" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="6">Login</a></p>
      <p class="text-center">Having problem registering? <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="7">Check documentation</a></p>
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