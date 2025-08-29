<?php
// --- CONFIGURE THIS FOR YOUR XAMPP ---
const DB_HOST = '127.0.0.1';
const DB_NAME = 'intramurals_quiz';
const DB_USER = 'root';      // default XAMPP
const DB_PASS = '';          // default XAMPP (empty)
const ADMIN_PASSWORD = 'bsit123bsit'; // change this!

date_default_timezone_set('Asia/Manila');

function pdo(): PDO {
  static $pdo = null;
  if ($pdo === null) {
    $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
  }
  return $pdo;
}

/**
 * Load random active questions from MySQL and (optionally) shuffle choices.
 * - $limit: how many questions to fetch (default 3)
 * - $shuffleChoices: shuffle the 4 options and remap the correct index (default true)
 */
function load_questions_from_db(int $limit = 3, bool $shuffleChoices = true): array {
  $limit = max(1, (int)$limit); // safety
  $pdo = pdo();

  // Pick random active rows
  // NOTE: ORDER BY RAND() is fine for ~hundreds of rows (you have ~100). For very large tables,
  // use a different sampling strategy.
  $sql = "SELECT id, prompt, choice1, choice2, choice3, choice4, correct_index
          FROM questions
          WHERE is_active = 1
          ORDER BY RAND()
          LIMIT {$limit}";
  $rows = $pdo->query($sql)->fetchAll();

  $out = [];
  foreach ($rows as $r) {
    $choices = [
      (string)$r['choice1'],
      (string)$r['choice2'],
      (string)$r['choice3'],
      (string)$r['choice4'],
    ];
    $correct = (int)$r['correct_index'];

    if ($shuffleChoices) {
      // Build a permutation of [0,1,2,3], shuffle it, then remap the correct index
      $perm = [0,1,2,3];
      shuffle($perm);
      $shuffledChoices = array_map(fn($i) => $choices[$i], $perm);
      $newCorrect = array_search($correct, $perm, true);
      $choices = $shuffledChoices;
      $correct = $newCorrect;
    }

    $out[] = [
      'id'      => (int)$r['id'],
      'q'       => (string)$r['prompt'],
      'choices' => $choices,   // possibly shuffled
      'answer'  => $correct,   // index after shuffle
    ];
  }
  return $out;
}
