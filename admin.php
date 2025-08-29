<?php
session_start();
require __DIR__.'/config.php';

/**
 * CSRF token for actions
 */
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$authed = isset($_SESSION['admin_ok']) && $_SESSION['admin_ok'] === true;

/**
 * Handle login via POST (password)
 */
if (isset($_POST['password'])) {
  if ($_POST['password'] === ADMIN_PASSWORD) {
    $_SESSION['admin_ok'] = true;
    $authed = true;
  } else {
    $err = 'Wrong password.';
  }
}

/**
 * JSON API: generate access keys (same file, no extra endpoint)
 * POST admin.php?action=generate_keys  with JSON: { count, csrf_token }
 */
if ($authed && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'generate_keys') {
  header('Content-Type: application/json');

  $raw = file_get_contents('php://input');
  $req = json_decode($raw, true);

  if (!is_array($req) || empty($req['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $req['csrf_token'])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Bad CSRF token']);
    exit;
  }

  $count = (int)($req['count'] ?? 0);
  if ($count < 1 || $count > 1000) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Count must be between 1 and 1000']);
    exit;
  }

  try {
    $pdo = pdo();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('INSERT INTO access_keys (code, is_unused) VALUES (:code, 1)');
    $generated = 0; $sample = [];

    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // avoid confusing chars
    $alphabetLen = strlen($alphabet);

    $makeKey = function(int $groups = 2, int $groupLen = 3) use ($alphabet, $alphabetLen): string {
      $parts = [];
      for ($g = 0; $g < $groups; $g++) {
        $chunk = '';
        for ($i = 0; $i < $groupLen; $i++) {
          $idx = ord(random_bytes(1)) % $alphabetLen;
          $chunk .= $alphabet[$idx];
        }
        $parts[] = $chunk;
      }
      return implode('-', $parts); // e.g. ABCDE-FGHJK-23489
    };

    while ($generated < $count) {
      $code = $makeKey(1, 6);
      try {
        $stmt->execute([':code' => $code]);
        if (count($sample) < 10) { $sample[] = $code; }
        $generated++;
      } catch (PDOException $e) {
        // duplicate key collision -> retry
        if ($e->getCode() === '23000') { continue; }
        throw $e;
      }
    }

    $pdo->commit();
    echo json_encode(['ok' => true, 'generated' => $generated, 'sample' => $sample]);
  } catch (Throwable $e) {
    if ($pdo && $pdo->inTransaction()) { $pdo->rollBack(); }
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Server error']);
  }
  exit;
}

/**
 * If not authed, render login
 */
if (!$authed):
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Admin Login</title>
<link rel="stylesheet" href="style.css"></head><body>
<div class="card">
  <h2>Admin Login</h2>
  <?php if (!empty($err)) echo "<div class='err'>".htmlspecialchars($err,ENT_QUOTES,'UTF-8')."</div>"; ?>
  <form method="post">
    <input type="password" name="password" placeholder="Password" required autofocus>
    <button class="btn" type="submit">Enter</button>
  </form>
</div>
</body></html>
<?php
exit; endif;

/**
 * Normal dashboard
 */
$pdo = pdo();
$tot = $pdo->query('SELECT COUNT(*) AS c FROM attempts')->fetch()['c'] ?? 0;
$sumEntries = $pdo->query('SELECT COALESCE(SUM(entries),0) AS s FROM attempts')->fetch()['s'] ?? 0;
$rows = $pdo->query('SELECT id,name,course,year_section,score,entries,created_at FROM attempts ORDER BY id DESC')->fetchAll();
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Admin</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  :root{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif}
  body{margin:0;padding:24px;background:#f6f7fb}
  .wrap{max-width:1000px;margin:0 auto}
  .card{background:#fff;padding:22px;border-radius:14px;box-shadow:0 8px 28px rgba(0,0,0,.08);margin-bottom:16px}
  table{width:100%;border-collapse:collapse}
  th,td{padding:10px;border-bottom:1px solid #eee;text-align:left}
  .pill{background:#eef5ff;border-radius:999px;padding:10px 12px;display:inline-block;font-weight:700;margin-right:8px}
  .btn{display:inline-block;padding:10px 12px;border:0;border-radius:10px;background:#1f6feb;color:#fff;font-weight:700;text-decoration:none;cursor:pointer}
  .muted{font-size:13px;color:#6b7280}
  .row{display:flex;gap:10px;flex-wrap:wrap}
</style></head><body>
<div class="wrap">
  <div class="card">
    <h2>Admin Dashboard</h2>
    <div class="row">
      <div class="pill">Total attempts: <?= (int)$tot ?></div>
      <div class="pill">Total entries: <?= (int)$sumEntries ?></div>
    </div>
    <div style="margin-top:10px" class="row">
      <a class="btn" href="index.php">Back to Start</a>
      <a class="btn" href="export_csv.php">Export CSV</a>
      <a class="btn" href="export_accesskeys_csv.php">Export Access Keys (CSV)</a>
      <button class="btn" id="genKeysBtn" type="button">Generate Access Keys</button>
    </div>
    <div class="muted" style="margin-top:8px">Keys are single-use. You can generate up to 1000 at once.</div>
  </div>

  <div class="card">
    <h3>Attempts</h3>
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Name</th><th>Course</th><th>Year & Section</th>
          <th>Score</th><th>Entries</th><th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= htmlspecialchars($r['name'],ENT_QUOTES,'UTF-8') ?></td>
          <td><?= htmlspecialchars($r['course'],ENT_QUOTES,'UTF-8') ?></td>
          <td><?= htmlspecialchars($r['year_section'],ENT_QUOTES,'UTF-8') ?></td>
          <td><?= (int)$r['score'] ?>/3</td>
          <td><?= (int)$r['entries'] ?></td>
          <td><?= htmlspecialchars($r['created_at'],ENT_QUOTES,'UTF-8') ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
document.getElementById('genKeysBtn').addEventListener('click', async () => {
  let n = prompt('How many access keys do you want to generate? (1–1000)');
  if (n === null) return;
  n = n.trim();
  if (!/^\d+$/.test(n)) { alert('Please enter a valid number.'); return; }
  const count = parseInt(n, 10);
  if (count < 1 || count > 1000) { alert('Please choose between 1 and 1000.'); return; }

  try {
    const res = await fetch('admin.php?action=generate_keys', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      credentials: 'same-origin',
      body: JSON.stringify({ count, csrf_token: <?= json_encode($_SESSION['csrf_token']) ?> })
    });
    if (!res.ok) throw new Error('Request failed');
    const data = await res.json();
    if (data.ok) {
      alert(`Generated ${data.generated} keys.\n` +
            (data.sample && data.sample.length ? `Sample:\n${data.sample.join('\\n')}` : ''));
    } else {
      alert('Error: ' + (data.error || 'Unknown error'));
    }
  } catch (e) {
    alert('Network or server error.');
  }
});
</script>
</body></html>
