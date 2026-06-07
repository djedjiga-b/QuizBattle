<?php
require_once 'helpers.php';
requireAuth();

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {
    case 'list':    listSalons();   break;
    case 'mine':    mineSalons();   break;
    case 'create':  createSalon();  break;
    case 'join':    joinSalon();    break;
    case 'leave':   leaveSalon();   break;
    case 'delete':  deleteSalon();  break;
    case 'restart': restartSalon(); break;
    default: jsonResponse(['error' => 'Action inconnue'], 400);
}

function formatSalon($salon, $users, $my_uid) {
    $creator_name   = '?';
    $creator_avatar = 'avatar1.svg';
    foreach ($users as $u) {
        if ($u['id'] === $salon['creator_id']) {
            $creator_name   = $u['username'];
            $creator_avatar = $u['avatar'];
            break;
        }
    }
    return [
        'id'             => $salon['id'],
        'name'           => $salon['name'],
        'player_count'   => count($salon['players']),
        'creator_id'     => $salon['creator_id'],
        'creator_name'   => $creator_name,
        'creator_avatar' => $creator_avatar,
        'is_mine'        => ($salon['creator_id'] === $my_uid),
    ];
}

function listSalons() {
    $salons = readJSON(SALONS_FILE);
    $users  = readJSON(USERS_FILE);
    $uid    = $_SESSION['user_id'];

    $result = [];
    foreach ($salons as $salon) {
        if ($salon['status'] !== 'waiting') continue;
        // On exclut ses propres salons de la liste publique, ils ont leur propre onglet
        if ($salon['creator_id'] === $uid) continue;

        $result[] = formatSalon($salon, $users, $uid);
    }

    jsonResponse($result);
}

function mineSalons() {
    $salons = readJSON(SALONS_FILE);
    $users  = readJSON(USERS_FILE);
    $uid    = $_SESSION['user_id'];

    $result = [];
    foreach ($salons as $salon) {
        if ($salon['status'] !== 'waiting') continue;
        if ($salon['creator_id'] !== $uid) continue;

        $result[] = formatSalon($salon, $users, $uid);
    }

    jsonResponse($result);
}

function createSalon() {
    $name = trim($_POST['name'] ?? '');

    if (empty($name) || strlen($name) > 30) {
        jsonResponse(['error' => 'Nom de salon invalide (1-30 caractères)'], 400);
    }

    $uid = $_SESSION['user_id'];

    // On ouvre avec 'c+' : cree le fichier s'il n'existe pas, sinon on lit+ecrit sans tronquer
    $fp = fopen(SALONS_FILE, 'c+');
    if (!$fp) jsonResponse(['error' => 'Erreur serveur'], 500);
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $salons  = json_decode($content, true) ?: [];

    // On retire l'utilisateur de tous ses autres salons en attente avant d'en creer un nouveau
    // Ca evite qu'il se retrouve dans plusieurs salons en meme temps
    foreach ($salons as &$s) {
        if ($s['status'] === 'waiting') {
            $key = array_search($uid, $s['players']);
            if ($key !== false) {
                array_splice($s['players'], $key, 1);
            }
        }
    }
    unset($s);

    $salon = [
        'id'         => generateId(),
        'name'       => $name,
        'creator_id' => $uid,
        'status'     => 'waiting',
        'players'    => [$uid],
        'game_id'    => null,
        'created_at' => time(),
    ];
    $salons[] = $salon;

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($salons, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);

    jsonResponse(['success' => true, 'salon_id' => $salon['id']]);
}

function leaveSalon() {
    $salon_id = $_POST['salon_id'] ?? '';
    $uid      = $_SESSION['user_id'];

    $fp = fopen(SALONS_FILE, 'c+');
    if (!$fp) jsonResponse(['error' => 'Erreur serveur'], 500);
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $salons  = json_decode($content, true) ?: [];

    foreach ($salons as &$salon) {
        if ($salon['id'] !== $salon_id) continue;
        // Si la partie est deja lancee, on ne touche plus a la liste des joueurs
        if ($salon['status'] !== 'waiting') break;

        $key = array_search($uid, $salon['players']);
        if ($key !== false) {
            array_splice($salon['players'], $key, 1);
        }
        break;
    }
    unset($salon);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($salons, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);

    jsonResponse(['success' => true]);
}

function deleteSalon() {
    $salon_id = $_POST['salon_id'] ?? '';
    $uid      = $_SESSION['user_id'];

    $fp = fopen(SALONS_FILE, 'c+');
    if (!$fp) jsonResponse(['error' => 'Erreur serveur'], 500);
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $salons  = json_decode($content, true) ?: [];

    $found = false;
    foreach ($salons as $i => $s) {
        if ($s['id'] !== $salon_id) continue;
        // Double verification cote serveur : on ne fait pas confiance qu'au JS
        if ($s['creator_id'] !== $uid) {
            flock($fp, LOCK_UN); fclose($fp);
            jsonResponse(['error' => 'Seul le créateur peut supprimer ce salon'], 403);
        }
        if ($s['status'] !== 'waiting') {
            flock($fp, LOCK_UN); fclose($fp);
            jsonResponse(['error' => 'Impossible de supprimer un salon en cours de partie'], 400);
        }
        array_splice($salons, $i, 1);
        $found = true;
        break;
    }

    if (!$found) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Salon introuvable'], 404);
    }

    $salons = array_values($salons);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($salons, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);

    jsonResponse(['success' => true]);
}

function joinSalon() {
    $salon_id = $_POST['salon_id'] ?? '';

    // Le flock ici est critique : deux joueurs peuvent cliquer "Rejoindre" en meme temps
    // Sans ca, ils pourraient tous les deux passer le check "< 4 joueurs" et se retrouver a 5
    $fp = fopen(SALONS_FILE, 'c+');
    if (!$fp) jsonResponse(['error' => 'Erreur serveur'], 500);
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $salons  = json_decode($content, true) ?: [];

    $found = false;
    foreach ($salons as &$salon) {
        if ($salon['id'] !== $salon_id) continue;

        if ($salon['status'] !== 'waiting') {
            flock($fp, LOCK_UN); fclose($fp);
            jsonResponse(['error' => 'Ce salon n\'est plus disponible'], 400);
        }
        if (count($salon['players']) >= 4) {
            flock($fp, LOCK_UN); fclose($fp);
            jsonResponse(['error' => 'Le salon est complet'], 400);
        }
        // Si le joueur est deja dans ce salon, on retourne succes sans le rajouter en double
        if (in_array($_SESSION['user_id'], $salon['players'])) {
            flock($fp, LOCK_UN); fclose($fp);
            jsonResponse(['success' => true, 'salon_id' => $salon_id]);
        }

        $salon['players'][] = $_SESSION['user_id'];
        $found = true;
        break;
    }
    unset($salon);

    if (!$found) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Salon introuvable'], 404);
    }

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($salons, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);

    jsonResponse(['success' => true, 'salon_id' => $salon_id]);
}

function restartSalon() {
    $salon_id = $_POST['salon_id'] ?? '';

    $fp = fopen(SALONS_FILE, 'c+');
    if (!$fp) jsonResponse(['error' => 'Erreur serveur'], 500);
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $salons  = json_decode($content, true) ?: [];

    // On remet le salon en waiting et on efface le game_id pour que le lobby reparte proprement
    foreach ($salons as &$salon) {
        if ($salon['id'] === $salon_id) {
            $salon['status']  = 'waiting';
            $salon['game_id'] = null;
            break;
        }
    }
    unset($salon);

    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($salons, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);

    jsonResponse(['success' => true]);
}
