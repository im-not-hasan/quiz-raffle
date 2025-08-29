<?php
session_start();
require __DIR__.'/config.php';

if (empty($_SESSION['access_ok'])) {
  header('Location: register.php');
  exit;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Instructions</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="card">
    <h2>Welcome!</h2>
    <p>Quick rules:</p>
    <ul>
      <li>There are <b>3 general knowledge questions</b>.</li>
      <li>You start with <b>1</b> raffle entry.</li>
      <li>You have <b>10 seconds per question</b>. If time runs out, the quiz ends.</li>
      <li>Each correct answer adds <b>+1</b> entry.</li>
      <li>If you answer all 3 correctly, you get <b>5 total entries</b> (not 4).</li>
      <li>Once you get an answer <b>wrong</b>, the quiz ends immediately and your entries are saved.</li>
    </ul>
    <a class="btn" href="quiz.php">Begin Quiz</a>
  </div>
</body>
</html>
