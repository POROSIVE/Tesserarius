<?php
declare(strict_types=1);
$view_id = trim((string) ($params["id"] ?? $_GET["id"]));
if ($view_id === "" || $view_id === null) {
  msg_set("Empty id");
  redir_loc("/");
}
$profileTag = SessionManager::webSessionVerify();
$fetchProject = DB::query("SELECT * FROM projects WHERE id = ? AND public = 1", [$view_id])->fetch_assoc();
if (!$fetchProject) {
  msg_set("Invalid project id");
  redir_loc("/");
}
$orgs_id    = (string) $fetchProject["owner"];
$fetchOrgs = DB::query("SELECT orgs_name FROM orgs WHERE id = ? AND orgs_status > 0", [$orgs_id])->fetch_assoc();
if (!$fetchOrgs) {
  msg_set("Cannot find project owner");
  redir_loc("/");
}
$badgePack = [];
$badgePackFetch = DB::query("SELECT id, pack_icon FROM badge_pack WHERE project_id = ? AND pack_status = 1", [$view_id]);
while ($pack = $badgePackFetch->fetch_assoc()) {
  $packId = (string) $pack["id"];
  $badgePack[$packId] = [
    "id"         => $packId,
    "pack_icon"  => (string) $pack["pack_icon"],
    "badges"     => [],
  ];
  $badgeFetch = DB::query("SELECT id, badge_name, badge_icon FROM badge WHERE badge_pack_id = ? AND badge_status = 1", [$packId]);
  while ($badge = $badgeFetch->fetch_assoc()) {
    $badgeId = (string) $badge["id"];
    $badgePack[$packId]['badges'][$badgeId]  = [
      "id"        => $badgeId,
      "badge_name"  => (string) $badge["badge_name"],
      "badge_icon"  => (string) $badge["badge_icon"],
    ];
  }
}
$collection = [];
$project_name   = (string) $fetchProject["project_name"];
$project_desc   = (string) $fetchProject["project_desc"];
$project_detail = (string) $fetchProject["project_detail"];
$project_genre  = json_decode((string) $fetchProject["project_genre"], true) ?? [];
$image_id       = (string) $fetchProject["image_id"];
$series_id      = (string) $fetchProject["series_id"];
$repo_url       = trim((string) $fetchProject["repo_url"]);
$release_status = (string) $fetchProject["release_status"];
$create_at    = (string) $fetchProject["create_at"];
$create_at    = (string) $fetchProject["create_at"];
$release_date = (string) $fetchProject["release_date"];
$orgs_name  = (string) $fetchOrgs["orgs_name"];

save_prev_loc('/projects/' . urlencode($view_id));
$meta['title'] = 'Tesserarius /' . $project_name;
$meta['body_class'] = "relative w-full min-h-screen flex flex-col items-center text-[var(--text)] z-[2]";
?>
<?php components('nav', ['base_path' => $base_path, 'active' => 'projects']); ?>
<section class="mt-2 w-full flex flex-col gap-3 z-[2]">
  <div class="mx-auto w-full lg:w-[75%] flex flex-col-reverse lg:flex-row gap-2 z-[4]">
    <div class="w-auto lg:w-[70%] h-[30vh] lg:h-[60vh] aspect-video flex bg-[var(--surface)] overflow-x-auto gap-2 rounded">
      <img src="#" class="relative h-full aspect-video object-cover shrink-0" alt="">
    </div>
    <div class="p-2 w-full lg:w-[30%] min-h-[45vh] lg:h-[60vh] bg-[var(--surface)] flex flex-col gap-[8px] rounded">
      <img src="#" class="relative w-full aspect-video object-cover rounded" alt="">
      <h2 class="pr-4 w-full text-xl font-bold"><?= e($project_name) ?></h2>
      <p class="pr-4 w-full max-h-[30%] text-sm overflow-y-auto"><?= e($project_desc) ?></p>
      <a href="<?= e($base_path) ?>/orgs/<?= e($orgs_name) ?>" class="pt-1 pr-4 w-full">
          By: <span class="text-[var(--accent)]"><?= e($orgs_name) ?></span>
      </a>
      <div class="mt-auto pr-4 w-full flex flex-wrap items-center gap-[1px]">
        <?php foreach ($project_genre as $genre): ?>
          <a href="<?= e($base_path) ?>/genre/<?= e($genre) ?>" class="px-2 bg-[var(--bg-accent)] text-[var(--accent-text)] border border-[var(--borders)] brightness-75 hover:brightness-90">
              <?= e($genre) ?>
          </a>
        <?php endforeach; ?>
      </div>
      <?php if ($profileTag !== null): ?>
        <?php if (!in_array($view_id, $collection, true)): ?>
          <form class="relative mx-auto mb-2 w-full flex" name="markingout" action="<?= e($base_path) ?>/collect" method="post">
            <?= csrf_field() ?>
            <input class="hiddeninp" type="text" name="id" value="<?= e($view_id) ?>" hidden>
            <button class="relative py-2 w-full text-4 text-center font-extrabold bg-[var(--bg-accent)] text-[var(--accent-text)] border border-[var(--borders)] rounded brightness-90 hover:brightness-100" type="submit" name="MarkOut" value="MarkOut">
              Collect
            </button>
          </form>
        <?php endif; ?>
      <?php else: ?>
        <a href="<?= e($base_path) ?>/auth/login" class="relative py-2 w-full text-4 text-center font-extrabold bg-[var(--bg-accent)] text-[var(--accent-text)] border border-[var(--borders)] rounded brightness-90 hover:brightness-100">
          SignIn to Collect
        </a>
      <?php endif; ?>
    </div>
  </div>
  <div class="mx-auto w-full lg:w-[75%] flex flex-col lg:flex-row gap-4">
    <div class="w-full lg:w-[70%] flex flex-col gap-3">
        <?php if ($release_status !== ""): ?>
          <div class="p-3 flex flex-col gap-[6px] bg-[image:var(--card-bg)] border border-[var(--borders)] rounded shadow-cgcc-white">
            <h2 class="text-xl font-bold">
              Release Status:
              <a href="<?= e($base_path) ?>/docs#cltsDetail" class="text-xl text-[var(--accent)] underline hover:text-white">
                <?= e($release_status ?? "unknown") ?>
              </a>
            </h2>
            <p class="text-sm">
              <?= e(($release_status !== "") ? $release_status : "No information about the development") ?>
            </p>
          </div>
        <?php endif; ?>
        <div class="relative p-4 w-full bg-[image:var(--card-bg)] rounded overflow-x-auto leading-relaxed" id="markdown-content">
            <?= e(($project_detail !== "") ? $project_detail : "No information about the project") ?>
        </div>
    </div>
    <div class="mb-auto py-[15px] px-2 w-full lg:w-[30%] bg-[image:var(--card-bg)] flex flex-col rounded gap-2">
      <?php if ($profileTag !== null && isset($collection[$view_id])): ?>
          <div class="relative p-2 w-full flex flex-col bg-[rgb(111,82,177)] shadow-cgcc-black border border-[#818181] rounded">
              <h2 class="w-full text-[15px] font-extrabold">logged stats</h2>
              <p class="text-sm">Total Time: <?= e((string) $collection[$view_id]['Hours']) ?> Hours</p>
              <p class="text-sm">Last Login: <?= e($collection[$view_id]['lastLog']) ?></p>
          </div>
      <?php endif; ?>

      <div class="relative p-2 w-full flex items-center bg-half-gray shadow-cgcc-black rounded overflow-hidden">
          <img src="<?= public_sls('/icon/logo-github.svg') ?>" alt="GitHub" class="my-auto mr-2 w-5 h-5 aspect-square object-contain">
          <h2 class="my-auto w-full text-sm font-bold">Github Repository</h2>
          <a href="<?= e($repo_url !== "" ? $repo_url : "") ?>" class="link-cover hover:bg-white/20" target="_blank" rel="noopener noreferrer">.</a>
      </div>

      <?php if (!empty($badgePack)): ?>
        <?php foreach ($badgePack as $pack): ?>
          <?php $badges = $pack['badges']; ?>
          <div class="relative p-2 w-full flex flex-col gap-2 bg-[var(--bg-accent)] border border-[var(--borders)] rounded hover:border-white cursor-pointer z-[4]" onclick="linker('<?= e($base_path) ?>/badges?type=clts&filter=all&ref=<?= e($libsIds) ?>&target=<?= e($libsIds) ?>');">
            <h2 class="relative w-full text-[15px] font-extrabold"><?= count($badges) ?> collectible badges</h2>
            <div class="relative py-[5px] w-full flex flex-wrap gap-[5px]">
              <?php foreach ($badges as $badge): ?>
                <?php
                $badgeIcon = ($badge['badge_icon'] !== '' && $badge['badge_icon'] !== 'empty') ? public_sls('/badge/' . $pack['id'] . '/' . $badge['badge_icon']) : public_sls('/badge/' . $pack['id'] . '/' . $pack['pack_icon']); ?>
                <a href="<?= e($base_path) ?>/badge/<?= e($pack['id']) ?>/<?= e($badge['id']) ?>" class="relative aspect-square h-[8vh] flex border border-[var(--borders)] hover:bg-white/20 rounded">
                  <img src="<?= e($badgeIcon) ?>" alt="" class="m-auto aspect-square h-full object-contain">
                </a>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>