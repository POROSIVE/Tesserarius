<?php
declare(strict_types=1);
$activeSection = $active ?? '';
$noNav = ["projects"];
$IMMERSIVE = (bool) ($_SESSION["immersive"] ?? false);
if ((!in_array($activeSection, $noNav) && $IMMERSIVE) || !$IMMERSIVE):
    $authenticated = SessionManager::webSessionVerify();
?>
<div class="relative px-4 w-full flex justify-center bg-[var(--nav)] border-b border-[var(--borders)] text-[var(--text)] bg-blur z-50">
  <div class="relative py-1 w-full max-w-full lg:max-w-7xl flex items-center gap-3">
    <div class="relative p-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
        <h2 class="text-xl text-center font-bold <?= $activeSection === 'home' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">TSR</h2>
        <a href="<?= e($base_path) ?>" class="link-cover">.</a>
    </div>
    <div class="relative w-[65%] flex flex-wrap items-center gap-[0.8vw] portrait:hidden">
      <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
        <h2 class="text-lg text-center font-bold <?= $activeSection === 'projects' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">Browse</h2>
        <a href="<?= e($base_path) ?>/projects" class="link-cover">.</a>
      </div>
<?php if ($authenticated !== null): ?>
      <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
        <h2 class="text-lg text-center font-bold <?= $activeSection === 'profile' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">Profile</h2>
        <a href="<?= e($base_path) ?>/profile" class="link-cover">.</a>
      </div>
      <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
        <h2 class="text-lg text-center font-bold <?= $activeSection === 'settings' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">Settings</h2>
        <a href="<?= e($base_path) ?>/settings" class="link-cover">.</a>
      </div>
<?php endif;?>
      <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
        <h2 class="text-lg text-center font-bold <?= $activeSection === 'docs' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">docs</h2>
        <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="link-cover">.</a>
      </div>
    </div>
<?php if ($authenticated !== null): ?>
    <div class="relative ml-auto md:hidden flex flex-wrap items-center gap-[0.8vw]">
      <div class="px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
        <h2 class="text-lg text-center font-bold text-[var(--text)] cursor-pointer" onclick="showElem('menudialog')">☰</h2>
      </div>
    </div>
  </div>
</div>
<div id="menudialog" class="fixed inset-0 w-full hidden flex-col gap-3 bg-default rounded-md z-[999]">
  <div class="relative px-4 py-1 w-full flex items-center gap-3 bg-[#ffffff04] bg-blur z-50">
    <div class="relative p-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
      <h2 class="text-xl text-center font-bold <?= $activeSection === 'home' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">TSR</h2>
      <a href="<?= e($base_path) ?>" class="link-cover">.</a>
    </div>
    <div class="relative ml-auto md:hidden flex flex-wrap items-center gap-[0.8vw]">
      <div class="px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-[var(--surface)]">
        <h2 class="text-lg text-center font-bold text-[var(--text)] cursor-pointer" onclick="showElem('menudialog')">☰</h2>
      </div>
    </div>
  </div>
  <div class="relative mb-auto py-2 px-6 flex flex-col">
    <div class="relative py-2 px-6 flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'projects' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">BROWSE</h2>
        <a href="<?= e($base_path) ?>/projects" class="link-cover hover:bg-white/25" tabindex="1">.</a>
    </div>
    <div class="relative py-2 px-6 flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'forum' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">FORUM</h2>
        <a href="<?= e($base_path) ?>/forum" class="link-cover hover:bg-white/25" tabindex="3">.</a>
    </div>
    <div class="relative py-2 px-6 flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'profile' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">PROFILE</h2>
        <a href="<?= e($base_path) ?>/profile" class="link-cover hover:bg-white/25" tabindex="3">.</a>
    </div>
    <div class="relative py-2 px-6 flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'settings' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">SETTINGS</h2>
        <a href="<?= e($base_path) ?>/settings" class="link-cover hover:bg-white/25" tabindex="3">.</a>
    </div>
    <div class="relative py-2 px-6 flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'docs' ? 'text-[var(--accent)]' : 'text-[var(--text)]' ?>">DOCS</h2>
        <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="link-cover hover:bg-white/25" tabindex="4">.</a>
    </div>
  </div>
<?php endif;?>
</div>
<?php endif;?>