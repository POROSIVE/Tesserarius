<?php
declare(strict_types=1);
$opened_id = trim((string) ($params["id"] ?? $_GET["id"]));
if ($opened_id === "" || $opened_id === null) {
  msg_set("Empty id");
  redir_loc("/");
}
$fetchProfile = DB::query(
  "SELECT profile.*, account.approval_state FROM profile INNER JOIN account ON profile.profile_tag = account.profile_tag
   WHERE account.approval_state = 'approved' AND profile.profile_tag = ? LIMIT 1", [$opened_id]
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
$profileJoin = $fetchProfile["profile_join"];
$profileJoin = reformat_date($profileJoin, "d-m-Y");
$preferences = json_decode((string) $fetchProfile["preferences"], true) ?: [];
$private = (bool) ($preferences["private"] ?? false);
$themes = (string) ($preferences["themes"] ?? "0");
$showcased = (string) ($preferences["showcased"] ?? "");
$allowInvites = (bool) ($preferences["allow_invites"] ?? false);
$applied = match ((int) $themes) {
  1 => [
    'bg' => 'bg-[#bfdbfe]',
    'fg' => 'bg-[#3b82f6]',
    'text' => 'text-[#000000]',
    'fg-text' => 'text-[#ffffff]',
  ],
  2 => [
    'bg' => 'bg-[linear-gradient(to_bottom_right,rgba(255,0,0,0.4),rgba(56,50,61,0.507))]',
    'fg' => 'bg-[#e21c5e]',
    'text' => 'text-[#ffffff]',
    'fg-text' => 'text-[#ffffff]',
  ],
  3 => [
    'bg' => 'bg-[linear-gradient(to_bottom_right,rgba(59,112,112,0.51),rgba(32,24,41,0.400))]',
    'fg' => 'bg-[#07a3eb]',
    'text' => 'text-[#ffffff]',
    'fg-text' => 'text-[#ffffff]',
  ],
  4 => [
    'bg' => 'bg-[linear-gradient(to_bottom_left,rgba(255,251,0,0.267),rgba(50,57,61,0.507))]',
    'fg' => 'bg-[#e8d504]',
    'text' => 'text-[#ffffff]',
    'fg-text' => 'text-[#000000]',
  ],
  5 => [
    'bg' => 'bg-[#f5eed2]',
    'fg' => 'bg-[#ece0bd]',
    'text' => 'text-[#000000]',
    'fg-text' => 'text-[#000000]',
  ],
  default => [
    'bg' => 'bg-[linear-gradient(to_bottom,rgba(49,0,128,0.198),rgba(24,36,41,0.266))]',
    'fg' => 'bg-[#6f52b1]',
    'text' => 'text-[#ffffff]',
    'fg-text' => 'text-[#ffffff]',
  ],
};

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
<div class="relative my-3 p-4 w-[92%] min-h-screen flex flex-col items-center gap-4 bg-blur <?= e($applied["text"]) ?> z-[2]">
  <div class="relative md:p-4 w-full md:min-h-[35vh] flex flex-col md:flex-row items-center gap-4 <?= e($applied["bg"]) ?> text-inherit rounded-xl z-[3]">
    <div class="relative mt-6 md:my-auto w-[80%] lg:w-[22%] md:w-[50%] flex items-center justify-center z-[4]">
      <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $opened_id .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="relative m-auto aspect-auto w-full md:w-[50%] bg-[#ffffff80] object-cover rounded-md z-[4]">
    </div>
    <div class="relative my-auto p-4 w-full md:w-[50%] h-[80%] flex flex-col text-inherit z-[4]">
      <h1 class="mt-auto w-full text-3xl font-bold text-inherit"><?= e($profileName) ?></h1>
      <p class="text-sm text-inherit"><?= e($profileJoin) ?></p>
      <p class="relative mt-1 py-2 w-full min-h-[12vh] max-h-[20vh] text-sm text-inherit overflow-y-auto"><?= e($profileDesc) ?></p>
    </div>
    <div class="relative mt-auto w-full flex md:hidden <?= e($applied["fg"]) ?> rounded">
      <h2 class="mr-auto p-2 text-xl font-bold <?= e($applied["fg-text"]) ?>">Is <?= e($isOnline["is_online"] === true ? 'Online' : 'Offline') ?></h2>
    </div>
  </div>
  <div class="relative w-full lg:min-h-[40vh] flex flex-col portrait:flex-col-reverse lg:flex-row gap-3 z-[2]">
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
    <div class="relative mx-auto px-2 py-4 w-full lg:w-[30vw] lg:max-w-[30%] flex flex-col gap-2 <?= e($applied["bg"]) ?> rounded-md z-[3]">
      <?php
      if ($isOwningBadge && $showcased !== ""):
      ?>
      <div class="relative mx-auto w-full py-3 px-4 flex gap-2 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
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
      <div class="relative w-full hidden md:flex <?= e($applied["fg"]) ?> rounded">
        <h2 class="mr-auto p-2 text-xl font-bold <?= e($applied["fg-text"]) ?>">Is <?= e($isOnline["is_online"] === true ? 'Online' : 'Offline') ?></h2>
      </div>
    </div>
  </div>
</div>