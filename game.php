<?php
require_once 'api/helpers.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$game_id = $_GET['game_id'] ?? '';
if (empty($game_id)) {
    header('Location: salons.php');
    exit;
}

$game_file = DATA_DIR . 'games/' . basename($game_id) . '.json';
if (!file_exists($game_file)) {
    header('Location: salons.php');
    exit;
}
$game = readJSON($game_file);
$in_game = false;
foreach ($game['players'] as $p) {
    if ($p['user_id'] === $_SESSION['user_id']) { $in_game = true; break; }
}
if (!$in_game) {
    header('Location: salons.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Battle - En jeu</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .quit-btn {
            position: fixed;
            top: 12px;
            right: 16px;
            z-index: 300;
            padding: 7px 14px;
            font-size: 12px;
            opacity: 0.6;
            transition: opacity 0.2s;
        }
        .quit-btn:hover { opacity: 1; }

        #quit-modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.65);
            z-index: 400;
            align-items: center;
            justify-content: center;
        }
        #quit-modal-overlay.active { display: flex; }
        #quit-modal {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 14px;
            padding: 28px 32px;
            max-width: 360px;
            width: 100%;
            text-align: center;
        }
        #quit-modal h3 { font-size: 18px; margin-bottom: 8px; }
        #quit-modal p  { color: var(--text-muted); font-size: 14px; margin-bottom: 22px; }
        #quit-modal .modal-actions { display: flex; gap: 10px; justify-content: center; }
        #quit-modal .modal-actions .btn { flex: 1; }
    </style>
</head>
<body class="game-page">

<!-- Bouton quitter (toujours visible) -->
<button class="btn btn-danger quit-btn" id="btn-quit">Quitter</button>

<!-- Modal de confirmation -->
<div id="quit-modal-overlay">
    <div id="quit-modal">
        <h3>Quitter la partie ?</h3>
        <p>Vous serez redirigé vers les salons. Les autres joueurs continueront sans vous.</p>
        <div class="modal-actions">
            <button class="btn btn-outline" id="btn-quit-cancel">Annuler</button>
            <button class="btn btn-danger" id="btn-quit-confirm">Quitter</button>
        </div>
    </div>
</div>

<!-- Chargement -->
<div id="loading-screen">Chargement...</div>

<!--  PHASE ÉLIMINATOIRE  -->
<div id="elim-layout" class="hidden">

    <!-- Barre d'infos (manche, question, points) -->
    <div class="elim-topbar" id="elim-topbar">
        <div class="tb-item">Manche <strong id="tb-round">1</strong></div>
        <div class="tb-item">Question <strong id="tb-qnum">1</strong></div>
        <div class="tb-item"><span class="tb-points" id="tb-points">1 pt</span> par bonne réponse</div>
    </div>

    <!-- Autres joueurs -->
    <div class="elim-others" id="elim-others"></div>

    <!-- Zone centrale : question -->
    <div class="elim-center">
        <div id="elim-question-area"></div>
    </div>

    <!-- Ma carte -->
    <div class="elim-my-card">
        <div class="elim-my-avatar">
            <img id="elim-my-avatar-img" src="assets/avatars/avatar1.svg" alt="">
        </div>
        <div class="elim-my-info">
            <div class="my-name" id="elim-my-name">—</div>
            <div class="my-score" id="elim-my-score">0</div>
            <div class="score-label">points</div>
        </div>
        <div id="elim-my-status"></div>
        <div class="buzz-area">
            <button id="btn-buzz-elim" class="btn-buzz" disabled>BUZZ!</button>
        </div>
    </div>
</div>

<!--  PHASE FINALE  -->
<div id="finale-layout" class="hidden">

    <!-- Joueur gauche (moi) -->
    <div id="finale-left" class="finale-player is-me"></div>

    <!-- Centre : jauge + question + buzzer -->
    <div class="finale-center">
        <div class="finale-top">
            <!-- Jauge verticale -->
            <div class="gauge-wrap">
                <div class="gauge-quarter gq1 future" id="gq1">
                    <div class="gauge-fill" style="height:0%"></div>
                    <span>4</span>
                </div>
                <div class="gauge-quarter gq2 future" id="gq2">
                    <div class="gauge-fill" style="height:0%"></div>
                    <span>3</span>
                </div>
                <div class="gauge-quarter gq3 future" id="gq3">
                    <div class="gauge-fill" style="height:0%"></div>
                    <span>2</span>
                </div>
                <div class="gauge-quarter gq4 future" id="gq4">
                    <div class="gauge-fill" style="height:0%"></div>
                    <span>1</span>
                </div>
            </div>
            <!-- Texte de la question -->
            <div class="finale-question-wrap">
                <div id="finale-question-text" class="finale-question-text"></div>
            </div>
        </div>

        <!-- Bas : indicateur + bouton buzz -->
        <div class="finale-bottom">
            <div id="finale-buzz-msg"></div>
            <div id="finale-action-area">
                <button id="btn-buzz-finale" class="btn-buzz" disabled>BUZZ!</button>
            </div>
        </div>
    </div>

    <!-- Joueur droit (adversaire) -->
    <div id="finale-right" class="finale-player opponent"></div>
</div>

<!--  VICTOIRE  -->
<div id="victory-screen" class="hidden"></div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    var GAME_ID    = '<?= htmlspecialchars($game_id) ?>';
    var MY_USER_ID = '<?= htmlspecialchars($_SESSION['user_id']) ?>';
</script>
<script src="assets/js/game.js"></script>
</body>
</html>
