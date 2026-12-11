<?php
declare(strict_types=1);
$activeSection = $active ?? '';
$noNav = ["login","register"];
if (!in_array($activeSection, $noNav)):
    $authenticated = SessionManager::webSessionVerify();
?>
<div class="relative px-[15px] py-1 w-full flex items-center gap-3 bg-[#ffffff04] bg-blur z-50">
  <div class="relative p-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
      <h2 class="text-xl text-center font-bold <?= $activeSection === 'home' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">TSR</h2>
      <a href="<?= e($base_path) ?>" class="link-cover">.</a>
  </div>
  <div class="relative w-[65%] flex flex-wrap items-center gap-[0.8vw] portrait:hidden">
    <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
      <h2 class="text-lg text-center font-bold <?= $activeSection === 'library' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">Browse</h2>
      <a href="<?= e($base_path) ?>/library" class="link-cover">.</a>
    </div>
    <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
      <h2 class="text-lg text-center font-bold <?= $activeSection === 'profile' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">Profile</h2>
      <a href="<?= e($base_path) ?>/profile" class="link-cover">.</a>
    </div>
    <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
      <h2 class="text-lg text-center font-bold <?= $activeSection === 'settings' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">Settings</h2>
      <a href="<?= e($base_path) ?>/settings" class="link-cover">.</a>
    </div>
    <div class="relative px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
      <h2 class="text-lg text-center font-bold <?= $activeSection === 'docs' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">docs</h2>
      <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="link-cover">.</a>
    </div>
  </div>
<?php
    if ($authenticated !== null):
?>
  <div class="relative ml-auto hidden flex-wrap items-center gap-[0.8vw] portrait:flex">
    <div class="px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
      <h2 class="text-lg text-center font-bold text-white cursor-pointer" onclick="showElem('menudialog')">☰</h2>
    </div>
  </div>
</div>
<div id="menudialog" class="fixed inset-0 w-full hidden flex-col gap-3 bg-default rounded-md z-[999]">
  <div class="relative px-[15px] py-1 w-full flex items-center gap-3 bg-[#ffffff04] bg-blur z-50">
    <div class="relative p-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
      <h2 class="text-xl text-center font-bold <?= $activeSection === 'home' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">TSR</h2>
      <a href="<?= e($base_path) ?>" class="link-cover">.</a>
    </div>
    <div class="relative ml-auto hidden flex-wrap items-center gap-[0.8vw] portrait:flex">
      <div class="px-2 py-2 flex flex-col items-center justify-center rounded-[5px] hover:bg-white/15">
        <h2 class="text-lg text-center font-bold text-white cursor-pointer" onclick="showElem('menudialog')">☰</h2>
      </div>
    </div>
  </div>
  <div class="relative mb-auto py-[10px] px-[25px] flex flex-col">
    <div class="relative py-[10px] px-[25px] flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'library' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">BROWSE</h2>
        <a href="<?= e($base_path) ?>/library" class="link-cover hover:bg-white/25" tabindex="1">.</a>
    </div>
    <div class="relative py-[10px] px-[25px] flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'forum' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">FORUM</h2>
        <a href="<?= e($base_path) ?>/forum" class="link-cover hover:bg-white/25" tabindex="3">.</a>
    </div>
    <div class="relative py-[10px] px-[25px] flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'profile' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">PROFILE</h2>
        <a href="<?= e($base_path) ?>/profile" class="link-cover hover:bg-white/25" tabindex="3">.</a>
    </div>
    <div class="relative py-[10px] px-[25px] flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'settings' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">SETTINGS</h2>
        <a href="<?= e($base_path) ?>/settings" class="link-cover hover:bg-white/25" tabindex="3">.</a>
    </div>
    <div class="relative py-[10px] px-[25px] flex flex-col">
        <h2 class="text-[20px] font-bold <?= $activeSection === 'docs' ? 'text-[rgb(255,164,61)]' : 'text-white' ?>">DOCS</h2>
        <a href="https://github.com/POROSIVE/Tesserarius/blob/main/docs/main.md" class="link-cover hover:bg-white/25" tabindex="4">.</a>
    </div>
  </div>
<?php endif;?>
</div>
<?php endif;?>