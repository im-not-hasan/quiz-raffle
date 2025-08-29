<?php session_start(); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Intramurals Quiz Raffle</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="card">
    <img src="logo.png" alt="Event Logo" class="logo">

    <h1 style="center">Intramurals Quiz + Raffle</h1>
    <p>There are <b>3 general knowledge questions</b>. You start with <b>1</b> raffle entry. Each correct answer adds <b>+1</b>. Get all 3 correct for <b>5 total entries</b>. You have <b>10 seconds per question</b>.</p>

    <div class="center" style="margin-top:10px">
      <a class="btn" href="register.php">Start Quiz 🚀</a>
    </div>
    <div class="center" style="margin-top:10px">
      <a class="btn secondary" href="admin.php">Admin</a>
    </div>

    <div class="center made-with">
      Created by: <b>BSIT Council</b>  
    </div>
  </div>
</body>

</html>
