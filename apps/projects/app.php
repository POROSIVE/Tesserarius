<?php
declare(strict_types=1);
$FilterReq = trim((string) ($_GET['filter'] ?? 'none'));
$targetIds = trim((string) ($_GET['ids'] ?? ''));
if ($targetIds === '') {
  if ($FilterReq === 'search') {
    $FilterReq = 'none';
  }
  $searchTarget = null;
} else {
  $searchTarget = '%' . $targetIds . '%';
}

$pages = max(1, (int) ($_GET['page'] ?? 1));
$displayLimit = 50;
$currentOffset = ($pages - 1) * $displayLimit;
$countRow = DB::query("SELECT COUNT(id) AS totalCount FROM projects WHERE public = 1")->fetch_assoc();
$totalCount = (int) ($countRow['totalCount'] ?? 0);
$noProjects = true;
$shownProjects = [];
$usedCatg = [];
if ($totalCount > 0) {
  $noProjects = false;
  $baseSelect = "SELECT * FROM projects WHERE public = 1";
  $fetchFiltered = match ($FilterReq) {
    'none'      => DB::query("$baseSelect ORDER BY release_date DESC LIMIT ? OFFSET ?", [$displayLimit, $currentOffset])->fetch_all(MYSQLI_ASSOC),
    'oldtonew'  => DB::query("$baseSelect ORDER BY release_date ASC LIMIT ? OFFSET ?", [$displayLimit, $currentOffset])->fetch_all(MYSQLI_ASSOC),
    'az'        => DB::query("$baseSelect ORDER BY project_name ASC LIMIT ? OFFSET ?", [$displayLimit, $currentOffset])->fetch_all(MYSQLI_ASSOC),
    'za'        => DB::query("$baseSelect ORDER BY project_name DESC LIMIT ? OFFSET ?", [$displayLimit, $currentOffset])->fetch_all(MYSQLI_ASSOC),
    'search'    => $searchTarget !== null
      ? DB::query("$baseSelect AND project_name LIKE ? ORDER BY release_date DESC LIMIT ? OFFSET ?", [$searchTarget, $displayLimit, $currentOffset])->fetch_all(MYSQLI_ASSOC)
      : DB::query("$baseSelect ORDER BY release_date DESC LIMIT ? OFFSET ?", [$displayLimit, $currentOffset])->fetch_all(MYSQLI_ASSOC),
    default  => null,
  };
  if ($fetchFiltered === null) {
    flash_set('Unknown filter');
    redirect_to('/projects');
  }
  if (empty($fetchFiltered)) {
    $noProjects = true;
  } else {
    foreach ($fetchFiltered as $value) {
      $id = (string) $value['id'];
      $cat = (string) $value['project_genre'];
      $shownProjects[$id] = [
        'id'            => $id,
        'owner'         => (string) $value['owner'],
        'libsBanners'   => str_replace('"', '', (string) ($value['libsBanners'] ?? '')),
        'project_name'  => (string) $value['project_name'],
        'project_desc'  => (string) $value['project_desc'],
        'project_genre'  => $cat,
        'release_date'  => (string) $value['release_date'],
      ];
      $usedCatg[$cat] = $cat;
    }
  }
}

$projectGenre["test"] = ["test"];
$totalDisplayed = count($shownProjects);
save_prev_loc('projects');
$meta['title'] = 'Tesserarius / Projects';
$meta['body_class'] = "relative w-full min-h-screen flex flex-col items-center text-[var(--text)] z-[2]";
?>
<?php components('nav', ['base_path' => $base_path, 'active' => 'projects']); ?>
<div class="relative mx-auto w-full lg:max-w-6xl flex flex-col gap-2 z-[3]">
  <div class="relative p-2 w-full flex flex-wrap items-center justify-between gap-2 bg-[var(--bg-accent)]">
    <p class="relative text-base text-inherit flex items-center gap-2">
      Sort by
      <a class="text-[var(--accent-text)] hover:text-[var(--text)] <?= $FilterReq === 'none' ? 'underline font-bold' : '' ?>" href="<?= e($base_path) ?>/projects?filter=none">newest</a>
      <a class="text-[var(--accent-text)] hover:text-[var(--text)] <?= $FilterReq === 'oldtonew' ? 'underline font-bold' : '' ?>" href="<?= e($base_path) ?>/projects?filter=oldtonew">oldest</a>
      <a class="text-[var(--accent-text)] hover:text-[var(--text)] <?= $FilterReq === 'az' ? 'underline font-bold' : '' ?>" href="<?= e($base_path) ?>/projects?filter=az">A-Z</a>
      <a class="text-[var(--accent-text)] hover:text-[var(--text)] <?= $FilterReq === 'za' ? 'underline font-bold' : '' ?>" href="<?= e($base_path) ?>/projects?filter=za">Z-A</a>
    </p>
    <div class="relative ml-auto flex items-center text-base text-[var(--text)] gap-[5px]">
      <?php if ($pages > 1): ?>
        <a class="px-1 text-base text-inherit hover:text-[var(--accent-text)]" href="<?= e($base_path) ?>/projects?filter=<?= e($FilterReq) ?>&page=<?= $pages - 1 ?>">&lt;&lt;</a>
      <?php else: ?>
        <p class="px-1 text-base text-[var(--muted)]">&lt;&lt;</p>
      <?php endif; ?>
      <p class="px-2 py-0.5 text-base text-inherit bg-half-gray rounded"><?= $pages ?></p>
      <?php if ($currentOffset + $totalDisplayed < $totalCount): ?>
        <a class="px-1 text-base text-inherit hover:text-[var(--accent-text)]" href="<?= e($base_path) ?>/projects?filter=<?= e($FilterReq) ?>&page=<?= $pages + 1 ?>">&gt;&gt;</a>
      <?php else: ?>
        <p class="px-1 text-base text-[var(--muted)]">&gt;&gt;</p>
      <?php endif; ?>
      <p class="pl-2 text-base text-inherit border-l border-[var(borders)]">
        showing <?= $totalDisplayed ?> of <?= $totalCount ?>
      </p>
    </div>
  </div>
</div>
<section class="mx-auto py-2 w-full lg:max-w-6xl min-h-[70vh] flex flex-col gap-2 z-[3]">
  <?php
  $headingText = match ($FilterReq) {
    'none'      => 'New Release',
    'oldtonew'  => "Sorted from 'Oldest'",
    'az'        => "Sorted from 'A' to 'Z'",
    'za'        => "Sorted from 'Z' to 'A'",
    'search'    => !$noProjects ? "Listed Software Named '" . $targetIds . "'" : '',
    default  => '',
  };
  ?>
  <?php if ($headingText !== ''): ?>
    <h2 class="pb-2 w-full text-lg font-bold"><?= e($headingText) ?></h2>
  <?php endif; ?>

  <?php if ($noProjects): ?>
    <?php if ($FilterReq === 'search'): ?>
      <h2 class="p-3 w-full text-center text-base">Cannot find what you searched</h2>
    <?php else: ?>
      <h2 class="p-3 w-full text-center text-base">No public projects found</h2>
    <?php endif; ?>
  <?php else: ?>
    <?php foreach ($shownProjects as $value): ?>
      <?php $projType = $projectGenre[$value["project_genre"]] ?? 'Undefined'; ?>
      <div class="relative p-2 w-full flex items-center gap-3 bg-[var(--surface)] hover:border hover:border-[var-(--borders)] rounded">
        <img src="#" class="h-[10vh] aspect-video object-cover rounded">
        <div class="ml-2 h-full flex flex-col gap-1">
          <h2 class="mr-auto text-base font-bold"><?= e($value['project_name']) ?></h2>
          <h2 class="mr-auto text-sm text-[var(--muted)]"><?= e($value['project_desc']) ?></h2>
          <p class="mt-auto mr-auto text-sm text-[var(--muted)]"><?= e($projType) ?></p>
        </div>
        <div class="ml-auto h-full flex flex-col">
          <p class="mt-auto ml-auto text-sm text-[var(--muted)]"><?= e($value['release_date']) ?></p>
        </div>
        <a href="<?= e($base_path) ?>/projects/<?= e($value['id']) ?>" class="link-cover">.</a>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
<?php components('footer', ['base_path' => $base_path, 'active' => 'projects']); ?>