<?php
require_once 'helpers.php';
requireAuth();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'state': lobbyState(); break;
    case 'start': startGame();  break;
    default: jsonResponse(['error' => 'Action inconnue'], 400);
}

function lobbyState() {
    $salon_id = $_GET['salon_id'] ?? $_POST['salon_id'] ?? '';

    $salons = readJSON(SALONS_FILE);
    $salon  = null;
    foreach ($salons as $s) {
        if ($s['id'] === $salon_id) { $salon = $s; break; }
    }

    if (!$salon) jsonResponse(['error' => 'Salon introuvable'], 404);

    // Si la partie est deja lancée, on renvoie juste le game_id pour que le client redirige
    if ($salon['status'] === 'playing' && $salon['game_id']) {
        jsonResponse(['status' => 'playing', 'game_id' => $salon['game_id']]);
    }

    $users   = readJSON(USERS_FILE);
    $players = [];
    foreach ($salon['players'] as $pid) {
        foreach ($users as $u) {
            if ($u['id'] === $pid) {
                $players[] = [
                    'id'       => $u['id'],
                    'username' => $u['username'],
                    'avatar'   => $u['avatar'],
                    'is_me'    => ($u['id'] === $_SESSION['user_id']),
                ];
                break;
            }
        }
    }

    $is_creator = ($salon['creator_id'] === $_SESSION['user_id']);

    jsonResponse([
        'status'      => 'waiting',
        'salon_name'  => $salon['name'],
        'players'     => $players,
        'is_creator'  => $is_creator,
        // can_start combine les deux conditions : etre createur ET avoir au moins 2 joueurs
        'can_start'   => $is_creator && count($players) >= 2,
    ]);
}

function startGame() {
    $salon_id = $_POST['salon_id'] ?? '';

    $fp = fopen(SALONS_FILE, 'c+');
    if (!$fp) jsonResponse(['error' => 'Erreur serveur'], 500);
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $salons  = json_decode($content, true) ?: [];

    $salon_idx = null;
    foreach ($salons as $i => $s) {
        if ($s['id'] === $salon_id) { $salon_idx = $i; break; }
    }

    if ($salon_idx === null) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Salon introuvable'], 404);
    }

    $salon = $salons[$salon_idx];

    if (!in_array($_SESSION['user_id'], $salon['players'])) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Vous n\'êtes pas dans ce salon'], 403);
    }
    // On re-verifie cote serveur meme si le JS cache le bouton aux non-createurs
    if ($salon['creator_id'] !== $_SESSION['user_id']) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Seul le créateur peut lancer la partie'], 403);
    }
    if (count($salon['players']) < 2) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Il faut au moins 2 joueurs'], 400);
    }
    // Si quelqu'un a deja clique "Lancer" juste avant, on renvoie le game_id existant
    if ($salon['status'] === 'playing') {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['success' => true, 'game_id' => $salon['game_id']]);
    }

    $users   = readJSON(USERS_FILE);
    $players = [];
    foreach ($salon['players'] as $pid) {
        foreach ($users as $u) {
            if ($u['id'] === $pid) {
                $players[] = [
                    'user_id'   => $u['id'],
                    'username'  => $u['username'],
                    'avatar'    => $u['avatar'],
                    'score'     => 0,
                    'qualified' => false,
                    'eliminated'=> false,
                ];
                break;
            }
        }
    }

    // Si exactement 2 joueurs, on saute directement a la finale sans phase eliminatoire
    $phase = (count($players) === 2) ? 'finale' : 'eliminatoire';

    $q_file    = ($phase === 'finale') ? 'questions_finale.json' : 'questions_eliminatoire.json';
    $questions = readJSON(DATA_DIR . $q_file);
    $first_q   = pickQuestion($questions, []);

    $game_id = generateId();
    $game = [
        'id'                 => $game_id,
        'salon_id'           => $salon_id,
        'phase'              => $phase,
        'status'             => 'playing',
        'players'            => $players,
        'round'              => 1,
        'question_number'    => 1,
        'used_question_ids'  => [$first_q['id']],
        'current_question'   => buildQuestion($first_q, $phase),
        'winner_id'          => null,
    ];

    // On crée le fichier de partie avant de mettre a jour le salon
    // Comme ca si quelque chose plante entre les deux, le salon reste en waiting
    if (!is_dir(GAMES_DIR)) mkdir(GAMES_DIR, 0755, true);
    writeJSON(GAMES_DIR . $game_id . '.json', $game);

    $salons[$salon_idx]['status']  = 'playing';
    $salons[$salon_idx]['game_id'] = $game_id;

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($salons, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);

    jsonResponse(['success' => true, 'game_id' => $game_id]);
}
