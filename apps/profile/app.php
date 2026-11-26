<?php
declare(strict_types=1);
save_prev_loc('/profile');
$profileTag = SessionManager::webSessionVerify();

$managerReady = false;
if (isset($_GET["session"])) {
  if (($_GET["session"] !== null && $_GET["session"] === "1") || ($_GET["session"] !== null && $_GET["session"] === 1)) {
    $sessionFetch = DB::query("SELECT * FROM session_logs WHERE profile_tag = ? ", [$profileTag])->fetch_all(MYSQLI_ASSOC);
    $managerReady = true;
  }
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
    $getSess = DB::query("DELETE FROM session_logs WHERE session_token = ? AND profile_tag = ?", [$tobedeleted, $profileTag]);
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
if (!$isOnline) {
  $isOnline = ["is_online" => false,];
}
$profilePic = $fetchProfile["pic"];
$profileName = $fetchProfile["profile_name"];
$profileDesc = $fetchProfile["profile_desc"];
$profileJoin = $fetchProfile["profile_join"];
$profileJoin = reformat_date($profileJoin, "d-m-Y");
$collection = json_decode((string) $fetchProfile["collection"], true) ?: [];
$badges = json_decode((string) $fetchProfile["badges"], true) ?: [];
$preferences = json_decode((string) $fetchProfile["preferences"], true) ?: [];
$private = (bool) ($preferences["private"] ?? false);
$themes = (string) ($preferences["themes"] ?? "0");
$showcased = (string) ($preferences["showcased"] ?? "");
$allowInvites = (bool) ($preferences["allow_invites"] ?? false);
$applied = match ($themes) {
  1 => ['bg' => 'bg-zinc-800', 'fg' => 'bg-amber-500', 'text' => 'text-zinc-200', 'fg-text' => 'text-zinc-900'],
  2 => ['bg' => 'bg-emerald-400', 'fg' => 'bg-blue-500', 'text' => 'text-zinc-900', 'fg-text' => 'text-emerald-900'],
  3 => ['bg' => 'bg-cyan-500', 'fg' => 'bg-emerald-700', 'text' => 'text-emerald-900', 'fg-text' => 'text-cyan-200'],
  default => ['bg' => 'bg-blue-200', 'fg' => 'bg-blue-500', 'text' => 'text-zinc-900', 'fg-text' => 'text-zinc-100'],
};

$isOwningBadge = false;
$ownedBadges = [];
$BadgeFetch = DB::query("SELECT * FROM badge_logs WHERE profile_tag = ? AND ownership_status = 'owned'", [$profileTag])->fetch_all(MYSQLI_ASSOC);
if ($BadgeFetch) {
  foreach ($BadgeFetch as $badgeVal) {
    $id = $badgeVal["id"];
    $obtained_date = $badgeVal["obtained_date"];
    $fetchedBadgeData = DB::query(
      "SELECT * FROM badges WHERE id = ?", [$id]
    )->fetch_assoc();
    if ($fetchedBadgeData) {
      $ownedBadges[(string) $id] = [
        "id"        => (string) $id,
        "badge_name"  => (string) $fetchedBadgeData["badge_name"],
        "badge_desc"  => (string) $fetchedBadgeData["badge_desc"],
        "badge_tier"  => (string) $fetchedBadgeData["badge_tier"],
        "badge_from"  => (string) $fetchedBadgeData["badge_from"],
        "badge_icon"  => (string) $fetchedBadgeData["badge_icon"],
        "obtained_date"  => (string) $obtained_date,
      ];
      $isOwningBadge = true;
    }
  }
}
$loggedToken = (string) ($_COOKIE["session_token"] ?? "");
$meta['title'] = 'Profile | Tesserarius';
?>
<script>
function loadSession(ReqstData) {
    const form = document.forms.EDITSESSION;
    if (!form) return;
    const values = ReqstData.dataset;
    Object.keys(values).forEach((key) => {
        if (form[key]) form[key].value = values[key];
    });
}
</script>

<?php components('nav', ['base_path' => $base_path, 'active' => 'profile']); ?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<?php
if ($managerReady):
?>
<dialog id="session" class="fixed inset-0 w-full h-full flex flex-col bg-default z-[500]">
  <div class="relative mx-auto w-full flex items-center bg-default border-b border-[rgb(65,59,78)] overflow-hidden" onclick="showElem('session');">
    <h2 class="mr-auto p-3 text-xl font-bold">Session Manager</h2>
    <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black">X</p>
  </div>
  <div class="relative p-2 w-full h-full flex flex-col gap-2">
  <?php if ($sessionFetch && !empty($sessionFetch)): ?>
    <?php foreach ($sessionFetch as $s): ?>
    <?php $session_token = (string) $s['session_token']; ?>
    <div class="relative mb-3 py-3 px-4 w-full flex flex-col bg-half-purple shadow-cgcc-white border border-[rgb(65,59,78)] rounded-[5px] gap-[5px] z-[4]">
      <input type="text" class="py-[5px] w-full text-4 whitespace-nowrap bg-transparent border-none overflow-hidden text-white" id="<?= e($session_token) ?>" value="ID: <?= e($session_token) ?>" disabled>
      <div class="relative w-full flex flex-wrap items-center gap-[5px]">
        <p class="relative px-1 py-2 w-full sm:w-[28%] text-[13px] whitespace-nowrap overflow-hidden">
          Address: <?= e($s['logged_address']) ?><span class="blur-censor">.</span>
        </p>
        <p class="px-1 py-2 w-full sm:w-[25%] text-[13px] whitespace-nowrap overflow-hidden">Device: <?= e($s['osid']) ?></p>
        <p class="px-1 py-2 w-full sm:w-[20%] text-[13px] whitespace-nowrap overflow-hidden">Expiry: <?= e($s['expiration_date']) ?></p>
        <p class="px-1 py-2 w-full sm:w-[20%] text-[13px] whitespace-nowrap overflow-hidden">Last login: <?= e($s['last_logged']) ?></p>
        <?php if ($session_token !== $loggedToken): ?>
          <div class="ml-auto flex items-center gap-2">
            <div class="relative p-[5px] w-[28px] h-[28px] flex cursor-pointer hover:bg-white/20 rounded" onclick="copy('<?= e($session_token) ?>');">
              <img src="<?= public_sls('/icon/copy.svg') ?>" alt="Copy" class="w-full h-full object-contain">
            </div>
            <div class="relative p-[5px] w-[28px] h-[28px] flex cursor-pointer hover:bg-red-500/40 rounded" onclick="showElem('deleteSession'); loadSession(this);" data-token="<?= e($session_token) ?>">
              <img src="<?= public_sls('/icon/trash-outline.svg') ?>" alt="Delete" class="w-full h-full object-contain">
            </div>
          </div>
        <?php else: ?>
          <p class="px-1 py-2 ml-auto text-right text-[13px] text-[rgb(4,182,81)] font-bold">Currently Used</p>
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
<div class="relative my-3 p-4 w-[92%] min-h-screen flex flex-col items-center gap-4 bg-blur z-[2]">
  <div class="relative p-4 w-full min-h-[35vh] flex flex-col md:flex-row items-center gap-4 <?= e($applied["bg"]) ?> rounded-xl z-[3]">
    <div class="relative my-auto w-[140px] md:w-[20%] aspect-square flex items-center justify-center z-[4]">
      <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $profileTag .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="relative m-auto aspect-auto h-[80%] bg-[#00000080] object-cover rounded-md z-[4]">
    </div>
    <div class="relative my-auto p-4 w-full md:w-[50%] h-[80%] flex flex-col <?= e($applied["text"]) ?> z-[4]">
      <h1 class="mt-auto w-full text-3xl font-bold text-inherit"><?= e($profileName) ?></h1>
      <p class="text-sm text-inherit"><?= e($profileJoin) ?></p>
      <p class="relative mt-1 py-2 w-full min-h-[12vh] max-h-[20vh] text-sm text-inherit overflow-y-auto"><?= e($profileDesc) ?></p>
    </div>
    <div class="relative my-auto p-4 w-[30%] h-[80%] flex flex-col gap-2 z-[4]">
      <?php
      if ($isOwningBadge && $showcased !== ""):
      ?>
      <div class="relative mx-auto w-[95%] py-3 px-4 flex gap-2 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="relative my-auto h-[8vh] aspect-square flex shrink-0">
          <img src="<?= public_sls('/badge/' . $ownedBadges[$showcased]['badge_from'] . '/' . $ownedBadges[$showcased]['badge_icon']) ?>" alt="<?= e($ownedBadges[$showcased]['badge_name']) ?>" class="relative m-auto h-[80%] aspect-square object-contain rounded-[5px] z-[4]">
        </div>
        <div class="my-auto flex flex-col">
          <h2 class="text-4 font-bold"><?= e($ownedBadges[$showcased]['badge_name']) ?></h2>
          <p class="text-[11px] text-[rgb(179,179,179)]"><?= e($ownedBadges[$showcased]['badge_desc']) ?></p>
          <p class="text-[11px] text-[rgb(179,179,179)]">obtained <?= e($ownedBadges[$showcased]['badge_date']) ?></p>
        </div>
        <a href="<?= e($base_path) ?>/profile/<?= e([$profileTag]) ?>/badge?filter=one&target=<?= e($showcased) ?>" class="link-cover">.</a>
      </div>
      <?php
      elseif (!$isOwningBadge && $showcased === ""):
      ?>
      <div class="relative mx-auto w-[95%] py-3 px-4 flex gap-2 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="my-auto flex flex-col">
          <h2 class="text-sm">You can showcase one of your Badges here.</h2>
        </div>
        <a href="<?= e($base_path) ?>/settings" class="link-cover">.</a>
      </div>
      <?php endif;?>
      <a href="<?= e($base_path) ?>/auth/logout" class="py-3 px-4 mx-auto w-[95%] text-sm rounded-md bg-red-700 hover:bg-red-500">Logout</a>
    </div>
  </div>
  <div class="relative w-full min-h-[40vh] flex flex-col lg:flex-row gap-3 z-[2]">
    <div class="relative mx-auto px-2 py-4 w-full lg:w-[70vw] flex flex-col gap-2 <?= e($applied["bg"]) ?> rounded-md z-[3]">
      <?php
      if ($isOwningBadge):
      ?>
      <div class="relative w-full flex <?= e($applied["fg"]) ?> rounded-t">
        <h2 class="mr-auto p-2 text-xl font-bold <?= e($applied["fg-text"]) ?>">Badge</h2>
      </div>
      <div class="relative w-full flex">
      <?php
        foreach ($ownedBadges as $bId => $bValue):
      ?>
        <div class="relative w-[10vh] h-[10vh] aspect-square z-[4] border border-[rgb(65,59,78)] rounded-[5px] p-1 bg-black/20">
          <img src="<?= public_sls('/ab/' . $bValue['badge_pack_id'] . '/' . $bValue['badge_icon']) ?>" alt="<?= e($bValue['badge_name']) ?>" class="w-full h-full object-contain">
          <a href="<?= e($base_path) ?>/profile/<?= e([$profileTag]) ?>/badge?filter=one&target=<?= e((string) $bValue['badge_name']) ?>" class="link-cover hover:bg-white/20">.</a>
        </div>
      <?php
        endforeach;
      ?>
      </div>
      <?php
      endif;
      ?>
    </div>
    <div class="relative mx-auto px-2 py-4 w-full lg:w-[30vw] flex flex-col gap-2 <?= e($applied["bg"]) ?> rounded-md z-[3]">
      <div class="relative w-full flex <?= e($applied["fg"]) ?> rounded-t">
        <h2 class="mr-auto p-2 text-xl font-bold <?= e($applied["fg-text"]) ?>">Is <?= e($isOnline["is_online"] === true ? 'Online' : 'Offline') ?></h2>
      </div>
      <?php if ($managerReady): ?>
      <button class="py-3 px-4 mx-auto w-full text-sm rounded-md bg-default text-left" onclick="showElem('session')">Session Manager</button>
      <?php else: ?>
      <a href="<?= e($base_path) ?>/profile?session=1" class="py-3 px-4 mx-auto w-full text-sm rounded-md bg-default">Session Manager</a>
      <?php endif;?>
      <a href="<?= e($base_path) ?>/profile/<?= e($profileTag) ?>" class="py-3 px-4 mx-auto w-full text-sm rounded-md bg-default">see as public</a>
    </div>
  </div>
</div>