<?php
require_once 'api/helpers.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$salon_id = $_GET['salon_id'] ?? '';
if (empty($salon_id)) {
    header('Location: salons.php');
    exit;
}

// Vérifier que le joueur est bien dans ce salon
$salons  = readJSON(SALONS_FILE);
$in_salon = false;
foreach ($salons as $s) {
    if ($s['id'] === $salon_id && in_array($_SESSION['user_id'], $s['players'])) {
        $in_salon = true;
        break;
    }
}
if (!$in_salon) {
    header('Location: salons.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Battle Lobby</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .lobby-page { min-height: 100vh; display: flex; flex-direction: column; }

        .lobby-header {
            padding: 16px 32px;
            background: var(--bg-card);
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .lobby-header .logo { font-size: 20px; font-weight: 800; }
        .lobby-header .logo span.quiz   { color: var(--yellow); }
        .lobby-header .logo span.battle { color: var(--blue-light); }

        .lobby-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .lobby-box {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 40px 44px;
            width: 100%;
            max-width: 640px;
            text-align: center;
        }

        .lobby-box h2 {
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-muted);
            margin-bottom: 6px;
        }
        .lobby-salon-name {
            font-size: 28px;
            font-weight: 800;
            color: var(--yellow);
            margin-bottom: 32px;
        }

        .players-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
            margin-bottom: 28px;
        }
        .player-slot {
            background: var(--bg-dark);
            border: 1.5px solid var(--border);
            border-radius: var(--radius);
            padding: 20px 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 8px;
            min-height: 120px;
            justify-content: center;
        }
        .player-slot.filled { border-color: var(--blue); }
        .player-slot img {
            width: 54px; height: 54px;
            border-radius: 50%;
            border: 2px solid var(--border);
        }
        .player-slot .p-name { font-weight: 700; font-size: 15px; }
        .player-slot .you-badge {
            font-size: 10px;
            background: var(--yellow);
            color: #0d1117;
            padding: 2px 9px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .player-slot .waiting-text { color: var(--text-muted); font-size: 13px; }

        .lobby-status {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 16px;
        }
        .lobby-status strong { color: var(--text); }

        #btn-start:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }
        #btn-start:disabled:hover { background: var(--yellow); }
    </style>
</head>
<body class="lobby-page">

<header class="lobby-header">
    <div class="logo">
        <span class="quiz">Quiz</span> <span class="battle">Battle</span>
    </div>
    <button id="btn-leave-lobby" class="btn btn-danger" style="padding:7px 14px; font-size:13px;">
        Quitter le salon
    </button>
</header>

<div class="lobby-main">
    <div class="lobby-box">
        <h2>Salon</h2>
        <div class="lobby-salon-name" id="salon-name">Chargement...</div>

        <div class="players-grid" id="players-grid">
            <!-- Rempli par JS -->
        </div>

        <div class="lobby-status" id="lobby-status">
            En attente de joueurs...
        </div>

        <button class="btn btn-primary" id="btn-start" disabled>
            Lancer la partie
        </button>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script>
    var SALON_ID = '<?= htmlspecialchars($salon_id) ?>';
    var MY_USER_ID = '<?= htmlspecialchars($_SESSION['user_id']) ?>';
</script>
<script src="assets/js/lobby.js"></script>
</body>
</html>
