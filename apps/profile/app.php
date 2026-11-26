<?php
declare(strict_types=1);
save_prev_loc('/profile');
$profileTag = SessionManager::webSessionVerify();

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

$BadgeFetch = DB::query(
  "SELECT * FROM badge_logs WHERE profile_tag = ? WHERE ownership_status = 'owned'", [$profileTag]
)->fetch_assoc();
if (!$BadgeFetch) {
  $BadgeFetch = null;
}
foreach ($BadgeFetch as $badgeIds => $badgeVal) {
  $UUID = $badgeVal["uuid"];
  $fetchedBadgeData = DB::query(
    "SELECT * FROM badges WHERE profile_tag = ? WHERE uuid = ?", [$UUID]
  )->fetch_assoc();
  if ($fetchedBadgeData) {
    $ownedBadges[(string) $UUID] = [
      "uuid"        => (string) $UUID,
      "badge_name"  => (string) $fetchedBadgeData["badge_name"],
      "badge_desc"  => (string) $fetchedBadgeData["badge_desc"],
      "badge_tier"  => (string) $fetchedBadgeData["badge_tier"],
      "badge_from"  => (string) $fetchedBadgeData["badge_from"],
      "badge_date"  => (string) $fetchedBadgeData["badge_date"],
      "badge_icon"  => (string) $fetchedBadgeData["badge_icon"],
    ];
  }
}

$meta['title'] = 'Profile | Tesserarius';
?>

<?php components('nav', ['base_path' => $base_path, 'active' => 'profile']); ?>
<div class="relative my-3 p-4 w-[92%] min-h-screen flex flex-col items-center gap-4 bg-blur rounded-xl z-[2]">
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
      if ($ownedBadges && $showcased !== ""):
      ?>
      <div class="relative mx-auto w-[95%] py-3 px-4 flex gap-2 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="relative my-auto h-[8vh] aspect-square flex shrink-0">
          <img src="<?= public_asset('/badge/' . $ownedBadges[$showcased]['badge_from'] . '/' . $ownedBadges[$showcased]['badge_icon']) ?>" alt="<?= e($ownedBadges[$showcased]['badge_name']) ?>" class="relative m-auto h-[80%] aspect-square object-contain rounded-[5px] z-[4]">
        </div>
        <div class="my-auto flex flex-col">
          <h2 class="text-[15px] font-bold"><?= e($ownedBadges[$showcased]['badge_name']) ?></h2>
          <p class="text-[11px] text-[rgb(179,179,179)]"><?= e($ownedBadges[$showcased]['badge_desc']) ?></p>
          <p class="text-[11px] text-[rgb(179,179,179)]">obtained <?= e($ownedBadges[$showcased]['badge_date']) ?></p>
        </div>
        <a href="<?= e($base_path) ?>/profile/<?= e([$profileTag]) ?>/badge?filter=one&target=<?= e($favbadge) ?>" class="link-cover">.</a>
      </div>
      <?php
      elseif ($ownedBadges && $showcased === ""):
      ?>
      <div class="relative mx-auto w-[95%] py-3 px-4 flex gap-2 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="my-auto flex flex-col">
          <h2 class="text-sm">You can feature one of your favorite Badges here.</h2>
        </div>
        <a href="<?= e($base_path) ?>/settings" class="link-cover">.</a>
      </div>
      <?php endif;?>
      <a href="<?= e($base_path) ?>/profile/<?= e([$profileTag]) ?>" class="py-3 px-4 mx-auto w-[95%] text-sm rounded-md bg-default">see as public</a>
      <a href="<?= e($base_path) ?>/auth/logout" class="py-3 px-4 mx-auto w-[95%] text-sm rounded-md bg-red-700 hover:bg-red-500">Logout</a>
    </div>
  </div>
  <div class="relative p-2 w-full min-h-[40vh] flex flex-col lg:flex-row gap-2 <?= e($applied["bg"]) ?> rounded-md z-[2]">
    <div class="relative mx-auto px-2 py-4 w-full lg:w-[70vw] flex flex-col gap-2 z-[3]">
      <?php
      if ($ownedBadges):
      ?>
      <div class="relative w-full flex <?= e($applied["fg"]) ?> rounded-t">
        <h2 class="mr-auto p-2 text-xl font-bold <?= e($applied["fg-text"]) ?>">Badge</h2>
      </div>
      <div class="relative w-full flex">
      <?php
        foreach ($ownedBadges as $bId => $bValueue):
      ?>
        <div class="relative w-[10vh] h-[10vh] aspect-square z-[4] border border-[rgb(65,59,78)] rounded-[5px] p-1 bg-black/20">
          <img src="<?= public_asset('/ab/' . $bValue['badgeRefs'] . '/' . $bValue['badgeIcon']) ?>" alt="<?= e($bValue['badgeName']) ?>" class="w-full h-full object-contain">
          <a href="<?= e($base_path) ?>/profile/<?= e([$profileTag]) ?>/badge?filter=one&target=<?= e((string) $bId) ?>" class="link-cover hover:bg-white/20">.</a>
        </div>
      <?php
        endforeach;
      ?>
      </div>
      <?php
      endif;
      ?>
    </div>
    <div class="relative mx-auto px-2 py-4 w-full lg:w-[30vw] flex flex-col gap-2 z-[3]">
      <div class="relative w-full flex <?= e($applied["fg"]) ?> rounded-t">
        <h2 class="mr-auto p-2 text-xl font-bold <?= e($applied["fg-text"]) ?>">Is <?= e($isOnline["is_online"] === true ? 'Online' : 'Offline') ?></h2>
      </div>
    </div>
  </div>
</div>