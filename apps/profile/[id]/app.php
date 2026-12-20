<?php
declare(strict_types=1);
$opened_id = trim((string) ($params["id"] ?? $_GET["id"]));
if ($opened_id === "" || $opened_id === null) {
  msg_set("Empty id");
  redir_loc("/");
}
$fetchProfile = DB::query(
  "SELECT profile.*, account.approval_state FROM profile INNER JOIN account ON profile.profile_tag = account.profile_tag
   WHERE account.approval_state = \x27approved\x27 AND profile.profile_tag = ? LIMIT 1", [$opened_id]
)->fetch_assoc();
if (!$fetchProfile) {
  msg_set("Cannot access profile data");
  redir_loc("/");
}
$isOnline = DB::query(
  "SELECT EXISTS (SELECT 1 FROM session_logs WHERE profile_tag = ? AND expiration_date > UTC_TIMESTAMP() AND last_logged >= UTC_TIMESTAMP() - INTERVAL 120 SECOND) AS is_online", [$opened_id]
)->fetch_assoc();
if (!$isOnline) {
  $isOnline = ["is_online" => false,];
}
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
if ($private === false) {
  $BadgeFetch = DB::query("SELECT * FROM badge_logs WHERE profile_tag = ? AND ownership_status = 'owned'", [$opened_id])->fetch_all(MYSQLI_ASSOC);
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
}

$meta["title"] ="Tesserarius / " . $profileName ." profile";
?>

<?php components('nav', ['base_path' => $base_path, 'active' => '']); ?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<div data-theme="<?= e($themes) ?>" class="relative my-4 w-full lg:max-w-6xl flex flex-col items-center gap-4 bg-[image:var(--profile-bg)] bg-blur text-[var(--text)] border-2 border-solid border-[var(--borders)] rounded-xl overflow-hidden z-[2]">
  <div class="relative p-4 md:p-8 w-full lg:min-h-[20vh] flex flex-col md:flex-row items-center gap-4 text-inherit z-[3]">
    <div class="relative w-32 h-32 shrink-0 z-[4]">
      <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $opened_id .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="w-full h-full bg-transparent border border-solid border-[var(--borders)] object-cover rounded-md z-[4]">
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
          <a href="<?= e($base_path) ?>/profile/<?= e($opened_id) ?>/badge?filter=one&target=<?= e((string) $bValue['id']) ?>" class="link-cover hover:bg-white/20">.</a>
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
          <img src="<?= public_sls('/badge/' . $ownedBadges[$showcased]['badge_from'] . '/' . $ownedBadges[$showcased]['badge_icon']) ?>" alt="<?= e($ownedBadges[$showcased]['badge_name']) ?>" class="relative m-auto h-[80%] aspect-square object-cover rounded-[5px] z-[4]">
        </div>
        <div class="relative my-auto flex flex-col">
          <h2 class="relative text-lg font-bold text-nowrap overflow-hidden"><?= e($ownedBadges[$showcased]['badge_name']) ?></h2>
          <p class="relative text-sm text-gray-500 text-nowrap overflow-hidden"><?= e($ownedBadges[$showcased]['obtained_date']) ?></p>
        </div>
        <a href="<?= e($base_path) ?>/profile/<?= e($opened_id) ?>/badge?filter=one&target=<?= e($showcased) ?>" class="link-cover">.</a>
      </div>
      <?php endif;?>
      <div class="relative w-full hidden md:flex bg-[var(--accent)] rounded">
        <h2 class="mr-auto p-2 text-xl font-bold text-[var(--accent-text)]"><?= $isOnline ? '● Online' : '○ Offline' ?></h2>
      </div>
    </div>
  </div>
</div>