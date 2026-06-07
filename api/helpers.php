<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DATA_DIR',    __DIR__ . '/../data/');
define('USERS_FILE',  DATA_DIR . 'users.json');
define('SALONS_FILE', DATA_DIR . 'salons.json');
define('GAMES_DIR',   DATA_DIR . 'games/');

function readJSON($filepath) {
    if (!file_exists($filepath)) return [];
    $content = file_get_contents($filepath);
    if (!$content) return [];
    return json_decode($content, true) ?: [];
}

function writeJSON($filepath, $data) {
    $fp = fopen($filepath, 'c+');
    if (!$fp) return false;
    if (flock($fp, LOCK_EX)) {
        // On vide le fichier avant d'écrire pour pas avoir des restes de l'ancienne version
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        flock($fp, LOCK_UN);
    }
    fclose($fp);
    return true;
}

function jsonResponse($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function requireAuth() {
    if (empty($_SESSION['user_id'])) {
        jsonResponse(['error' => 'Non connecté'], 401);
    }
}

function generateId() {
    return uniqid('', true);
}

function pickQuestion($questions, $used_ids) {
    $available = [];
    foreach ($questions as $q) {
        if (!in_array($q['id'], $used_ids)) {
            $available[] = $q;
        }
    }
    // Si on a épuisé toutes les questions, on repart du début plutot que de bloquer
    if (empty($available)) {
        $available = $questions;
    }
    return $available[array_rand($available)];
}

function buildQuestion($q, $phase) {
    $words = explode(' ', $q['text']);
    // microtime(true) donne un float en secondes avec microsecondes, indispensable pour les timers precis
    $now   = microtime(true);

    $data = [
        'id'                 => $q['id'],
        'text'               => $q['text'],
        'word_count'         => count($words),
        'choices'            => $q['choices'],
        'answer'             => $q['answer'],
        'display_started_at' => $now,
        // display_elapsed accumule le temps passe quand la question est en pause (buzz)
        'display_elapsed'    => 0.0,
        'status'             => 'displaying',
        'buzzer_user_id'     => null,
        'buzzer_at'          => null,
        'wrong_buzzers'      => [],
        'transition_at'      => null,
    ];

    // buzzed_quarters est specifique a la finale : on memorise quels quarts chaque joueur a deja utilises
    if ($phase === 'finale') {
        $data['buzzed_quarters'] = [];
    }

    return $data;
}
