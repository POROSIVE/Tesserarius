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

  $fetch_existing = DB::query("SELECT password FROM account where profile_tag = ? LIMIT 1", [$profileTag])->fetch_assoc();
  if (!$fetch_existing) {
    msg_set("Account inexistent");
    redir_loc("/settings");
  }
  $storedPass = (string) $fetch_existing["password"];
  if (!password_verify($currentPassword, $storedPass)) {
    msg_set("Invalid current password");
    redir_loc("/auth/reset");
  }

  try {
    $hashedNewPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    DB::query("UPDATE account SET password = ? WHERE profile_tag = ?", [$hashedNewPassword, $profileTag]);
    msg_set("Password updated!");
    redir_loc("/settings");
  } catch (\Throwable $e) {
    DB::rollback();
    error_log("Error when registrating account: " . $e->getMessage());
    msg_set("Failed to register account");
    redir_loc("/auth/reset");
  }
}

$meta["body_class"] = "w-full h-screen flex items-center bg-def-1 overflow-hidden";
$meta["title"] = "Tesserarius / Reset Password";
?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<section class="relative mx-auto w-full h-full md:w-[75%] flex flex-col md:flex-row items-center justify-center gap-2 overflow-x-hidden bg-(--surface-card) border-x border-solid border-x-(--borders)">
  <form class="relative px-5 w-full h-full flex flex-col gap-3 text-base font-medium bg-blur z-10" action="<?= e($base_path) ?>/auth/reset" method="post">
    <?= csrf_field() ?>
    <div class="mx-auto mt-5 mb-auto w-[88%] flex justify-between">
      <div class="flex flex-col gap-1">
        <h1 class="text-lg sm:text-xl font-semibold tracking-tight text-(--foreground)">
          Resetting as
        </h1>
        <p class="text-sm text-(--foreground-2)">
          <?= $profileTag ?>
        </p>
      </div>
      <a href="<?= e($base_path) ?>/settings" class="px-5 h-10 flex items-center justify-center text-xs font-semibold text-(--foreground-2) bg-black border border-solid border-(--borders) rounded-full hover:invert">
        Back to Settings
      </a>
    </div>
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
    <div class="mx-auto mt-2 mb-auto w-[88%] flex flex-col gap-1">
      <p class="text-center">Having problem? <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="7">Check documentation</a></p>
    </div>
  </form>
  <Image class="invert absolute inset-0 lg:relative my-auto w-full h-full bg-[image:var(--background)] overflow-hidden object-cover z-0" src="<?= public_sls('/icon/person.svg') ?>" alt=""/>
</section>