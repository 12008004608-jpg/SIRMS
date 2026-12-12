<?php
// Include INSIDE every HTML form that submits with method="post".
require_once __DIR__ . '/session.php';
?>
<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
