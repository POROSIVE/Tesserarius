<?php
declare(strict_types=1);
$view_id = trim((string) ($params["id"] ?? $_GET["id"]));
if ($view_id === "" || $view_id === null) {
  msg_set("Cannot proceed empty id");
  redir_loc("/");
}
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
$IMMERSIVE = (($_GET['immersive'] ?? '0') === '1');
$heroSlides = [
  ['src' => $base_path.'/public/img/contoour5.png', 'label' => 'Main image'],
  ['src' => '#', 'label' => 'image 1'],
  ['src' => '#', 'label' => 'image 2'],
];
$profileTag = SessionManager::webSessionVerify();
$collection = [];
$fetchProfile = DB::query("SELECT * FROM profile WHERE profile.profile_tag = ? LIMIT 1", [$profileTag])->fetch_assoc();
if ($fetchProfile) {
  $collection = json_decode((string) $fetchProfile["collection"], true) ?: [];
}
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
<div class="fixed bottom-4 left-4 z-50">
  <a href="<?= e($base_path) ?>/projects/<?= e($view_id) ?>?immersive=<?= $IMMERSIVE ? '0' : '1' ?>" class="launcher-glass px-3 py-1.5 rounded-full text-xs font-bold tracking-wider uppercase text-white hover:border-[var(--accent)] transition-all flex items-center gap-2">
    <span class="size-2 rounded-full <?= $IMMERSIVE ? 'bg-[var(--accent)]' : 'bg-[var(--muted)]' ?>"></span>
    <?= $IMMERSIVE ? 'normal' : 'Immersive' ?>
  </a>
</div>
<?php if (!$IMMERSIVE): ?>
<?php components('nav', ['base_path' => $base_path, 'active' => 'projects']); ?>
<section class="mt-2 w-full flex flex-col gap-3 z-[2]">
  <div class="mx-auto w-full lg:w-[75%] flex flex-col-reverse lg:flex-row gap-2 z-[4]">
    <div class="w-auto lg:w-[70%] h-[30vh] lg:h-[60vh] aspect-video flex bg-[var(--surface)] overflow-x-auto gap-2 rounded">
      <img src="#" class="relative h-full aspect-video object-cover shrink-0" alt="">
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
        <?php if ($release_status !== "" && $release_status !== "release"): ?>
          <div class="p-3 flex flex-col gap-1 bg-[image:var(--card-bg)] border border-[var(--borders)] rounded shadow-cgcc-white">
            <h2 class="text-xl font-bold">
              Release Status:
              <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md#release" class="text-xl text-[var(--accent)] underline hover:text-[var(--text)]"> <?= e($release_status ?? "unknown") ?> </a>
            </h2>
          </div>
        <?php endif; ?>
        <div class="relative p-4 w-full bg-[image:var(--card-bg)] rounded overflow-x-auto leading-relaxed" id="markdown-content">
            <?= e(($project_detail !== "") ? $project_detail : "No information about the project") ?>
        </div>
    </div>
    <div class="mb-auto py-[15px] px-2 w-full lg:w-[30%] bg-[image:var(--card-bg)] flex flex-col rounded gap-2">
      <?php if ($profileTag !== null && isset($collection[$view_id])): ?>
          <div class="relative p-2 w-full flex flex-col bg-[rgb(111,82,177)] border border-[var(--borders)] rounded">
              <h2 class="w-full text-[15px] font-extrabold">logged stats</h2>
              <p class="text-sm">Total Time: <?= e((string) $collection[$view_id]['Hours']) ?> Hours</p>
              <p class="text-sm">Last Login: <?= e($collection[$view_id]['lastLog']) ?></p>
          </div>
      <?php endif; ?>

      <div class="relative p-2 w-full flex items-center bg-[var(--surface)] rounded overflow-hidden">
          <img src="<?= public_sls('/icon/logo-github.svg') ?>" alt="GitHub" class="my-auto mr-2 w-5 h-5 aspect-square object-contain">
          <h2 class="my-auto w-full text-sm font-bold">Github Repository</h2>
          <a href="<?= e($repo_url !== "" ? $repo_url : "") ?>" class="link-cover hover:bg-white/20" target="_blank" rel="noopener noreferrer">.</a>
      </div>

      <?php if (!empty($badgePack)): ?>
        <?php foreach ($badgePack as $pack): ?>
          <?php $badges = $pack['badges']; ?>
          <div class="relative p-2 w-full flex flex-col gap-2 bg-[var(--bg-accent)] text-[var(--accent-text)] border border-[var(--borders)] rounded z-[4]" onclick="linker('<?= e($base_path) ?>/badges?type=clts&filter=all&ref=<?= e($libsIds) ?>&target=<?= e($libsIds) ?>');">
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
<?php else: ?>
<section class="relative w-full flex flex-col items-center z-[2]">
  <div class="relative w-full h-screen flex flex-col justify-between overflow-hidden border-b border-[var(--borders)] bg-[image:var(--background)]">
    <div class="absolute inset-0 z-0 overflow-hidden">
      <img id="immersive-hero-bg" src="<?= e($heroSlides[0]['src']) ?>" alt="<?= e($project_name) ?> Main banner" class="w-full h-full object-cover object-center transition-opacity duration-300 opacity-90">
      <div class="absolute inset-0 immersive-scrim-left"></div>
      <div class="absolute inset-0 immersive-scrim-bottom"></div>
    </div>
    <div class="relative z-10 mx-auto w-full max-w-7xl px-4 lg:px-8 pt-5 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-2">
        <a href="<?= e($base_path) ?>/projects" class="launcher-glass px-3 py-1.5 rounded text-xs font-bold uppercase tracking-wider text-white/90 hover:border-[var(--accent)] hover:text-[var(--accent)] transition-colors">Projects list</a>
        <?php if ($release_status !== "" && $release_status !== "release"): ?>
          <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md#release" class="launcher-glass px-3 py-1.5 rounded text-xs font-bold uppercase tracking-wider text-[var(--accent)] hover:brightness-110 transition-all">
            Status: <?= e($release_status) ?>
          </a>
        <?php endif; ?>
      </div>
      <div class="launcher-glass px-3 py-1.5 rounded text-xs text-white/80 tracking-wider">
        RELEASED: <span class="text-white font-bold"><?= e(substr($release_date, 0, 10)) ?></span>
      </div>
    </div>
    <aside class="hidden lg:flex flex-col gap-2.5 absolute right-6 top-1/2 -translate-y-1/2 z-20">
      <?php if ($repo_url !== ""): ?>
        <a href="<?= e($repo_url) ?>" target="_blank" rel="noopener noreferrer" title="GitHub Repository" class="launcher-glass size-12 rounded-lg flex items-center justify-center hover:border-[var(--accent)] hover:scale-105 transition-all">
          <img src="<?= public_sls('/icon/logo-github.svg') ?>" alt="GitHub" class="w-5 h-5 object-contain invert">
        </a>
      <?php endif; ?>
      <a href="#immersive-details" title="Project Details" class="launcher-glass size-12 rounded-lg flex items-center justify-center text-white/90 text-xs font-extrabold hover:border-[var(--accent)] hover:text-[var(--accent)] hover:scale-105 transition-all">INFO</a>
      <?php if (!empty($badgePack)): ?>
        <a href="#immersive-badges" title="Collectible Badges" class="launcher-glass size-12 rounded-lg flex flex-col items-center justify-center text-white/90 hover:border-[var(--accent)] hover:text-[var(--accent)] hover:scale-105 transition-all">
          <span class="text-[10px] font-bold leading-none">BDG</span>
          <span class="text-xs font-extrabold text-[var(--accent)]"><?= count($badgePack) ?></span>
        </a>
      <?php endif; ?>
    </aside>
    <div class="relative z-10 mx-auto w-full max-w-7xl px-4 lg:px-8 pb-8 lg:pb-10 pt-16 flex flex-col gap-6">
      <div class="max-w-2xl flex flex-col gap-2.5 text-white">
        <a href="<?= e($base_path) ?>/orgs/<?= e($orgs_name) ?>" class="w-fit text-xs font-bold uppercase tracking-[0.2em] text-white/75 hover:text-[var(--accent)] transition-colors">
          BY <span class="text-xs text-[var(--accent)]"><?= e($orgs_name) ?></span>
        </a>
        <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight leading-none [text-shadow:0_4px_24px_rgba(0,0,0,0.75)]">
          <?= e($project_name) ?>
        </h1>
        <p class="text-sm sm:text-base text-white/80 leading-relaxed max-w-xl line-clamp-3">
          <?= e($project_desc) ?>
        </p>
        <?php if (!empty($project_genre)): ?>
          <div class="flex flex-wrap items-center gap-1.5 pt-1">
            <?php foreach ($project_genre as $genre): ?>
              <a href="<?= e($base_path) ?>/genre/<?= e($genre) ?>" class="launcher-glass px-2.5 py-1 rounded text-xs font-bold uppercase tracking-wider text-white/90 hover:border-[var(--accent)] hover:text-[var(--accent)] transition-colors">
                <?= e($genre) ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
      <div class="w-full flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="flex flex-wrap items-center gap-4">
          <?php if ($profileTag !== null): ?>
            <?php if (!in_array($view_id, $collection, true)): ?>
              <form name="markingout" action="<?= e($base_path) ?>/collect" method="post">
                <?= csrf_field() ?>
                <input class="hiddeninp" type="text" name="id" value="<?= e($view_id) ?>" hidden>
                <button type="submit" name="MarkOut" value="MarkOut" class="launcher-cta px-8 py-3.5 rounded-md bg-[var(--bg-accent)] text-[var(--accent-text)] font-extrabold text-base uppercase tracking-widest cursor-pointer">Collect</button>
              </form>
            <?php else: ?>
              <div class="launcher-glass px-6 py-3.5 rounded-md border border-[var(--accent)] text-[var(--accent)] font-extrabold text-sm uppercase tracking-widest">
                &#10003; In Collection
              </div>
            <?php endif; ?>
          <?php else: ?>
            <a href="<?= e($base_path) ?>/auth/login" class="launcher-cta px-8 py-3.5 rounded-md bg-[var(--bg-accent)] text-[var(--accent-text)] font-extrabold text-base uppercase tracking-widest">Sign In to Collect</a>
          <?php endif; ?>
          <?php if ($profileTag !== null && isset($collection[$view_id])): ?>
            <div class="launcher-glass px-4 py-2 rounded-md flex items-center gap-5 text-white">
              <div class="flex flex-col">
                <span class="text-[10px] uppercase tracking-widest text-white/60">Tracked Time</span>
                <span class="text-sm font-bold"><?= e((string) $collection[$view_id]['Hours']) ?> hrs</span>
              </div>
              <div class="h-6 w-px bg-white/15"></div>
              <div class="flex flex-col">
                <span class="text-[10px] uppercase tracking-widest text-white/60">Last Logged</span>
                <span class="text-sm font-bold"><?= e($collection[$view_id]['lastLog']) ?></span>
              </div>
            </div>
          <?php endif; ?>
        </div>
        <div class="flex items-center gap-2 no-scrollbar pb-1">
          <?php foreach ($heroSlides as $idx => $slide): ?>
            <button type="button" data-hero-src="<?= e($slide['src']) ?>" onclick="switchHeroSlide(this)" class="hero-thumb relative w-28 sm:w-32 aspect-video shrink-0 rounded overflow-hidden border-2 border-white/20 bg-[var(--surface)] transition-all duration-200 hover:border-white/70 cursor-pointer <?= $idx === 0 ? 'hero-thumb-active' : '' ?>">
              <img src="<?= e($slide['src']) ?>" alt="<?= e($slide['label']) ?>" class="w-full h-full object-cover">
              <span class="absolute bottom-0 inset-x-0 px-1.5 py-0.5 text-[10px] text-left text-white/90 bg-black/60 truncate">
                <?= e($slide['label']) ?>
              </span>
            </button>
          <?php endforeach; ?>
        </div>

      </div>
    </div>
  </div>
</section>

<script>
function switchHeroSlide(btn) {
  const heroBg = document.getElementById('immersive-hero-bg');
  const nextSrc = btn.dataset.heroSrc;
  if (!heroBg || !nextSrc) return;
  heroBg.style.opacity = '0.25';
  setTimeout(() => {
    heroBg.src = nextSrc;
    heroBg.style.opacity = '0.9';
  }, 150);
  document.querySelectorAll('.hero-thumb').forEach(el => el.classList.remove('hero-thumb-active'));
  btn.classList.add('hero-thumb-active');
}
</script>
<?php endif; ?>