<?php
session_start();
require __DIR__.'/config.php';

if (empty($_SESSION['access_ok'])) { header('Location: register.php'); exit; }

// ==== constants ====
const TIME_LIMIT = 10; // seconds per question

// Initialize question set from DB on first entry
if (empty($_SESSION['questions'])) {
  $qs = load_questions_from_db(); // fetch 3 active questions ordered by sort_order, id
  if (count($qs) < 3) {
    echo "<p style='font-family:system-ui'>Not enough active questions in the database. Please add more in the <em>questions</em> table.</p>";
    exit;
  }
  $_SESSION['questions']   = $qs;
  $_SESSION['q_index']     = 0;
  $_SESSION['score']       = 0;
  $_SESSION['ended']       = false;
  if (empty($_SESSION['nonce'])) { $_SESSION['nonce'] = bin2hex(random_bytes(8)); }
  $_SESSION['q_started_at'] = time(); // start timer for Q1
}

$QUESTIONS  = $_SESSION['questions'];
$qIndex     = $_SESSION['q_index'] ?? 0;
$score      = $_SESSION['score'] ?? 0;
$ended      = $_SESSION['ended'] ?? false;
$qStartedAt = $_SESSION['q_started_at'] ?? time(); // safety

function finalize_and_save($score) {
  // Base 1 + +1 per correct, but if all 3 correct => 5 total
  $entries = ($score === 3) ? 5 : (1 + $score);

  if (!isset($_SESSION['saved_nonce'])) {
    $pdo = pdo();

    // No personal details—store blanks for compatibility
    $stmt = $pdo->prepare('INSERT INTO attempts (name, course, year_section, score, entries) VALUES (?,?,?,?,?)');
    $stmt->execute(['', '', '', $score, $entries]);

    $_SESSION['saved_nonce'] = $_SESSION['nonce'] ?? bin2hex(random_bytes(4));
  }

  $_SESSION['ended'] = true;
  $_SESSION['final'] = ['score'=>$score, 'entries'=>$entries];
}

function time_left(): int {
  $elapsed = time() - ($_SESSION['q_started_at'] ?? time());
  $left = TIME_LIMIT - $elapsed;
  return $left > 0 ? $left : 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$ended) {
  // Server-side time check (authoritative)
  $elapsed = time() - ($qStartedAt ?? time());
  $timedOut = ($elapsed > TIME_LIMIT) || !empty($_POST['timed_out']);

  if ($timedOut) {
    // Treat as wrong due to timeout -> end immediately
    finalize_and_save($score);
    header('Location: quiz.php'); exit;
  }

  $choice  = isset($_POST['choice']) ? (int)$_POST['choice'] : -1;
  $correct = (int)$QUESTIONS[$qIndex]['answer'];

  if ($choice === $correct) {
    $score++;
    $_SESSION['score'] = $score;

    if ($qIndex === 2) {
      finalize_and_save($score); // finished all three
    } else {
      // Next question: advance index and reset timer
      $_SESSION['q_index'] = $qIndex + 1;
      $_SESSION['q_started_at'] = time();
    }
  } else {
    // wrong answer -> end immediately
    finalize_and_save($score);
  }

  header('Location: quiz.php'); exit; // avoid resubmits
}

// If quiz ended, show result
if ($_SESSION['ended'] ?? false) {
  $final = $_SESSION['final'];
  ?>
  <!doctype html>
  <html lang="en">
  <head>
  <meta charset="utf-8">
  <title>Result</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="style.css">
  </head>
  <body>
    <div class="card">
      <h2>Thanks!</h2>
      <p class="pill">Score: <?= (int)$final['score'] ?>/3 &nbsp;|&nbsp; Raffle entries: <b><?= (int)$final['entries'] ?></b></p>
      <p>Your attempt has been saved. Good luck 🍀</p>
      <div class="center" style="margin-top:10px">
        <a class="btn secondary" href="restart.php">Back to Start</a>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

// Show current question
$Q = $QUESTIONS[$qIndex];
$secondsLeft = time_left();
$progress = (($qIndex) / 3) * 100; // fill before answering current
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Question <?= $qIndex+1 ?> of 3</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="card">
    <div class="status">
      <div>Correct so far: <span class="pill"><?= (int)$score ?></span> / 3</div>
      <div id="timer" class="timer<?= $secondsLeft<=5 ? ' danger pulse' : '' ?>"><?= (int)$secondsLeft ?></div>
    </div>

    <div class="progress" aria-hidden="true"><span style="width: <?= $progress ?>%"></span></div>

    <h2 style="margin-top:14px">Question <?= $qIndex+1 ?> of 3</h2>
    <p class="fade-in"><?= htmlspecialchars($Q['q'],ENT_QUOTES,'UTF-8') ?></p>

    <form method="post" id="qForm" class="fade-in">
      <input type="hidden" name="timed_out" id="timed_out" value="">
      <ul class="choices">
        <?php foreach ($Q['choices'] as $i => $opt): ?>
          <li>
            <label class="choice">
              <input type="radio" name="choice" value="<?= $i ?>" required>
              <?= htmlspecialchars($opt,ENT_QUOTES,'UTF-8') ?>
            </label>
          </li>
        <?php endforeach; ?>
      </ul>
      <button class="btn" type="submit">Submit</button>
      <div class="center" style="margin-top:10px;color:#8ca6c5">Question <?= $qIndex+1 ?> of 3</div>
    </form>
  </div>

<script>
(function(){
  // Countdown (server still enforces)
  let left = <?= (int)$secondsLeft ?>;
  const el = document.getElementById('timer');
  const form = document.getElementById('qForm');
  const toField = document.getElementById('timed_out');

  function tick(){
    left--;
    if (left <= 5) el.classList.add('danger','pulse');
    if (left <= 0) {
      el.textContent = 0;
      toField.value = '1';
      form.submit(); // auto end on timeout
      return;
    }
    el.textContent = left;
  }
  setInterval(tick, 1000);

  // Option card highlight
  const labels = document.querySelectorAll('.choice');
  labels.forEach(l => {
    const input = l.querySelector('input[type="radio"]');
    input.addEventListener('change', () => {
      labels.forEach(x => x.classList.remove('selected'));
      l.classList.add('selected');
    });
  });
})();
</script>
</body>
</html>
