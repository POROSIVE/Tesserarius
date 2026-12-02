<?php
declare(strict_types=1);
$profileTag = SessionManager::auth_required();
$fetchProfile = DB::query(
  "SELECT profile.*, account.approval_state FROM profile INNER JOIN account ON profile.profile_tag = account.profile_tag
   WHERE account.approval_state = 'approved' AND profile.profile_tag = ? LIMIT 1", [$profileTag]
)->fetch_assoc();
if (!$fetchProfile) {
  msg_set("Cannot access logged account profile");
  redir_loc("/");
}
save_prev_loc('/settings');
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["request"] ?? "") !== "") {
  $requests = trim((string) ($_POST["request"] ?? ""));
  $clicked = trim((string) ($_POST["submit"] ?? ""));
  if ($requests === "profilepic") {
    $upload = upload_image($_FILES["newprofilepic"] ?? [], "pfp/" . $profileTag);
    if (!$upload["ok"]) {
      msg_set($upload["error"] ?? "Invalid image uploaded");
      redir_loc("/settings");
    }
    DB::query("UPDATE profile SET pic = ? WHERE profile_tag = ?", [$upload["filename"], $profileTag]);
    msg_set("Profile picture changed!");
    redir_loc("/settings");
  }
  if ($requests === "desc" && $clicked === "Save") {
    $newProfileDesc = trim((string) ($_POST["desc"] ?? ""));
    if ($newProfileDesc === (string) $fetchProfile["profile_desc"]) {
      msg_set("No change detected");
      redir_loc("/settings");
    }
    DB::query("UPDATE profile SET profile_desc = ? WHERE profile_tag = ?", [$newProfileDesc, $profileTag]);
    msg_set("Profile description saved!");
    redir_loc("/settings");
  }
  if ($requests === "preferences") {
    $changes = 0;
    $changed = array();
    $changedprefs = trim((string) ($_POST["changedprefs"] ?? ""));
    $preferences = json_decode((string) $fetchProfile["preferences"], true) ?: [];
    $private = (bool) ($preferences["private"] ?? false);
    $themes = (string) ($preferences["themes"] ?? "0");
    $showcased = (string) ($preferences["showcased"] ?? "");
    $allowInvites = (bool) ($preferences["allow_invites"] ?? false);
    $newThemes = (string) ($_POST["selectedThemes"] ?? $themes);
    $newShowcased = (string) ($_POST["selectedShowcased"] ?? $showcased);
    if (!isset($_POST["selectedThemes"]) && !isset($_POST["selectedShowcased"])) {
      $newState = isset($_POST["private"]);
      $newInvitePref = isset($_POST["allowinvites"]);
      if ($newState !== $private) {
        $private = $newState;
        $changed[] = "private";
        $changes++;
      }
      if ($newInvitePref !== $allowInvites) {
        $allowInvites = $newInvitePref;
        $changed[] = "invites";
        $changes++;
      }
    }
    if ($newThemes !== '' && $newThemes !== $themes) {
      $themes = $newThemes;
      $changed[] = "themes";
      $changes++;
    }
    if ($newShowcased !== '' && $newShowcased !== $showcased) {
      $showcased = $newShowcased;
      $changed[] = "showcased";
      $changes++;
    }
    if ($changes === 0) {
      msg_set("No changes detected");
      redir_loc("/settings");
    }
    $updatedPreferences = json_encode([
      "private"       => $private,
      "themes"        => $themes,
      "showcased"     => $showcased,
      "allow_invites" => $allowInvites,
    ], JSON_UNESCAPED_SLASHES);
    DB::query("UPDATE profile SET preferences = ? WHERE profile_tag = ?", [$updatedPreferences, $profileTag]);
    msg_set("Preferences saved: " . implode(', ', $changed) . ".");
    redir_loc("/settings");
  }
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
$themesOption = [
  0 => [
    'bg' => 'bg-[linear-gradient(to_bottom,rgba(49,0,128,0.198),rgba(24,36,41,0.266))]',
    'fg' => 'bg-[#6f52b1]',
    'text' => 'text-[#ffffff]',
    'fg-text' => 'text-[#ffffff]',
  ],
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
];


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

$meta['title'] = 'Settings | Tesserarius';
?>

<?php components('nav', ['base_path' => $base_path, 'active' => 'settings']); ?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<dialog id="pfpDialog" class="absolute w-full min-h-screen hidden flex-col bg-transparent bg-blur z-50">
  <div class="relative mx-auto w-full max-w-[100vh] flex items-center bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7] overflow-hidden">
    <h2 class="mr-auto p-3 text-xl font-bold">Change Profile Picture</h2>
    <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black" onclick="showElem('pfpDialog');">X</p>
  </div>
  <form id="profilepic" class="relative mx-auto mb-3 p-4 w-full max-w-[100vh] min-h-screen portrait:max-w-[100vh] flex flex-col items-center gap-4 bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7]" action="<?= e($base_path) ?>/settings" method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input class="hiddeninp" type="text" name="request" value="profilepic" hidden readonly>
    <div class="relative mx-auto mt-2 p-2 w-[95%] flex items-center justify-center bg-gray-500 rounded-md">
      <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $profileTag .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" id="preview" class="relative w-[75%] aspect-square bg-[#ffffff80] object-cover rounded-md">    
      <div class="absolute w-[calc(75%-8px)] aspect-square flex rounded-md overflow-hidden">
        <input type="file" class="mt-auto p-2 w-full text-xs text-center text-black bg-[#ffffff80]" name="newprofilepic" accept="image/*" autocomplete="off" onchange="formLoadFile(event, 'preview')" required>
      </div>
    </div>
    <div class="relative mx-auto pt-2 px-4 w-full flex">
      <input class="relative ml-auto py-[5px] px-4 min-w-[10vw] text-4 font-bold text-black bg-[rgb(232,213,4)] rounded-[5px] cursor-pointer" type="submit" name="submit" value="Save Changes">
    </div>
  </form>
</dialog>
<dialog id="editDetail" class="absolute w-full min-h-screen hidden flex-col bg-transparent bg-blur z-50">
  <div class="relative mx-auto w-full max-w-[100vh] flex items-center bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7] overflow-hidden">
    <h2 class="mr-auto p-3 text-xl font-bold">Edit Profile Detail</h2>
    <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black" onclick="showElem('editDetail');">X</p>
  </div>
  <form id="desc" class="relative mx-auto mb-3 p-4 w-full max-w-[100vh] min-h-screen portrait:max-w-[100vh] flex flex-col items-center gap-4 bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7]" action="<?= e($base_path) ?>/settings" method="post">
    <?= csrf_field() ?>
    <input class="hiddeninp" type="text" name="request" value="desc" hidden readonly>
    <div class="relative mx-auto p-4 w-full max-w-[100vh] min-h-[35vh] flex flex-col md:flex-row items-center gap-4 bg-[var(--surface)] rounded-xl z-[3]">
      <div class="relative my-auto w-[140px] md:w-[20%] aspect-square flex items-center justify-center z-[4]">
        <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $profileTag .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="relative m-auto aspect-auto h-[80%] bg-[#ffffff80] object-cover rounded-md z-[4]">
      </div>
      <div class="relative my-auto p-4 w-full md:w-[50%] h-[80%] flex flex-col z-[4]">
        <h1 class="mt-auto w-full text-3xl font-bold"><?= e($profileName) ?></h1>
        <p class="text-sm"><?= e($profileJoin) ?></p>
        <textarea type="text" class="inptxt mt-1 w-full min-h-[12vh] max-h-[20vh] text-sm border border-gray-400 rounded-0 overflow-y-auto resize-none" id="desc" name="desc" autocomplete="off" placeholder="Input new desc here or leave empty" maxlength="500" required><?= e($profileDesc) ?></textarea>
      </div>
    </div>
    <div class="relative mx-auto pt-2 px-4 w-full flex">
      <input class="relative ml-auto py-[5px] px-4 min-w-[10vw] text-4 font-bold text-black bg-[rgb(232,213,4)] rounded-[5px] cursor-pointer" type="submit" name="submit" value="Save">
    </div>
  </form>
</dialog>
<dialog id="badge" class="absolute w-full h-full hidden flex-col bg-transparent bg-blur z-50">
  <div class="relative mx-auto w-full max-w-[100vh] h-min flex items-center bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7] overflow-hidden">
    <h2 class="mr-auto p-3 text-xl font-bold">Change Showcased Badge</h2>
    <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black" onclick="showElem('badge');">X</p>
  </div>
  <form class="relative mx-auto mb-3 p-4 w-full max-w-[100vh] h-full portrait:max-w-[100vh] flex flex-col items-center gap-4 bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7]" action="<?= e($base_path) ?>/settings" method="post">
    <?= csrf_field() ?>
    <input class="hiddeninp" type="text" name="request" value="preferences" hidden readonly>
    <div class="relative mx-auto p-4 w-full max-w-[100vh] flex flex-col items-center gap-4 bg-[var(--surface)] rounded-xl z-[3]">
      <?php
      if ($isOwningBadge && $showcased !== ""):
      ?>
      <div class="relative mx-auto py-3 px-4 w-full h-min flex items-center gap-3 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="relative w-[10vh] h-[10vh] aspect-square z-[4] rounded-md overflow-hidden">
          <img src="<?= public_sls('/badge/' . $ownedBadges[$showcased]['badge_from'] . '/' . $ownedBadges[$showcased]['badge_icon']) ?>" alt="<?= e($ownedBadges[$showcased]['badge_name']) ?>" class="w-full h-full object-cover">
        </div>
        <div class="relative max-w-[60%] flex flex-col">
          <h2 class="relative max-w-[100%] text-lg font-bold text-nowrap overflow-hidden"><?= e($ownedBadges[$showcased]['badge_name']) ?></h2>
          <h2 class="relative max-w-[100%] text-sm text-gray-500 text-nowrap overflow-hidden"><?= e($ownedBadges[$showcased]['badge_desc']) ?></h2>
          <h2 class="relative max-w-[100%] text-sm text-gray-500 text-nowrap overflow-hidden"><?= e($ownedBadges[$showcased]['obtained_date']) ?></h2>
        </div>
      </div>
      <?php
      else:
      ?>
      <div class="relative mx-auto py-3 px-4 w-full h-min flex items-center gap-3 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="relative w-[10vh] h-[10vh] aspect-square z-[4] rounded-md overflow-hidden">
          <img src="#" alt="" class="w-full h-full object-cover">
        </div>
        <div class="relative max-w-[60%] flex flex-col">
          <h2 class="relative max-w-[100%] text-md font-bold text-nowrap overflow-hidden">Showcase one of your Badges here.</h2>
        </div>
      </div>
      <?php endif;?>
    </div>
    <div class="relative mx-auto pt-2 px-4 w-full flex">
      <input class="relative ml-auto py-[5px] px-4 min-w-[10vw] text-4 font-bold text-black bg-[rgb(232,213,4)] rounded-[5px] cursor-pointer" type="submit" name="submit" value="Save">
    </div>
    <div class="relative mx-auto p-4 w-full max-w-[100vh] min-h-[35vh] max-h-[50vh] flex flex-col gap-1 overflow-y-auto overflow-x-hidden bg-[var(--surface)] rounded-xl z-[3]">
      <?php
      if ($isOwningBadge):
        foreach ($ownedBadges as $bId => $bValue):
      ?>
      <div class="relative mx-auto py-3 px-4 w-full h-min flex items-center gap-3 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <input type="checkbox" name="showcasedCheckbox" id="showcasedCheckbox" value="<?= e((string) $bId) ?>" <?= (string) $showcased === (string) $bId ? 'checked' : '' ?>>
        <div class="relative w-[10vh] h-[10vh] aspect-square z-[4] rounded-md overflow-hidden">
          <img src="<?= public_sls('/badge/' . $bValue['badge_pack_id'] . '/' . $bValue['badge_icon']) ?>" alt="<?= e($bValue['badge_name']) ?>" class="w-full h-full object-cover">
          <a href="<?= e($base_path) ?>/profile/<?= e($profileTag) ?>/badge?filter=one&target=<?= e((string) $bValue['id']) ?>" class="link-cover hover:bg-white/20">.</a>
        </div>
        <div class="relative max-w-[60%] flex flex-col">
          <h2 class="relative max-w-[100%] text-lg font-bold text-nowrap overflow-hidden"><?= e($bValue['badge_name']) ?></h2>
          <p class="relative max-w-[100%] text-sm text-gray-500 text-nowrap overflow-hidden"><?= e($bValue['badge_desc']) ?></p>
          <p class="relative max-w-[100%] text-sm text-gray-500 text-nowrap overflow-hidden"><?= e($bValue['obtained_date']) ?></p>
        </div>
      </div>
      <?php
        endforeach;
      else:  
        ?>
      <div class="relative mx-auto py-3 px-4 w-full h-min flex items-center gap-3 bg-default shadow-black border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <div class="relative w-full flex flex-col">
          <h2 class="text-sm">Earn a badge and it will showup here.</h2>
        </div>
      </div>
      <?php
      endif;
      ?>
      <input class="hiddeninp" type="text" name="selectedShowcased" id="selectedShowcased" value="" hidden readonly>
    </div>
  </form>
</dialog>
<dialog id="theme" class="absolute w-full h-full hidden flex-col bg-transparent bg-blur z-50">
  <div class="relative mx-auto w-full max-w-[100vh] h-min flex items-center bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7] overflow-hidden">
    <h2 class="mr-auto p-3 text-xl font-bold">Change Profile Theme</h2>
    <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black" onclick="showElem('theme');">X</p>
  </div>
  <form class="relative mx-auto mb-3 p-4 w-full max-w-[100vh] h-full portrait:max-w-[100vh] flex flex-col items-center gap-4 bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7] overflow-y-auto" action="<?= e($base_path) ?>/settings" method="post">
    <?= csrf_field() ?>
    <input class="hiddeninp" type="text" name="request" value="preferences" hidden readonly>
    <div id="bgDisplay" class="relative mx-auto p-4 w-full max-w-[100vh] md:min-h-[35vh] flex flex-col md:flex-row items-center gap-4 <?= e($applied["bg"]) ?> <?= e($applied["text"]) ?> rounded-xl z-[3]">
      <div class="relative my-auto w-[80%] md:w-[30%] aspect-square flex items-center justify-center z-[4]">
        <img src="<?= ($profilePic !== '' && $profilePic !== 'empty') ? public_sls('/pfp/'. $profileTag .'/'. $profilePic) : public_sls('/icon/person.svg') ?>" class="relative m-auto aspect-auto h-[80%] bg-[#ffffff80] object-cover rounded-md z-[4]">
      </div>
      <div class="relative my-auto p-4 w-full h-min md:h-[80%] flex flex-col text-inherit z-[4]">
        <h1  class="mt-auto w-full text-3xl font-bold text-inherit"><?= e($profileName) ?></h1>
        <p class="text-sm text-inherit"><?= e($profileJoin) ?></p>
        <div type="text" class="inptxt mt-1 w-full min-h-[12vh] max-h-[20vh] text-sm text-inherit overflow-y-auto resize-none" id="desc" name="desc" autocomplete="off" placeholder="Input new desc here or leave empty" maxlength="500" required><?= e($profileDesc) ?></div>
        <h2 id="accentDisplay" class="mt-auto p-1 w-full text-3xl <?= e($applied["fg"]) ?> <?= e($applied["fg-text"]) ?> font-bold">Preview</h2>
      </div>
    </div>
    <div class="relative mx-auto pt-2 px-4 w-full flex">
      <input class="relative ml-auto py-[5px] px-4 min-w-[10vw] text-4 font-bold text-black bg-[rgb(232,213,4)] rounded-[5px] cursor-pointer" type="submit" name="submit" value="Save">
    </div>
    <div class="relative mx-auto p-4 w-full h-[50vh] flex flex-col gap-2 overflow-y-auto overflow-x-hidden bg-[var(--surface)] rounded-xl z-[3]">
      <?php
        foreach ($themesOption as $tid => $tValue):
      ?>
      <div class="relative mx-auto pl-4 w-full min-h-[10vh] flex items-center gap-3 <?= e($tValue["bg"]) ?> <?= e($tValue["text"]) ?> border border-[rgb(65,59,78)] rounded-md hover:border-white overflow-hidden z-[5]">
        <input type="checkbox" name="themesCheckbox" id="themesCheckbox" value="<?= $tid ?>">
        <div class="relative w-full h-full flex flex-col text-inherit">
          <h2 class="relative px-3 w-full h-full text-xl font-bold flex items-center text-inherit">Theme <?= $tid ?> Preview</h2>
          <h2 id="accentDisplay" class="relative mt-auto px-3 w-full h-full text-xl <?= e($tValue["fg"]) ?> <?= e($tValue["fg-text"]) ?> font-bold flex items-center">Accent Preview</h2>
        </div>
      </div>
      <?php
        endforeach;
      ?>
    </div>
    <input class="hiddeninp" type="text" name="selectedThemes" id="selectedThemes" value="" hidden readonly>
  </form>
</dialog>
<dialog id="logout" class="fixed top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 p-4 hidden flex-col gap-2 bg-default rounded-lg z-50">
  <h2 class="w-full text-xl text-center font-bold">Confirm to Log-Out?</h2>
  <div class="relative mx-auto mb-3 p-4 w-full flex items-center gap-4">
    <a class="relative px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(127,178,255)] hover:border-[rgb(127,178,255)] border border-[#818181] rounded-md cursor-pointer" onclick="showElem('logout');">Cancel</a>
    <a class="relative px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(255,71,71)] hover:border-[rgb(255,71,71)] border border-[#818181] rounded-md cursor-pointer" href="<?= e($base_path) ?>/auth/logout">Confirm</a>
  </div>
</dialog>
<div class="relative mx-auto w-full h-full flex flex-col z-[15]">
  <div id="settings" class="relative mx-auto my-3 p-4 w-full frame max-w-[100vh] h-[90vh] md:max-w-[60vw] portrait:max-w-[100vh] flex flex-col items-center gap-4 bg-default bg-blur border-x border-[rgb(65,59,78)] rounded-xl shadow-md shadow-[#3d3d3db7]">
    <div class="relative mt-2 w-full flex flex-col gap-3">
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Profile Picture</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('pfpDialog');">Change</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Profile Details</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('editDetail'); formLoad(this, 'descForm');" data-profiledesc="<?= e($profileDesc) ?>">Edit</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Showcased Badge</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('badge');">Change</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Themes</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('theme');">Change</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Preferences</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('preference');">Open</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Reset Password</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" href="<?= e($base_path) ?>/auth/reset">Reset</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:border-white border border-[#818181] rounded-md hover:text-red-500 cursor-pointer" onclick="showElem('logout');">Log-Out</a>
      </div>
    </div>
    <form id="preference" class="relative mt-3 mx-auto py-3 w-[95%] hidden flex-col gap-3 bg-default rounded-md" action="<?= e($base_path) ?>/settings" method="post">
      <?= csrf_field() ?>
      <input class="hiddeninp" type="text" name="request" value="preferences" hidden readonly>
      <div class="relative mx-auto pt-2 px-4 w-full flex justify-between gap-2">
        <label for="private">Private profile data</label>
        <input type="checkbox" name="private" id="private" <?= $private === true ? 'checked' : '' ?>>
      </div>
      <div class="relative mx-auto pt-2 px-4 w-full flex justify-between gap-2">
        <label for="allowinvites">Allow invites?</label>
        <input type="checkbox" name="allowinvites" id="allowinvites" <?= $allowInvites === true ? 'checked' : '' ?>>
      </div>
      <div class="relative mx-auto pt-2 px-4 w-full flex">
        <input class="relative ml-auto py-[5px] px-4 min-w-[10vw] text-4 font-bold text-black bg-[rgb(232,213,4)] rounded-[5px] cursor-pointer" type="submit" name="submit" value="Update Settings">
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('#showcasedCheckbox').forEach(cb => {
        cb.addEventListener('click', function() {
            document.querySelectorAll('#showcasedCheckbox').forEach(el => el.checked = false);
            this.checked = true;
            document.getElementById('selectedShowcased').value = this.value;
        });
    });
    document.querySelectorAll('#themesCheckbox').forEach(cb => {
        cb.addEventListener('click', function() {
            document.querySelectorAll('#themesCheckbox').forEach(el => el.checked = false);
            this.checked = true;
            const themes = this.value;
            document.getElementById('selectedThemes').value = themes;
            const bgDisplay = document.getElementById('bgDisplay');
            const accentDisplay = document.getElementById('accentDisplay');
            if (!bgDisplay || !accentDisplay) return;
            if (themes === "1") {
                bgDisplay.style.background = "#bfdbfe";
                accentDisplay.style.background = "#3b82f6";
                bgDisplay.style.color = "#000000";
                accentDisplay.style.color = "#ffffff";
            } else if (themes === "2") {
                bgDisplay.style.background = "linear-gradient(to bottom right, rgba(255, 0, 0, 0.4), rgba(56, 50, 61, 0.507))";
                accentDisplay.style.background = "rgb(226, 28, 94)";
                bgDisplay.style.color = "#ffffff";
                accentDisplay.style.color = "#ffffff";
            } else if (themes === "3") {
                bgDisplay.style.background = "linear-gradient(to bottom right, rgba(59, 112, 112, 0.51), rgba(32, 24, 41, 0.400))";
                accentDisplay.style.background = "rgb(7, 163, 235)";
                bgDisplay.style.color = "#ffffff";
                accentDisplay.style.color = "#ffffff";
            } else if (themes === "4") {
                bgDisplay.style.background = "linear-gradient(to bottom left, rgba(255, 251, 0, 0.267), rgba(50, 57, 61, 0.507))";
                accentDisplay.style.background = "rgb(232, 213, 4)";
                bgDisplay.style.color = "#ffffff";
                accentDisplay.style.color = "#000000";
            } else if (themes === "5") {
                bgDisplay.style.background = "#f5eed2";
                accentDisplay.style.background = "#ece0bd";
                bgDisplay.style.color = "#000000";
                accentDisplay.style.color = "#000000";
            } else {
                bgDisplay.style.background = "linear-gradient(to bottom, rgba(49, 0, 128, 0.198), rgba(24, 36, 41, 0.266))";
                accentDisplay.style.background = "rgb(111, 82, 177)";
                bgDisplay.style.color = "#000000";
                accentDisplay.style.color = "#ffffff";
            }
        });
    });
});
</script>