<?php
$backUrl = htmlspecialchars((string)($backUrl ?? '/'), ENT_QUOTES, 'UTF-8');
?>
<a class="al-back-button" href="<?= $backUrl ?>" onclick="if (document.referrer && history.length > 1 && new URL(document.referrer).origin === location.origin) { history.back(); return false; }">
  <span aria-hidden="true">←</span> Retour
</a>
