<?php
declare(strict_types=1);
if (SessionManager::webSessionVerify() !== null) {
  $profileTag = SessionManager::webSessionVerify();
}
$opened_id = trim((string) ($params["id"] ?? $_GET["id"]));
if ($opened_id === "" || $opened_id === null) {
  msg_set("Empty id");
  redir_loc("/");
}
if (isset($_GET["filter"])) {
  $filter = (string) ($_GET["filter"]);
  if ($filter === "one" && !isset($_GET["target"])) {
    msg_Set("Invalid view request");
    redir_loc("/");
  }
}
$fetchProfile = DB::query(
  "SELECT profile.*, account.approval_state FROM profile INNER JOIN account ON profile.profile_tag = account.profile_tag
   WHERE account.approval_state = 'approved' AND profile.profile_tag = ? LIMIT 1", [$opened_id]
)->fetch_assoc();
if (!$fetchProfile) {
  msg_set("Cannot access profile data");
  redir_loc("/");
}
$profilePic = $fetchProfile["pic"];
$profileName = $fetchProfile["profile_name"];
$profileDesc = $fetchProfile["profile_desc"];
$profileJoin = $fetchProfile["profile_join"];
$profileJoin = reformat_date($profileJoin, "d-m-Y");
$preferences = json_decode((string) $fetchProfile["preferences"], true) ?: [];
$private = (bool) ($preferences["private"] ?? true);
$themes = (string) ($preferences["themes"] ?? "0");
$showcased = (string) ($preferences["showcased"] ?? "");
$isOwningBadge = false;
$ownedBadges = [];
$notOwnedBadges = [];
$ownedBadgesPack = [];
if ($private === true && ($profileTag !== null && $opened_id !== $profileTag)) {
  msg_Set("User profile badge is privated");
  redir_loc("/");
}
if (isset($_GET["filter"])) {
  $filter = (string) ($_GET["filter"]);
  if ($filter === "one" && isset($_GET["target"])) {
    $target = (string) ($_GET["target"]);
    $BadgeFetch = DB::query("SELECT * FROM badge_logs WHERE profile_tag = ? AND badge_id = ? AND ownership_status = 'owned'", [$opened_id, $target])->fetch_assoc();
    if ($BadgeFetch) {
      $badge_id = $BadgeFetch["badge_id"];
      $obtained_date = $BadgeFetch["obtained_date"];
      $fetchedBadgeData = DB::query(
        "SELECT * FROM badge WHERE id = ? AND badge_status = 1", [$badge_id]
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
        $BadgePackFetch = DB::query("SELECT * FROM badge_pack WHERE id = ? AND pack_status = 1", [$fetchedBadgeData["badge_pack_id"]])->fetch_assoc();
        if (!$BadgePackFetch) {
          msg_Set("Badge pack does not exists!");
          redir_loc("/");
        }
        $ownedBadgesPack = [
          "id"  => (string) $fetchedBadgeData["badge_pack_id"],
          "pack_name"  => (string) $BadgePackFetch["pack_name"],
          "pack_desc"  => (string) $BadgePackFetch["pack_desc"],
          "pack_icon"  => (string) $BadgePackFetch["pack_icon"],
          "project_id"  => (string) $BadgePackFetch["project_id"],
        ];
      }
    }
  } else if ($filter === "pack" && isset($_GET["target"])) {
    $target = (string) ($_GET["target"]);
    $BadgePackFetch = DB::query("SELECT * FROM badge_pack WHERE id = ? AND pack_status = 1", [$target])->fetch_assoc();
    if (!$BadgePackFetch) {
      msg_Set("Badge pack does not exists!");
      redir_loc("/");
    }
    $ownedBadgesPack = [
      "pack_name"  => (string) $BadgePackFetch["pack_name"],
      "pack_desc"  => (string) $BadgePackFetch["pack_desc"],
      "pack_icon"  => (string) $BadgePackFetch["pack_icon"],
      "project_id"  => (string) $BadgePackFetch["project_id"],
    ];

    $fetchedPackBadge = DB::query("SELECT * FROM badge WHERE badge_pack_id = ? AND badge_status = 1", [$target])->fetch_all(MYSQLI_ASSOC);
    if (!$fetchedPackBadge) {
      msg_Set("User has no badge owned related to badge pack!");
      redir_loc("/");
    }
    foreach ($fetchedPackBadge as $packBadgeVal) {
      $badge_id = $packBadgeVal["id"];
      $BadgeFetch = DB::query("SELECT * FROM badge_logs WHERE profile_tag = ? AND badge_id = ? AND ownership_status = 'owned'", [$opened_id, $badge_id])->fetch_assoc();
      if ($BadgeFetch) {
        $isOwningBadge = true;
        $ownedBadges[(string) $badge_id] = [
          "id"        => (string) $badge_id,
          "badge_name"  => (string) $packBadgeVal["badge_name"],
          "badge_desc"  => (string) $packBadgeVal["badge_desc"],
          "badge_tier"  => (string) $packBadgeVal["badge_tier"],
          "badge_from"  => (string) $packBadgeVal["badge_from"],
          "badge_icon"  => (string) $packBadgeVal["badge_icon"],
          "badge_pack_id"  => (string) $packBadgeVal["badge_pack_id"],
          "obtained_date"  => (string) $BadgeFetch["obtained_date"],
        ];
      } else {
        $notOwnedBadges[(string) $badge_id] = [
          "id"        => (string) $badge_id,
          "badge_name"  => (string) $packBadgeVal["badge_name"],
          "badge_desc"  => (string) $packBadgeVal["badge_desc"],
          "badge_tier"  => (string) $packBadgeVal["badge_tier"],
          "badge_from"  => (string) $packBadgeVal["badge_from"],
          "badge_icon"  => (string) $packBadgeVal["badge_icon"],
          "badge_pack_id"  => (string) $packBadgeVal["badge_pack_id"],
        ];
      }
    }
  }
} else {
  $BadgeFetch = DB::query("SELECT * FROM badge_logs WHERE profile_tag = ? AND ownership_status = 'owned'", [$opened_id])->fetch_all(MYSQLI_ASSOC);
  if ($BadgeFetch) {
    foreach ($BadgeFetch as $badgeVal) {
      $badge_id = $badgeVal["badge_id"];
      $obtained_date = $badgeVal["obtained_date"];
      $fetchedBadgeData = DB::query(
        "SELECT * FROM badge WHERE id = ? AND badge_status = 1", [$badge_id]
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

$meta["title"] = "Tesserarius / " . $profileName ." badge";
if ($isOwningBadge === true && isset($filter)) {
  if ($filter === "one") {
    $meta["title"] = "Tesserarius / " . $profileName ." badge / ". $fetchedBadgeData["badge_name"];
  } else if ($filter === "pack") {
    $meta["title"] = "Tesserarius / " . $profileName ." badge / " . $BadgePackFetch["pack_name"];
  }
} else {
  $meta["title"] = "Tesserarius / " . $profileName ." badge";
}
?>
<?php components('nav', ['base_path' => $base_path, 'active' => '']); 
if ((isset($_GET["filter"]) && $_GET["filter"] === "one") === true):
  foreach ($ownedBadges as $bId => $bValue):
?>
  <div data-theme="<?= e($themes) ?>" class="relative mx-auto pt-2 w-full h-full flex flex-col gap-2 z-[15]">
    <div class="relative mx-auto p-4 w-full max-w-[100vh] min-h-[15vh] flex flex-col md:flex-row items-center gap-4 bg-[var(--bg-accent)] text-[var(--accent-text)] rounded z-[3]">
      <div class="relative my-auto w-[80%] md:w-[10%] aspect-square flex items-center justify-center z-[4]">
        <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $opened_id .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="relative m-auto aspect-auto h-full object-cover rounded-md z-[4]">
      </div>
      <div class="relative my-auto p-4 w-full h-[80%] flex flex-col text-inherit z-[4]">
        <h1  class="mt-auto w-full text-3xl font-bold text-center md:text-left text-inherit"><?= e($profileName) ?></h1>
      </div>
    </div>
    <div class="relative mx-auto w-full max-w-[100vh] flex flex-col gap-1 overflow-y-auto overflow-x-hidden bg-transparent z-[3]">
      <div class="relative w-full h-min flex items-center bg-[var(--surface)] rounded overflow-hidden z-[5]">
        <h2 class="relative px-4 py-2 text-xl font-bold text-inherit">From <?= e($BadgePackFetch["pack_name"]) ?> badge pack</h2>
        <img src="<?= public_sls('/icon/open-outline.svg') ?>" alt="open-outline" class="relative w-5 aspect-square object-cover">
        <a href="<?= e($base_path) ?>/profile/<?= e($opened_id) ?>/badge?filter=pack&target=<?= e((string) $BadgePackFetch['id']) ?>" class="link-cover hover:bg-white/20 z-[6]">.</a>
      </div>
    </div>
    <div class="relative mx-auto p-4 w-full max-w-[100vh] min-h-[15vh] flex flex-col md:flex-row items-center gap-4 bg-[image:var(--card-bg)] border border-[rgb(65,59,78)] hover:border-white rounded z-[3]">
      <div class="relative my-auto w-[80%] md:w-[15%] aspect-square flex items-center justify-center z-[4]">
          <img src="<?= public_sls('/badge/' . $bValue['badge_pack_id'] . '/' . $bValue['badge_icon']) ?>" alt="<?= e($bValue['badge_name']) ?>" class="relative m-auto aspect-auto h-full object-cover rounded-md z-[4]">
      </div>
      <div class="relative my-auto p-4 w-full h-[80%] flex flex-col text-inherit z-[4]">
        <h1 class="mt-auto w-full text-3xl font-bold text-center md:text-left"><?= e($bValue['badge_name']) ?></h1>
      <p class="relative w-[95%] text-sm text-[var(--muted)] text-nowrap"><?= e($bValue['obtained_date']) ?></p>
        <p class="relative w-[95%] text-sm text-wrap text-[var(--muted)]"><?= e($bValue['badge_desc']) ?></p>
      </div>
    </div>
  </div>
<?php
  endforeach;
endif;
if ((isset($_GET["filter"]) && $_GET["filter"] === "pack") === true):
?>
  <div data-theme="<?= e($themes) ?>" class="relative mx-auto pt-2 w-full h-full flex flex-col gap-2 z-[15]">
    <div class="relative mx-auto p-4 w-full max-w-[100vh] min-h-[15vh] flex flex-col md:flex-row items-center gap-4 bg-[var(--bg-accent)] text-[var(--accent-text)] rounded z-[3]">
      <div class="relative my-auto w-[80%] md:w-[10%] aspect-square flex items-center justify-center z-[4]">
        <img src="<?= ($BadgePackFetch["pack_icon"] !== '' && $BadgePackFetch["pack_icon"] !== 'empty') ? public_sls('/badge/pack/'. $BadgePackFetch["pack_icon"]) : public_sls('/icon/copy.svg') ?>" class="relative m-auto aspect-auto h-full object-cover rounded-md z-[4]">
      </div>
      <div class="relative my-auto p-4 w-full h-[80%] flex flex-col text-inherit z-[4]">
        <h1 class="mt-auto w-full text-3xl font-bold text-center md:text-left text-inherit"><?= e($BadgePackFetch["pack_name"]) ?></h1>
        <p class="mt-auto w-full text-lg text-[var(--muted)] text-center md:text-left"><?= e($BadgePackFetch["pack_desc"]) ?></p>
      </div>
    </div>
    <div class="relative mx-auto w-full max-w-[100vh] min-h-[35vh] max-h-[50vh] flex flex-col gap-2 overflow-y-auto overflow-x-hidden bg-transparent z-[3]">
      <h2 class="px-4 py-2 w-full text-xl bg-[var(--surface)] font-bold rounded"><?= e($BadgePackFetch["pack_name"]) ?> pack badges</h2>
      <?php
      if ($isOwningBadge):
        foreach ($ownedBadges as $bId => $bValue):
      ?>
      <div class="relative mx-auto px-4 py-2 w-full h-min flex items-center gap-3 bg-[image:var(--card-bg)] border border-[rgb(65,59,78)] hover:border-white overflow-hidden z-[5]">
        <div class="relative ml-auto w-[20%] md:w-[12%] aspect-square flex z-[4] rounded-md overflow-hidden">
          <img src="<?= public_sls('/badge/' . $bValue['badge_pack_id'] . '/' . $bValue['badge_icon']) ?>" alt="<?= e($bValue['badge_name']) ?>" class="relative m-auto w-full md:w-[90%] aspect-square object-cover">
        </div>
        <div class="relative max-w-[80%] md:max-w-[86%] flex flex-col items-center">
          <h2 class="relative w-[95%] text-lg font-bold text-nowrap overflow-hidden"><?= e($bValue['badge_name']) ?></h2>
          <p class="relative w-[95%] text-sm text-[var(--muted)] text-nowrap overflow-hidden"><?= e($bValue['badge_desc']) ?></p>
          <p class="relative w-[95%] text-sm text-[var(--muted)] text-nowrap overflow-hidden"><?= e($bValue['obtained_date']) ?></p>
        </div>
        <a href="<?= e($base_path) ?>/profile/<?= e($opened_id) ?>/badge?filter=one&target=<?= e((string) $bValue['id']) ?>" class="link-cover hover:bg-white/20">.</a>
      </div>
      <?php
        endforeach;
      endif;
      ?>
      <?php
      if ($isOwningBadge):
        foreach ($notOwnedBadges as $bId => $bValue):
      ?>
      <div class="relative mx-auto px-4 py-2 w-full h-min flex items-center gap-3 bg-[var(--muted)] border border-[rgb(65,59,78)] hover:border-white overflow-hidden z-[5]">
        <div class="relative ml-auto w-[20%] md:w-[12%] aspect-square flex z-[4] rounded-md overflow-hidden">
          <img src="<?= public_sls('/badge/' . $bValue['badge_pack_id'] . '/' . $bValue['badge_icon']) ?>" alt="<?= e($bValue['badge_name']) ?>" class="relative m-auto w-full md:w-[90%] aspect-square object-cover">
          <a href="<?= e($base_path) ?>/profile/<?= e($opened_id) ?>/badge?filter=one&target=<?= e((string) $bValue['id']) ?>" class="link-cover hover:bg-white/20">.</a>
        </div>
        <div class="relative max-w-[80%] md:max-w-[86%] flex flex-col items-center">
          <h2 class="relative w-[95%] text-lg font-bold text-nowrap overflow-hidden"><?= e($bValue['badge_name']) ?></h2>
          <p class="relative w-[95%] text-sm text-[var(--muted)] text-nowrap overflow-hidden"><?= e($bValue['badge_desc']) ?></p>
          <p class="relative w-[95%] text-sm text-[var(--muted)] text-nowrap overflow-hidden"><?= e($bValue['obtained_date']) ?></p>
        </div>
      </div>
      <?php
        endforeach;
      endif;
      ?>
    </div>
  </div>
<?php
endif;
if ((isset($_GET["filter"]) && $_GET["filter"] === "one") === false && (isset($_GET["filter"]) && $_GET["filter"] === "pack") === false):
?>
  <div data-theme="<?= e($themes) ?>" class="relative mx-auto pt-2 w-full h-full flex flex-col gap-2 z-[15]">
    <div class="relative mx-auto p-4 w-full max-w-[100vh] min-h-[15vh] flex flex-col md:flex-row items-center gap-4 bg-[var(--bg-accent)] text-[var(--accent-text)] rounded z-[3]">
      <div class="relative my-auto w-[80%] md:w-[10%] aspect-square flex items-center justify-center z-[4]">
        <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $opened_id .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="relative m-auto aspect-auto h-full object-cover rounded-md z-[4]">
      </div>
      <div class="relative my-auto p-4 w-full h-[80%] flex flex-col text-inherit z-[4]">
        <h1  class="mt-auto w-full text-3xl font-bold text-center md:text-left text-inherit"><?= e($profileName) ?></h1>
      </div>
    </div>
    <div class="relative mx-auto w-full max-w-[100vh] flex flex-col gap-1 overflow-y-auto overflow-x-hidden bg-transparent z-[3]">
      <div class="relative w-full h-min flex items-center justify-between bg-[var(--surface)] rounded overflow-hidden z-[5]">
        <h2 class="px-4 py-2 w-full text-xl bg-[var(--surface)] font-bold rounded">Badges</h2>
      </div>
    </div>
    <div class="relative mx-auto w-full max-w-[100vh] min-h-[35vh] max-h-[50vh] flex flex-col gap-1 overflow-y-auto overflow-x-hidden bg-transparent z-[3]">
      <?php
      if ($isOwningBadge):
        foreach ($ownedBadges as $bId => $bValue):
      ?>
      <div class="relative mx-auto px-4 py-2 w-full h-min flex items-center gap-3 bg-[image:var(--card-bg)] border border-[rgb(65,59,78)] hover:border-white overflow-hidden z-[5]">
        <div class="relative ml-auto w-[20%] md:w-[12%] aspect-square flex z-[8] rounded-md overflow-hidden">
          <img src="<?= public_sls('/badge/' . $bValue['badge_pack_id'] . '/' . $bValue['badge_icon']) ?>" alt="<?= e($bValue['badge_name']) ?>" class="relative m-auto w-full md:w-[90%] aspect-square object-cover">
        </div>
        <div class="relative max-w-[80%] md:max-w-[86%] flex flex-col items-center">
          <h2 class="relative w-[95%] text-lg font-bold text-inherit text-nowrap overflow-hidden"><?= e($bValue['badge_name']) ?></h2>
          <p class="relative w-[95%] text-sm text-[var(--muted)] text-nowrap overflow-hidden"><?= e($bValue['badge_desc']) ?></p>
          <p class="relative w-[95%] text-sm text-[var(--muted)] text-nowrap overflow-hidden"><?= e($bValue['obtained_date']) ?></p>
        </div>
        <a href="<?= e($base_path) ?>/profile/<?= e($opened_id) ?>/badge?filter=one&target=<?= e((string) $bValue['id']) ?>" class="link-cover hover:bg-white/20">.</a>
      </div>
      <?php
        endforeach;
      else:  
        ?>
      <div class="relative mx-auto py-3 px-4 w-full h-min flex items-center gap-3 bg-[image:var(--card-bg)] border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="relative w-full flex flex-col">
          <h2 class="text-sm">No badge earned yet.</h2>
        </div>
      </div>
      <?php
      endif;
      ?>
    </div>
  </div>
<?php
endif;
?>