<?php
declare(strict_types=1);
if (SessionManager::webSessionVerify() !== null) return redir_loc("/");
// It's better to be on the same page for login post type check
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim((string) ($_POST["username"] ?? ""));
  $password = (string) ($_POST["password"] ?? "");
  if ($username === "" || $password === "") {
    msg_set("Missing credentials, please try again");
    redir_loc("/auth/login");
  }
  $fetch_user = DB::query("SELECT profile_tag, password, approval_state FROM account WHERE username = ? LIMIT 1", [$username])->fetch_assoc();
  if (!$fetch_user) {
    msg_set("Invalid username");
    redir_loc("/auth/login");
  }
  if ($fetch_user["approval_state"] !== "approved") {
    msg_set("The account is currently inaccessible");
    redir_loc("/auth/login");
  }
  $storedPass = (string) $fetch_user["password"];
  if (!password_verify($password, $storedPass)) {
    msg_set("Invalid password");
    redir_loc("/auth/login");
  }
  session_regenerate_id(true);
  $profile_tag = (string) $fetch_user["profile_tag"];
  $previous_location = get_prev_loc("");
  if (!isset($_POST["session_persisted"])) {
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
      $_SESSION["profile_tag"] = $profile_tag;
      msg_set("Login SUCCESS");
      redir_loc("/" . $previous_location);
    } else {
      msg_set($result["error"]);
      redir_loc("/" . $previous_location);
    }
  }
  $ipAddress = get_client_ip();
  $clientOs = mb_substr(trim((string) ($_POST['os'] ?? 'Browser')), 0, 100);
  $lastLog = date('d/m/Y H:i');
  $result = SessionManager::createSession(
    profile_tag: $profile_tag,
    osid: e($clientOs),
    clientType: "web",
    ipAddress: $ipAddress,
    ttl: SessionManager::SESSION_TTL,
    setCookie: true
  );
  if ($result["ok"]) {
    msg_set("Login SUCCESS");
    redir_loc("/" . $previous_location);
  } else {
    msg_set($result["error"]);
    redir_loc("/" . $previous_location);
  }
}

$meta["body_class"] = "w-full h-screen flex items-center overflow-hidden";
$meta["title"] = "Tesserarius / Login";
?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<section class="relative mx-auto w-full h-full md:w-[75%] flex flex-col md:flex-row items-center justify-center overflow-x-hidden border-x border-solid border-x-(--borders)">
  <form class="relative px-5 w-full h-full flex flex-col justify-center gap-3 text-base font-medium bg-blur z-10" action="<?= e($base_path) ?>/auth/login" method="post">
    <?= csrf_field() ?>
    <h1 class="mx-auto text-center text-xl font-extrabold">LOGIN</h1>
    <input type="text" class="hiddeninp" id="os" name="os" autocomplete="off" tabindex="999" readonly>
    
    <div class="mx-auto w-[88%] flex flex-col">
      <label for="username">Username</label>
      <input type="text" class="inptxt border-b border-gray-400" id="username" name="username" placeholder="Account username..." minlength="3" autocomplete="off" tabindex="1" required>
    </div>
    <div class="mx-auto w-[88%] flex flex-col">
      <label for="password">Password</label>
      <input type="password" class="inptxt border-b border-gray-400" id="password" name="password" placeholder="Input the correct password..." minlength="8" autocomplete="off" tabindex="2" required>
    </div>
    <div class="mx-auto w-[88%] flex items-center gap-2">
      <input type="checkbox" class="cursor-pointer" id="session_persisted" name="session_persisted" placeholder="Input the correct password..." autocomplete="off" tabindex="3">
      <label for="session_persisted" class="cursor-pointer">Keep me signed in</label>
    </div>
    <div class="mx-auto w-[88%] flex flex-col">
      <button type="submit" class="p-2 text-lg font-bold bg-yellow-500 hover:bg-yellow-400 rounded-md cursor-pointer" tabindex="4">LOGIN</button>
    </div>
    <div class="mx-auto mt-2 w-[88%] flex flex-col gap-1">
      <div class="w-full flex justify-between"><a href="<?= e($base_path) ?>/auth/register" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="5">Sign Up</a><a href="<?= e($base_path) ?>/auth/forgot" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="5">Forgot Password?</a></div>
      <p>Having problem logging in? <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="text-[var(--accent)] hover:text-[var(--text)] underline" tabindex="6">Check documentation</a></p>
    </div>
  </form>
  <Image class="invert absolute inset-0 lg:relative my-auto w-full h-full bg-[image:var(--background)] overflow-hidden object-cover z-0" src="<?= public_sls('/img/contoour5.png') ?>" alt=""/>
</section>

<script>
  document.addEventListener('DOMContentLoaded', function() {
    const ua = navigator.userAgent || '';
    let os = 'Desktop';
    if (/Windows/i.test(ua)) os = 'Windows';
    else if (/Mac/i.test(ua)) os = 'macOS';
    else if (/Android/i.test(ua)) os = 'Android';
    else if (/Linux/i.test(ua)) os = 'Linux';
    else if (/iPhone|iPad/i.test(ua)) os = 'iOS';
    const osInput = document.getElementById('os');
    if (osInput) osInput.value = os;
  });
</script>