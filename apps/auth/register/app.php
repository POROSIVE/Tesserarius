<?php
declare(strict_types=1);
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;
require_once __DIR__ . "/../../../src/PHPMailer/Exception.php";
require_once __DIR__ . "/../../../src/PHPMailer/PHPMailer.php";
require_once __DIR__ . "/../../../src/PHPMailer/SMTP.php";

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

  $fetch_existing = DB::query("SELECT username, email FROM account where username = ? OR email = ? LIMIT 1", [$username, $email])->fetch_assoc();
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
  $autoApprove = strtolower((string) tsr_env("DISABLE_SMTP", "true")) !== "false";
  $approvalState = $autoApprove ? "approved" : "pending";
  $activationToken = bin2hex(random_bytes(32));
  $hashedActivationToken = $autoApprove ? null : hash("sha256", $activationToken);
  $activationExpiration = $autoApprove ? null : date("Y-m-d H:i:s", time() + 3600);
  try {
    DB::beginTransaction();
    DB::query("INSERT INTO account (id, profile_tag, username, password, email, approval_state, activation_token_hash, activation_expires) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", [$newAccountId, $newProfileTag, $username, $hashedPassword, $email, $approvalState, $hashedActivationToken, $activationExpiration]);
    $account_id = DB::lastId();
    DB::query("INSERT INTO profile (id, profile_tag, profile_name, profile_desc, profile_join, collection, badges, preferences) VALUES (?, ?, ?, ?, NOW(), ?, ?, ?)", [$newProfileId, $newProfileTag, $username, "", $eOwnSoft, $eOwnBadges, $ePref]);
    if ($autoApprove === "false") {
      $isHTTPS = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off") || ($_SERVER["SERVER_PORT"] ?? null) == 443 || (strtolower((string) ($_SERVER["HTTP_X_FORWARDED_PROTO"] ?? "")) === "https");
      $scheme = $isHTTPS ? "https" : "http";
      $host = $_SERVER["HTTPS_HOST"] ?? "localhost";
      $activationUrl = $scheme . "://" . $host . $base_path . "/auth/activate?id=" . $account_id . "&token=" . urlencode($activationToken);
      $mail = new PHPMailer(true);
      $mail->isSMTP();
      $mail->Host     = (string) tsr_env("SMTP_HOST", "smtp.example.com");
      $mail->SMTPAuth = true;
      $mail->Username = (string) tsr_env("SMTP_USER", "");
      $mail->Password = (string) tsr_env("SMTP_PASS", "");
      $mail->Port     = (string) tsr_env("SMTP_PORT", 587);
      $mail->SMTPSecure = ($mail->Port === 465) ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
      $mail->Charset  = "UTF-8";
      $mail->setFrom((string) tsr_env("SMTP_FROM", (string) tsr_env("SMTP_USER", "")), (string) tsr_env("SMTP_FROM_NAME", ""));
      $mail->addAddress($email, $username);
      $mail->isHtml(true);
      $mail->Subject  = "Activate your account Tesserarius Account"; 
      $mail->Body     = "Hello <b>" . e($username) . "</b>,<br><br>Click the link below to activate your account (valid for 1 hour):<br><a href='" . e($activationUrl) . "'>Activate Account</a>";
      $mail->AltBody  = "Hello " . $username . ",\n\nOpen this link to activate your account (valid for 1 hour):\n" . $activationUrl;
      $mail->send();
    }
    DB::commit();
    if ($autoApprove === "true") {
      msg_set("Account Registered! You Login immidiately");
    } else {
      msg_set("Account created! Please check the your email to activate it");
    }
    redir_loc("auth/login");
  } catch (\Throwable $e) {
    DB::rollback();
    error_log("Error when registrating account: " . $e->getMessage());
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