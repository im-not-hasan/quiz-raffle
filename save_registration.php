<?php
session_start();
require __DIR__.'/config.php';

$name = trim($_POST['name'] ?? '');
$course = trim($_POST['course'] ?? '');
$ys = trim($_POST['year_section'] ?? '');

if ($name === '' || $course === '' || $ys === '') {
  $_SESSION['err'] = 'Please complete all fields.';
  header('Location: register.php'); exit;
}

// Initialize quiz session state
$_SESSION['student'] = [
  'name' => $name,
  'course' => $course,
  'year_section' => $ys,
];
$_SESSION['q_index'] = 0;    // which question we are on (0..2)
$_SESSION['score'] = 0;      // correct count so far
$_SESSION['ended'] = false;  // whether quiz ended and saved
$_SESSION['nonce'] = bin2hex(random_bytes(8)); // prevents double-save

header('Location: instructions.php');
