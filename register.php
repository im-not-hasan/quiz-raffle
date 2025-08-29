<?php
session_start();
require __DIR__.'/config.php';

$pdo = pdo();

if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['access_key'])) {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        $err = 'Security check failed. Please try again.';
    } else {
        $key = strtoupper(trim($_POST['access_key'] ?? ''));
        if ($key === '') {
            $err = 'Please enter your access key.';
        } else {
            // Transactional check + burn
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT id, is_unused FROM access_keys WHERE code = :code LIMIT 1 FOR UPDATE');
                $stmt->execute([':code' => $key]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    $err = 'Invalid access key.';
                    $pdo->rollBack();
                } elseif ((int)$row['is_unused'] !== 1) {
                    $err = 'This key has already been used.';
                    $pdo->rollBack();
                } else {
                    $upd = $pdo->prepare('UPDATE access_keys SET is_unused = 0, used_at = NOW() WHERE id = :id AND is_unused = 1');
                    $upd->execute([':id' => $row['id']]);
                    if ($upd->rowCount() !== 1) {
                        $err = 'This key has already been used.';
                        $pdo->rollBack();
                    } else {
                        $pdo->commit();

                        // ✅ SUCCESS – grant access and reset any previous quiz state
                        session_regenerate_id(true); // prevent fixation
                        $_SESSION['access_ok'] = true;
                        $_SESSION['access_key_used'] = $key; // optional

                        unset(
                          $_SESSION['questions'],
                          $_SESSION['q_index'],
                          $_SESSION['score'],
                          $_SESSION['ended'],
                          $_SESSION['final'],
                          $_SESSION['saved_nonce'],
                          $_SESSION['nonce'],
                          $_SESSION['q_started_at']
                        );

                        header('Location: instructions.php');
                        exit;
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $err = 'Server error. Please try again.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Join Raffle</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="style.css">
<style>
  .center{text-align:center}
  .pill{background:#3a0f12;color:#ffd6d1;padding:10px;border-radius:8px}
</style>
</head>
<body>
  <div class="card">
    <h2>Enter Access Key</h2>
    <?php if ($err): ?>
      <div class="pill" style="margin:10px 0;">
        <?= htmlspecialchars($err,ENT_QUOTES,'UTF-8') ?>
      </div>
    <?php endif; ?>

    <form method="post" action="register.php" autocomplete="off">
      <label for="access_key">Access Key</label>
      <input type="text" id="access_key" name="access_key" required placeholder="e.g., ABCDE-FGHIJ-KLMNO" style="text-transform:uppercase">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'],ENT_QUOTES,'UTF-8') ?>">
      <div class="center" style="margin-top:14px">
        <button class="btn" type="submit">Continue →</button>
      </div>
    </form>

    <div class="center" style="margin-top:12px;color:#6b7280;font-size:13px">
      Your key can be used only once.
    </div>
  </div>
</body>
</html>
