<?php
declare(strict_types=1);
save_prev_loc('/profile');
$profileTag = SessionManager::auth_required();
$managerReady = false;
$sessionFetch = [];
if (isset($_GET["session"]) && (string) $_GET["session"] === "1") {
  $sessionFetch = DB::query("SELECT * FROM session_logs WHERE profile_tag = ? ", [$profileTag])->fetch_all(MYSQLI_ASSOC);
  $managerReady = true;
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = $_POST["_action"] ?? "";
  if ($action === "delete") {
    $tobedeleted = trim((string) ($_POST["token"] ?? ""));
    if ($tobedeleted === "") {
      msg_set("No token inserted :/");
      redir_loc("/profile");
    }
    if (!empty($_COOKIE['session_token']) && $tobedeleted === $_COOKIE['session_token']) {
      msg_set("Cannot delete currently used session, please logout instead");
      redir_loc("/profile");
    }
    DB::query("DELETE FROM session_logs WHERE session_token = ? AND profile_tag = ?", [$tobedeleted, $profileTag]);
    msg_set("Session deleted");
    redir_loc("/profile");
  }
}

$fetchProfile = DB::query(
  "SELECT profile.*, account.approval_state FROM profile INNER JOIN account ON profile.profile_tag = account.profile_tag
   WHERE account.approval_state = 'approved' AND profile.profile_tag = ? LIMIT 1", [$profileTag]
)->fetch_assoc();
if (!$fetchProfile) {
  msg_set("Cannot access logged account profile");
  redir_loc("/");
}
$isOnline = DB::query(
  "SELECT EXISTS (SELECT 1 FROM session_logs WHERE profile_tag = ? AND expiration_date > UTC_TIMESTAMP() AND last_logged >= UTC_TIMESTAMP() - INTERVAL 120 SECOND) AS is_online", [$profileTag]
)->fetch_assoc();
$isOnline = (bool) ($isOnline["is_online"] ?? false);
$profilePic = $fetchProfile["pic"];
$profileName = $fetchProfile["profile_name"];
$profileDesc = $fetchProfile["profile_desc"];
$profileJoin = reformat_date((string) ($fetchProfile["profile_join"] ?? ""), "M d, Y");
$preferences = json_decode((string) $fetchProfile["preferences"], true) ?: [];
$private = (bool) ($preferences["private"] ?? false);
$themes = (string) ($preferences["themes"] ?? "0");
$showcased = (string) ($preferences["showcased"] ?? "");
$allowInvites = (bool) ($preferences["allow_invites"] ?? false);

$isOwningBadge = false;
$ownedBadges = [];
$BadgeFetch = DB::query("SELECT * FROM badge_logs WHERE profile_tag = ? AND ownership_status = 'owned'", [$profileTag])->fetch_all(MYSQLI_ASSOC);
if ($BadgeFetch) {
  foreach ($BadgeFetch as $badgeVal) {
    $badge_id = $badgeVal["badge_id"];
    $obtained_date = $badgeVal["obtained_date"];
    $fetchedBadgeData = DB::query(
      "SELECT * FROM badge WHERE id = ?", [$badge_id]
    )->fetch_assoc();
    if ($fetchedBadgeData) {
      $ownedBadges[(string) $badge_id] = [
        "id"        => (string) $badge_id,
        "badge_name"  => (string) $fetchedBadgeData["badge_name"],
        "badge_desc"  => (string) $fetchedBadgeData["badge_desc"],
        "badge_tier"  => (string) $fetchedBadgeData["badge_tier"],
        "badge_from"  => (string) $fetchedBadgeData["badge_from"],
        "badge_icon"  => (string) $fetchedBadgeData["badge_icon"],
        "obtained_date"  => (string) $obtained_date,
        "badge_pack_id"  => (string) $fetchedBadgeData["badge_pack_id"],
      ];
      $isOwningBadge = true;
    }
  }
}
$loggedToken = (string) ($_SESSION["session_token"] ?? "");
if (!isset($_SESSION["session_token"])) {
  $loggedToken = (string) ($_COOKIE["session_token"] ?? "");
}
$meta['title'] = 'Tesserarius / Profile';
?>
<script>
function loadSession(ReqstData) {
  const form = document.forms.SESSION;
  if (!form) return;
  const values = ReqstData.dataset;
  Object.keys(values).forEach((key) => {
      if (form[key]) form[key].value = values[key];
  });
}
</script>

<?php components('nav', ['base_path' => $base_path, 'active' => 'profile']); ?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<div data-theme="<?= e($themes) ?>" class="relative my-4 w-full lg:max-w-6xl flex flex-col items-center gap-4 bg-[image:var(--profile-bg)] bg-blur text-[var(--text)] border-2 border-solid border-[var(--borders)] rounded-xl overflow-hidden z-[2]">
  <div class="relative p-4 md:p-8 w-full lg:min-h-[20vh] flex flex-col md:flex-row items-center gap-4 text-inherit z-[3]">
    <div class="relative w-32 h-32 shrink-0 z-[4]">
      <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $profileTag .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="w-full h-full bg-transparent border border-solid border-[var(--borders)] object-cover rounded-md z-[4]">
      <span class="absolute -bottom-2 -right-2 size-4 border-2 rounded-full border-[var(--borders)] <?= $isOnline ? 'bg-green-500' : 'bg-gray-500' ?>"></span>
    </div>
    <div class="relative mt-auto p-4 w-full md:w-[50%] flex flex-col text-inherit z-[4]">
      <h1 class="w-full text-3xl font-bold text-inherit"><?= e($profileName) ?></h1>
      <p class="text-sm text-[var(--muted)]"><?= e($profileJoin) ?></p>
      <p class="relative mt-1 py-2 w-full max-w-2xl max-h-[20vh] text-sm text-inherit whitespace-pre-line"><?= e($profileDesc) ?></p>
    </div>
    <div class="relative mt-auto w-full flex md:hidden bg-[var(--accent)] rounded">
      <h2 class="mr-auto p-2 text-xl font-bold text-[var(--accent-text)]"><?= $isOnline ? '● Online' : '○ Offline' ?></h2>
    </div>
  </div>
  <div class="relative p-4 w-full lg:min-h-[40vh] flex flex-col portrait:flex-col-reverse lg:flex-row gap-4 bg-[var(--surface)] rounded z-[2]">
    <div class="relative mx-auto w-full lg:w-[70vw] flex flex-col gap-2 rounded-l z-[3]">
      <?php
      if ($isOwningBadge):
      ?>
      <div class="relative w-full flex bg-[var(--accent)] rounded-t">
        <h2 class="mr-auto p-2 text-xl font-bold text-[var(--accent-text)]">Badge</h2>
      </div>
      <div class="relative w-full flex">
      <?php
        foreach ($ownedBadges as $bId => $bValue):
      ?>
        <div class="relative w-[10vh] h-[10vh] aspect-square z-[4] rounded-md overflow-hidden">
          <img src="<?= public_sls('/badge/' . $bValue['badge_pack_id'] . '/' . $bValue['badge_icon']) ?>" alt="<?= e($bValue['badge_name']) ?>" class="w-full h-full object-cover">
          <a href="<?= e($base_path) ?>/profile/<?= e($profileTag) ?>/badge?filter=one&target=<?= e((string) $bValue['id']) ?>" class="link-cover hover:bg-white/20">.</a>
        </div>
      <?php
        endforeach;
      ?>
      </div>
      <?php
      endif;
      ?>
    </div>
    <div class="relative mx-auto w-full lg:w-[30vw] lg:max-w-[30%] flex flex-col gap-2 rounded-r z-[3]">
      <?php
      if ($isOwningBadge && $showcased !== ""):
      ?>
      <div class="relative mx-auto w-full py-3 px-4 flex gap-2 bg-default shadow-black border border-[var(--borders)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="relative my-auto h-[8vh] aspect-square flex shrink-0">
          <img src="<?= public_sls('/badge/' . $ownedBadges[$showcased]['badge_from'] . '/' . $ownedBadges[$showcased]['badge_icon']) ?>" alt="<?= e($ownedBadges[$showcased]['badge_name']) ?>" class="relative m-auto h-[80%] aspect-square object-cover rounded-1 z-[4]">
        </div>
        <div class="relative my-auto flex flex-col">
          <h2 class="relative text-lg font-bold text-nowrap overflow-hidden"><?= e($ownedBadges[$showcased]['badge_name']) ?></h2>
          <p class="relative text-sm text-gray-500 text-nowrap overflow-hidden"><?= e($ownedBadges[$showcased]['obtained_date']) ?></p>
        </div>
        <a href="<?= e($base_path) ?>/profile/<?= e($profileTag) ?>/badge?filter=one&target=<?= e($showcased) ?>" class="link-cover">.</a>
      </div>
      <?php
      elseif (!$isOwningBadge && $showcased === ""):
      ?>
      <div class="relative mx-auto w-full py-3 px-4 flex gap-2 bg-default shadow-black border border-[var(--borders)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="my-auto flex flex-col">
          <h2 class="text-sm">You can showcase one of your Badges here.</h2>
        </div>
        <a href="<?= e($base_path) ?>/settings" class="link-cover">.</a>
      </div>
      <?php endif;?>
      <div class="relative w-full hidden md:flex bg-[var(--accent)] rounded">
        <h2 class="mr-auto p-2 text-xl font-bold text-[var(--accent-text)]"><?= $isOnline ? '● Online' : '○ Offline' ?></h2>
      </div>
      <?php if ($managerReady): ?>
      <button class="py-3 px-4 mx-auto w-full text-sm rounded-md bg-default text-left" onclick="showElem('session')">Session Manager</button>
      <?php else: ?>
      <a href="<?= e($base_path) ?>/profile?session=1" class="py-3 px-4 mx-auto w-full text-sm rounded-md bg-default">Session Manager</a>
      <?php endif;?>
      <a href="<?= e($base_path) ?>/profile/<?= e($profileTag) ?>" class="py-3 px-4 mx-auto w-full text-sm rounded-md bg-default">see as public</a>
    </div>
  </div>
  <?php
  if ($managerReady):
  ?>
  <dialog id="session" class="relative w-full lg:min-h-[40vh] flex flex-col bg-default z-[500] rounded overflow-hidden">
    <div class="relative mx-auto w-full flex items-center bg-[var(--surface)] border-b border-[var(--borders)] overflow-hidden" onclick="showElem('session');">
      <h2 class="mr-auto p-3 text-xl font-bold">Session Manager</h2>
      <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black">X</p>
    </div>
    <div class="relative p-2 w-full h-full flex flex-col gap-2">
    <?php if ($sessionFetch && !empty($sessionFetch)): ?>
      <?php foreach ($sessionFetch as $s): ?>
      <?php $fetchedSessionToken = (string) $s['session_token']; ?>
      <div class="relative mb-3 py-3 px-4 w-full flex flex-col bg-[var(--surface)] border border-[var(--borders)] rounded-1 gap-1 z-[4]">
        <input type="text" class="py-1 w-full text-4 whitespace-nowrap bg-transparent border-none overflow-hidden text-inherit" id="<?= e($fetchedSessionToken) ?>" value="ID: <?= e($fetchedSessionToken) ?>" disabled>
        <div class="relative w-full flex flex-wrap items-center gap-1">
          <p class="relative px-1 py-2 w-full sm:w-[28%] text-xs whitespace-nowrap overflow-hidden">
            Address: <?= e($s['logged_address']) ?><span class="blur-censor">.</span>
          </p>
          <p class="px-1 py-2 w-full sm:w-[25%] text-xs whitespace-nowrap overflow-hidden">Device: <?= e($s['osid']) ?></p>
          <p class="px-1 py-2 w-full sm:w-[20%] text-xs whitespace-nowrap overflow-hidden">Expiration: <?= e($s['expiration_date']) ?></p>
          <p class="px-1 py-2 w-full sm:w-[20%] text-xs whitespace-nowrap overflow-hidden">Last login: <?= e($s['last_logged']) ?></p>
          <?php if ($fetchedSessionToken !== $loggedToken): ?>
            <div class="ml-auto flex items-center gap-2">
              <div class="relative p-1 w-[28px] h-[28px] flex cursor-pointer hover:bg-white/20 rounded" onclick="copy('<?= e($fetchedSessionToken) ?>');">
                <img src="<?= public_sls('/icon/copy.svg') ?>" alt="Copy" class="w-full h-full object-contain">
              </div>
              <div class="relative p-1 w-[28px] h-[28px] flex cursor-pointer hover:bg-red-500/40 rounded" onclick="showElem('deleteSession'); loadSession(this);" data-token="<?= e($fetchedSessionToken) ?>">
                <img src="<?= public_sls('/icon/trash-outline.svg') ?>" alt="Delete" class="w-full h-full object-contain">
              </div>
            </div>
          <?php else: ?>
            <p class="px-1 py-2 ml-auto text-right text-xs text-[rgb(4,182,81)] font-bold">Currently Used</p>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?>
      <div class="relative w-full min-h-[50vh] flex items-center justify-center">
        <p class="p-4 w-full text-center text-4">No Session found</p>
      </div>
      <?php endif; ?>
    </div>
  </div>
  </dialog>
  <dialog id="deleteSession" class="fixed p-3 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 py-[25px] min-w-[22vw] max-h-[50vh] hidden flex-col bg-default rounded-md z-[600]">
    <form class="w-full h-full flex flex-col" name="SESSION" action="<?= e($base_path) ?>/profile" method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="_action" value="delete">
      <input class="hiddeninp" type="text" name="token" hidden>
      <h2 class="w-full text-xl text-center font-bold">Deleted session will be uncoverable</h2>
      <input class="mt-2 py-2 w-full text-lg text-center bg-[red] border border-[#818181] hover:border-white cursor-pointer rounded-sm" type="submit" name="submit" value="YES">
    </form>
    <button class="mt-1 py-2 w-full text-lg text-center text-black bg-white border border-[#818181] hover:border-white cursor-pointer rounded-sm" onclick="showElem('deleteSession')">NO</button>
  </dialog>
  <?php endif;?>
</div>