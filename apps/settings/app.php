<?php
declare(strict_types=1);
$profileTag = SessionManager::webSessionVerify();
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
    $changedprefs = trim((string) ($_POST["changedprefs"] ?? ""));
    $preferences = json_decode((string) $fetchProfile["preferences"], true) ?: [];
    $private = (bool) ($preferences["private"] ?? false);
    $themes = (string) ($preferences["themes"] ?? "0");
    $showcased = (string) ($preferences["showcased"] ?? "");
    $allowInvites = (bool) ($preferences["allow_invites"] ?? false);
    $newState = isset($_POST["private"]);
    $newThemes = (string) ($_POST["selectedThemes"] ?? $themes);
    $newShowcased = (string) ($_POST["selectedShowcased"] ?? $showcased);
    $newInvitePref = isset($_POST["allowinvites"]);
    $changes = 0;
    $changed = array();
    if ($newState !== $private) {
      $private = $newState;
      $changed[] = "private";
      $changes++;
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
    if ($newInvitePref !== $allowInvites) {
      $allowInvites = $newInvitePref;
      $changed[] = "invites";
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
$applied = match ($themes) {
  1 => ['bg' => 'bg-zinc-800', 'fg' => 'bg-amber-500', 'text' => 'text-zinc-200', 'fg-text' => 'text-zinc-900'],
  2 => ['bg' => 'bg-emerald-400', 'fg' => 'bg-blue-500', 'text' => 'text-zinc-900', 'fg-text' => 'text-emerald-900'],
  3 => ['bg' => 'bg-cyan-500', 'fg' => 'bg-emerald-700', 'text' => 'text-emerald-900', 'fg-text' => 'text-cyan-200'],
  default => ['bg' => 'bg-zinc-500', 'fg' => 'bg-blue-500', 'text' => 'text-zinc-100', 'fg-text' => 'text-zinc-900'],
};

$meta['title'] = 'Settings | Tesserarius';
?>

<?php components('nav', ['base_path' => $base_path, 'active' => 'settings']); ?>
<img src="<?= public_sls('/img/contoour5.png') ?>" alt="" class="fixed inset-0 w-[100vw] h-[100vh] object-cover invert opacity-[0.06] pointer-events-none z-[-1]">
<dialog id="pfpDialog" class="absolute w-full min-h-screen hidden flex-col bg-transparent bg-blur z-50">
  <div class="relative mx-auto w-full max-w-[100vh] flex items-center bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7] overflow-hidden" onclick="showElem('pfpDialog');">
    <h2 class="mr-auto p-3 text-xl font-bold">Change Profile Picture</h2>
    <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black">X</p>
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
  <div class="relative mx-auto w-full max-w-[100vh] flex items-center bg-default border-x border-[rgb(65,59,78)] shadow-md shadow-[#3d3d3db7] overflow-hidden" onclick="showElem('editDetail');">
    <h2 class="mr-auto p-3 text-xl font-bold">Edit Profile Detail</h2>
    <p class="p-3 text-xl font-bold cursor-pointer hover:bg-red-500 hover:text-black">X</p>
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
<div class="relative mx-auto w-full min-h-screen flex flex-col z-[15]">
  <div id="settings" class="relative mx-auto my-3 p-4 w-full frame max-w-[100vh] min-h-screen md:max-w-[60vw] portrait:max-w-[100vh] flex flex-col items-center gap-4 bg-default bg-blur border-x border-[rgb(65,59,78)] rounded-xl shadow-md shadow-[#3d3d3db7]">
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
        <label>Themes</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('theme');">Change</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Preferences</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('preference');">Open</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Invites</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" onclick="showElem('invites');">Open</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <label>Reset Password</label>
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:text-[rgb(71,145,255)] hover:border-white border border-[#818181] rounded-md cursor-pointer" href="<?= e($base_path) ?>/auth/reset">Reset</a>
      </div>
      <div class="relative mx-auto w-[95%] px-4 py-1 flex items-center justify-between">
        <a class="relative ml-auto px-4 py-1 min-w-[10vw] text-center bg-default hover:border-white border border-[#818181] rounded-md hover:text-red-500 cursor-pointer" href="<?= e($base_path) ?>/auth/logout">Log-Out</a>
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