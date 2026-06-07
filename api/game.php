<?php
require_once 'helpers.php';
requireAuth();

define('ELIM_DURATION',       20.0);
define('FINALE_DURATION',     30.0);
define('BUZZ_TIMEOUT',        10.0);
define('TRANSITION_DURATION',  3.0);
define('FINALE_QUARTER_SEC',   7.5);

$action = $_POST['action'] ?? $_GET['action'] ?? '';
switch ($action) {
    case 'state':  getState();  break;
    case 'buzz':   buzz();      break;
    case 'answer': answer();    break;
    default: jsonResponse(['error' => 'Action inconnue'], 400);
}

// Calcule le temps d'affichage total ecoule, en tenant compte des pauses pendant les buzz
function getTotalElapsed($q, $now) {
    if ($q['display_started_at'] !== null) {
        return $q['display_elapsed'] + ($now - $q['display_started_at']);
    }
    return (float)$q['display_elapsed'];
}

// En finale, on determine dans quel quart on est avec une simple division entiere sur le temps ecoule
function getCurrentQuarter($q, $now) {
    $elapsed = getTotalElapsed($q, $now);
    $quarter = (int)floor($elapsed / FINALE_QUARTER_SEC) + 1;
    return min(4, max(1, $quarter));
}

function canPlayerBuzz($game, $uid, $now) {
    $q = $game['current_question'];

    if ($q['status'] !== 'displaying') return false;

    $player = null;
    foreach ($game['players'] as $p) {
        if ($p['user_id'] === $uid) { $player = $p; break; }
    }
    if (!$player || $player['eliminated']) return false;

    if ($game['phase'] === 'eliminatoire') {
        // Un joueur qualifié ne buzze plus, et un joueur qui s'est planté ne peut pas re-buzzer
        if ($player['qualified']) return false;
        if (in_array($uid, $q['wrong_buzzers'])) return false;
        return true;
    }

    // En finale, chaque joueur a droit a un seul buzz par quart
    $quarter = getCurrentQuarter($q, $now);
    $already = isset($q['buzzed_quarters'][$uid]) ? $q['buzzed_quarters'][$uid] : [];
    return !in_array($quarter, $already);
}

// On memorise que ce joueur a utilise son buzz dans le quart courant
function markQuarterBuzz(&$q, $uid, $now) {
    $quarter = getCurrentQuarter($q, $now);
    if (!isset($q['buzzed_quarters'][$uid])) {
        $q['buzzed_quarters'][$uid] = [];
    }
    if (!in_array($quarter, $q['buzzed_quarters'][$uid])) {
        $q['buzzed_quarters'][$uid][] = $quarter;
    }
}

function computePoints($game, $q, $now) {
    if ($game['phase'] === 'finale') {
        $quarter = getCurrentQuarter($q, $now);
        // Plus on repond tot (petit quart), plus on gagne de points
        return 5 - $quarter;
    }
    // Eliminatoire : palier qui monte tous les 5 questions : q1-5 = 1pt, q6-10 = 2pts, etc.
    return (int)floor(($game['question_number'] - 1) / 5) + 1;
}

// advanceGame est appele a chaque requete "state", c'est comme ca que le jeu avance tout seul
// Il n'y a pas de cron ou de processus background : le serveur avance quand un client lui parle
function advanceGame(&$game) {
    if ($game['status'] === 'finished') return false;

    $q      = &$game['current_question'];
    $now    = microtime(true);
    $changed = false;
    $duration = ($game['phase'] === 'finale') ? FINALE_DURATION : ELIM_DURATION;

    // 1. Le joueur a buzze mais n'a pas repondu dans les 10s : on le met dans les mauvais buzzeurs
    if ($q['status'] === 'buzzed' && $q['buzzer_at'] !== null) {
        if ($now - $q['buzzer_at'] >= BUZZ_TIMEOUT) {
            $uid = $q['buzzer_user_id'];
            $q['wrong_buzzers'][] = $uid;

            if ($game['phase'] === 'finale') {
                markQuarterBuzz($q, $uid, $now);
            }

            // On repart l'affichage la ou il s'etait arrete quand le joueur a buzze
            $q['display_started_at'] = $now;
            $q['buzzer_user_id']     = null;
            $q['buzzer_at']          = null;
            $q['status']             = 'displaying';
            $changed = true;
        }
    }

    // 2. Le temps d'affichage de la question est ecoule : on passe en transition
    if ($q['status'] === 'displaying') {
        $elapsed = getTotalElapsed($q, $now);
        if ($elapsed >= $duration) {
            // On fige a exactement la duree max pour pas avoir de valeurs bizzares cote client
            $q['display_elapsed']    = $duration;
            $q['display_started_at'] = null;
            $q['status']             = 'transition';
            $q['transition_at']      = $now;
            $changed = true;
        }
    }

    // 3. Les 3s d'animation de transition sont terminees : on passe a la question suivante
    if ($q['status'] === 'transition' && $q['transition_at'] !== null) {
        if ($now - $q['transition_at'] >= TRANSITION_DURATION) {
            startNextQuestion($game);
            $changed = true;
        }
    }

    return $changed;
}

function startNextQuestion(&$game) {
    if ($game['phase'] === 'eliminatoire') {
        $active_idx  = -1;
        $active_count = 0;
        foreach ($game['players'] as $i => $p) {
            if (!$p['qualified'] && !$p['eliminated']) {
                $active_count++;
                $active_idx = $i;
            }
        }

        // S'il reste un seul joueur sans 12 pts, c'est lui qui est elimine
        if ($active_count <= 1) {
            if ($active_idx >= 0) {
                $game['players'][$active_idx]['eliminated'] = true;
            }

            $remaining = 0;
            foreach ($game['players'] as $p) {
                if (!$p['eliminated']) $remaining++;
            }

            // On remet les scores a zero pour la prochaine manche
            foreach ($game['players'] as &$p) {
                if (!$p['eliminated']) {
                    $p['score']     = 0;
                    $p['qualified'] = false;
                }
            }
            unset($p);

            $game['round']++;

            // S'il reste exactement 2 joueurs, on bascule en finale
            if ($remaining <= 2) {
                $game['phase'] = 'finale';
            }
        }
    } else {
        // En finale, on verifie si quelqu'un a deja atteint 12 points
        foreach ($game['players'] as $p) {
            if (!$p['eliminated'] && $p['score'] >= 12) {
                $game['winner_id'] = $p['user_id'];
                $game['status']    = 'finished';
                return;
            }
        }
    }

    if ($game['status'] === 'finished') return;

    $q_file    = ($game['phase'] === 'finale') ? 'questions_finale.json' : 'questions_eliminatoire.json';
    $questions = readJSON(DATA_DIR . $q_file);
    $next_q    = pickQuestion($questions, $game['used_question_ids']);

    $game['used_question_ids'][] = $next_q['id'];
    $game['question_number']++;
    $game['current_question'] = buildQuestion($next_q, $game['phase']);
}

function buildStateResponse($game, $my_uid) {
    $q   = $game['current_question'];
    $now = microtime(true);

    $duration        = ($game['phase'] === 'finale') ? FINALE_DURATION : ELIM_DURATION;
    // On plafonne à la durée max pour que le client ne calcule pas des valeurs au-dessus de 100%
    $display_elapsed = min(getTotalElapsed($q, $now), $duration);
    $is_buzzer       = ($q['buzzer_user_id'] === $my_uid && $q['status'] === 'buzzed');
    $can_buzz        = canPlayerBuzz($game, $my_uid, $now);

    $buzzer_username = null;
    foreach ($game['players'] as $p) {
        if ($p['user_id'] === $q['buzzer_user_id']) {
            $buzzer_username = $p['username'];
            break;
        }
    }

    $question_data = [
        'id'                  => $q['id'],
        'text'                => $q['text'],
        'word_count'          => $q['word_count'],
        'display_elapsed'     => $display_elapsed,
        'duration'            => $duration,
        'status'              => $q['status'],
        'buzzer_user_id'      => $q['buzzer_user_id'],
        'buzzer_username'     => $buzzer_username,
        'transition_at'       => $q['transition_at'],
        'transition_duration' => TRANSITION_DURATION,
    ];

    // La bonne réponse n'est JAMAIS envoyée au client, seulement les choix au buzzeur
    if ($is_buzzer) {
        $question_data['choices']      = $q['choices'];
        $question_data['buzz_at']      = $q['buzzer_at'];
        $question_data['buzz_timeout'] = BUZZ_TIMEOUT;
    }

    if ($game['phase'] === 'finale') {
        $quarter              = getCurrentQuarter($q, $now);
        $pts_map              = [1 => 4, 2 => 3, 3 => 2, 4 => 1];
        $question_data['current_quarter'] = $quarter;
        $question_data['quarter_points']  = $pts_map[$quarter];
    }

    $my_player = null;
    foreach ($game['players'] as $p) {
        if ($p['user_id'] === $my_uid) { $my_player = $p; break; }
    }

    // finalists contient uniquement les deux joueurs non-elimines, pour que le client trouve facilement l'adversaire
    $finalists = [];
    if ($game['phase'] === 'finale') {
        foreach ($game['players'] as $p) {
            if (!$p['eliminated']) $finalists[] = $p;
        }
    }

    // Un joueur éliminé qui reste en finale voit les deux finalistes en mode spectateur
    $is_spectator = ($game['phase'] === 'finale' && $my_player && $my_player['eliminated']);

    return [
        'salon_id'        => $game['salon_id'],
        'phase'           => $game['phase'],
        'status'          => $game['status'],
        'round'           => $game['round'],
        'question_number' => $game['question_number'],
        'my_player'       => $my_player,
        'can_buzz'        => $can_buzz,
        'is_spectator'    => $is_spectator,
        'finalists'       => $finalists,
        'players'         => $game['players'],
        'question'        => $question_data,
        'winner_id'       => $game['winner_id'],
        'server_time'     => $now,
    ];
}

function openGame($game_id, &$fp) {
    $file = GAMES_DIR . basename($game_id) . '.json';
    if (!file_exists($file)) return null;

    $fp      = fopen($file, 'c+');
    if (!$fp) return null;
    flock($fp, LOCK_EX);

    $content = stream_get_contents($fp);
    $game    = json_decode($content, true);
    if (!$game) {
        flock($fp, LOCK_UN); fclose($fp); $fp = null;
        return null;
    }
    return $game;
}

function saveGame($fp, $game) {
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode($game, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    flock($fp, LOCK_UN);
    fclose($fp);
}

function getState() {
    $game_id = $_GET['game_id'] ?? '';
    $fp      = null;
    $game    = openGame($game_id, $fp);

    if (!$game) {
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        jsonResponse(['error' => 'Partie introuvable'], 404);
    }

    $changed = advanceGame($game);
    // On n'ecrit dans le fichier que si advanceGame a effectivement change quelque chose
    if ($changed) saveGame($fp, $game);
    else { flock($fp, LOCK_UN); fclose($fp); }

    jsonResponse(buildStateResponse($game, $_SESSION['user_id']));
}

function buzz() {
    $game_id = $_POST['game_id'] ?? '';
    $fp      = null;
    $game    = openGame($game_id, $fp);

    if (!$game) {
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        jsonResponse(['error' => 'Partie introuvable'], 404);
    }

    // On avance le jeu avant de traiter le buzz pour gerer les timeouts eventuels
    advanceGame($game);

    $q   = &$game['current_question'];
    $uid = $_SESSION['user_id'];
    $now = microtime(true);

    if ($q['status'] !== 'displaying') {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Buzz non autorisé', 'status' => $q['status']], 400);
    }

    if (!canPlayerBuzz($game, $uid, $now)) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Vous ne pouvez pas buzzer maintenant'], 400);
    }

    // On fige le timer d'affichage au moment exact du buzz : les mots s'arretent de se reveler
    $q['display_elapsed']    += ($now - $q['display_started_at']);
    $q['display_started_at']  = null;
    $q['buzzer_user_id']      = $uid;
    $q['buzzer_at']           = $now;
    $q['status']              = 'buzzed';

    saveGame($fp, $game);

    jsonResponse([
        'success' => true,
        'choices' => $q['choices'],
        'buzz_at' => $now,
        'timeout' => BUZZ_TIMEOUT,
    ]);
}

function answer() {
    $game_id = $_POST['game_id'] ?? '';
    $choice  = intval($_POST['choice'] ?? -1);
    $fp      = null;
    $game    = openGame($game_id, $fp);

    if (!$game) {
        if ($fp) { flock($fp, LOCK_UN); fclose($fp); }
        jsonResponse(['error' => 'Partie introuvable'], 404);
    }

    $q   = &$game['current_question'];
    $uid = $_SESSION['user_id'];
    $now = microtime(true);

    if ($q['status'] !== 'buzzed') {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Pas en attente de réponse'], 400);
    }
    if ($q['buzzer_user_id'] !== $uid) {
        flock($fp, LOCK_UN); fclose($fp);
        jsonResponse(['error' => 'Vous n\'avez pas la main'], 400);
    }

    $correct = ($choice === $q['answer']);
    $points  = 0;

    if ($correct) {
        $points = computePoints($game, $q, $now);

        foreach ($game['players'] as &$p) {
            if ($p['user_id'] === $uid) {
                $p['score'] += $points;
                // En eliminatoire, 12 pts = qualification immediate pour la manche suivante
                if ($game['phase'] === 'eliminatoire' && $p['score'] >= 12) {
                    $p['qualified'] = true;
                }
                break;
            }
        }
        unset($p);

        $q['status']        = 'transition';
        $q['transition_at'] = $now;
        $q['buzzer_user_id'] = null;
        $q['buzzer_at']      = null;

        // On verifie la victoire tout de suite apres avoir mis a jour le score
        if ($game['phase'] === 'finale') {
            foreach ($game['players'] as $p) {
                if ($p['user_id'] === $uid && $p['score'] >= 12) {
                    $game['winner_id'] = $uid;
                    $game['status']    = 'finished';
                    break;
                }
            }
        }

    } else {
        $q['wrong_buzzers'][] = $uid;

        if ($game['phase'] === 'finale') {
            markQuarterBuzz($q, $uid, $now);
        }

        // Mauvaise reponse : on relance l'affichage a partir de la ou on s'etait arrete
        $q['display_started_at'] = $now;
        $q['buzzer_user_id']     = null;
        $q['buzzer_at']          = null;
        $q['status']             = 'displaying';
    }

    saveGame($fp, $game);

    jsonResponse(['success' => true, 'correct' => $correct, 'points' => $points]);
}
