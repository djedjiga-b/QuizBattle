$(document).ready(function () {

    var POLL_MS = 400;
    var TICK_MS = 80;

    var gameState       = null;
    var currentPhase    = null;
    var lastQuestionId  = null;
    var lastPollAt      = Date.now() / 1000;

    // isBuzzing : on a envoye la requete buzz mais on n'a pas encore la reponse du serveur
    var isBuzzing       = false;
    var buzzStartedAt   = null;
    // answered : on a deja soumis une reponse pour cette question (reset si mauvaise reponse)
    var answered        = false;
    var lastResult      = null;

    var pollTimer       = null;
    var tickTimer       = null;

    // On lance les deux boucles : poll pour la verite serveur, tick pour les animations fluides
    pollTimer = setInterval(poll, POLL_MS);
    tickTimer = setInterval(tick, TICK_MS);
    poll();

    function poll() {
        $.get('api/game.php', { action: 'state', game_id: GAME_ID })
            .done(function (data) {
                lastPollAt = Date.now() / 1000;
                onState(data);
            });
    }

    function onState(data) {
        // On detecte une nouvelle question en comparant les IDs, pas les numeros
        var newQuestion = data.question && data.question.id !== lastQuestionId;

        gameState = data;

        if (data.status === 'finished') {
            stopAll();
            showVictory(data);
            return;
        }

        if (data.phase !== currentPhase) {
            currentPhase = data.phase;
            showLayout(data.phase, data);
        }

        if (newQuestion) {
            lastQuestionId = data.question.id;
            // On remet tout a zero pour la nouvelle question
            isBuzzing      = false;
            answered       = false;
            buzzStartedAt  = null;
            lastResult     = null;
            rebuildQuestionArea(data);
        }

        if (data.phase === 'eliminatoire') {
            updateElim(data);
        } else {
            updateFinale(data);
        }
    }

    function showLayout(phase, data) {
        $('#loading-screen').addClass('hidden');
        $('#elim-layout').addClass('hidden');
        $('#finale-layout').addClass('hidden');
        $('#victory-screen').addClass('hidden');

        if (phase === 'eliminatoire') {
            $('#elim-layout').removeClass('hidden');
            var me = data.my_player;
            if (me) {
                $('#elim-my-avatar-img').attr('src', 'assets/avatars/' + esc(me.avatar));
                $('#elim-my-name').text(me.username);
            }
        } else {
            $('#finale-layout').removeClass('hidden');
        }
    }

    // On pre-injecte tous les mots masques dans le DOM pour que la phrase occupe son espace final
    // Si on les ajoutait un a un, le texte se deplace a chaque nouveau mot
    function buildWordSpans(text) {
        var words = text.split(' ');
        var html = '';
        $.each(words, function (i, w) {
            html += '<span class="q-word q-word-hidden" data-wi="' + i + '">' + esc(w) + '</span> ';
        });
        return html;
    }

    function rebuildQuestionArea(data) {
        if (data.phase === 'eliminatoire') {
            var pts = getElimPoints(data.question_number);
            $('#elim-question-area').html(
                '<div id="question-text-elim" class="question-text">' + buildWordSpans(data.question.text) + '</div>' +
                '<div class="question-meta">' +
                '  <span class="q-number">Question ' + data.question_number + '</span>' +
                '  <span class="q-points-badge">+' + pts + ' pt' + (pts > 1 ? 's' : '') + '</span>' +
                '</div>' +
                '<div id="elim-buzz-msg"></div>' +
                '<div id="elim-choices-wrap" class="hidden"></div>' +
                '<div id="elim-transition-wrap" class="hidden"></div>'
            );
        } else {
            $('#finale-question-text').html(buildWordSpans(data.question.text));
            $('#finale-buzz-msg').html('');
            $('#finale-action-area').html(
                '<button id="btn-buzz-finale" class="btn-buzz" disabled>BUZZ!</button>'
            );
            $('#btn-buzz-finale').off('click').on('click', function () { doBuzz(); });
        }
    }

    function updateElim(data) {
        var q  = data.question;
        var me = data.my_player;

        var pts = getElimPoints(data.question_number);
        $('#tb-round').text(data.round);
        $('#tb-qnum').text(data.question_number);
        $('#tb-points').text(pts + ' pt' + (pts > 1 ? 's' : ''));

        $('#elim-my-score').text(me.score);
        var badge = '';
        if (me.qualified)  badge = '<span class="status-badge qualified">Qualifié ✓</span>';
        if (me.eliminated) badge = '<span class="status-badge eliminated">Éliminé</span>';
        $('#elim-my-status').html(badge);

        var othersHtml = '';
        $.each(data.players, function (i, p) {
            if (p.user_id === MY_USER_ID) return;
            var cls = '';
            if (p.qualified)  cls = 'qualified';
            if (p.eliminated) cls = 'eliminated';
            if (q.buzzer_user_id === p.user_id && q.status === 'buzzed') cls += ' buzzing';

            othersHtml += '<div class="elim-player-mini ' + cls + '">';
            othersHtml += '<img src="assets/avatars/' + esc(p.avatar) + '" alt="">';
            othersHtml += '<div>';
            othersHtml += '<div class="pm-name">' + esc(p.username) + '</div>';
            othersHtml += '<div class="pm-score">' + p.score + '<small> pts</small></div>';
            if (p.qualified)  othersHtml += '<span class="status-badge qualified"  style="margin-top:3px; display:block; font-size:9px;">Qualifié</span>';
            if (p.eliminated) othersHtml += '<span class="status-badge eliminated" style="margin-top:3px; display:block; font-size:9px;">Éliminé</span>';
            othersHtml += '</div>';
            othersHtml += '</div>';
        });
        $('#elim-others').html(othersHtml);

        if (q.status === 'transition') {
            showElimTransition();
            $('#btn-buzz-elim').prop('disabled', true);

        } else if (q.status === 'buzzed' && q.choices) {
            // C'est nous qui avons la main : on affiche les choix si pas encore fait
            if ($('#elim-choices-wrap .choices-panel').length === 0) {
                buildChoicesPanel($('#elim-choices-wrap'), q.choices);
            }
            $('#elim-choices-wrap').removeClass('hidden');
            $('#elim-buzz-msg').html('');
            $('#elim-transition-wrap').addClass('hidden');
            $('#btn-buzz-elim').prop('disabled', true);

        } else if (q.status === 'buzzed') {
            // Quelqu'un d'autre a buzze : on affiche son nom
            $('#elim-buzz-msg').html(
                '<div class="buzz-indicator">🎯 ' + esc(q.buzzer_username) + ' répond...</div>'
            );
            $('#elim-choices-wrap').addClass('hidden');
            $('#elim-transition-wrap').addClass('hidden');
            $('#btn-buzz-elim').prop('disabled', true);

        } else {
            $('#elim-buzz-msg').html('');
            $('#elim-choices-wrap').addClass('hidden');
            $('#elim-transition-wrap').addClass('hidden');

            if (data.can_buzz && !isBuzzing && !me.qualified && !me.eliminated) {
                $('#btn-buzz-elim').prop('disabled', false);
            } else {
                $('#btn-buzz-elim').prop('disabled', true);
            }
        }
    }

    function showElimTransition() {
        var $wrap = $('#elim-transition-wrap');
        if ($wrap.find('.transition-box').length > 0) return;

        var icon  = '⏭️';
        var label = 'Prochaine question...';
        if (lastResult) {
            if (lastResult.correct) {
                icon  = '✅';
                label = 'Bonne réponse ! +' + lastResult.points + ' pt' + (lastResult.points > 1 ? 's' : '');
            } else {
                icon  = '❌';
                label = 'Mauvaise réponse...';
            }
        }

        $wrap.html(
            '<div class="transition-box">' +
            '  <div class="transition-icon">' + icon + '</div>' +
            '  <div class="transition-label">' + label + '</div>' +
            '  <div class="transition-bar"><div class="transition-bar-inner"></div></div>' +
            '</div>'
        ).removeClass('hidden');

        $('#elim-choices-wrap').addClass('hidden');
        $('#elim-buzz-msg').html('');
    }

    function updateFinale(data) {
        // On route vers la bonne vue selon que le joueur est finaliste ou spectateur
        if (data.is_spectator) {
            updateFinaleSpectator(data);
        } else {
            updateFinalePlayer(data);
        }
    }

    function updateFinalePlayer(data) {
        var q = data.question;

        var me    = data.my_player;
        // On cherche l'adversaire dans finalists[], qui ne contient que les non-elimines
        var other = null;
        $.each(data.finalists, function (i, p) {
            if (p.user_id !== MY_USER_ID) other = p;
        });
        if (!me || !other) return;

        $('#finale-left').removeClass('spectator-finalist left right').addClass('is-me');
        $('#finale-right').removeClass('spectator-finalist left right').addClass('opponent');
        renderFinaleCard('#finale-left', me, true);
        renderFinaleCard('#finale-right', other, false);

        updateGauge(q, data);

        if (q.status === 'transition') {
            showFinaleTransition();
            $('#btn-buzz-finale').prop('disabled', true);

        } else if (q.status === 'buzzed' && q.choices) {
            if ($('#finale-action-area .choices-panel').length === 0) {
                buildChoicesPanel($('#finale-action-area'), q.choices);
            }
            $('#finale-buzz-msg').html('');
            $('#btn-buzz-finale').prop('disabled', true);

        } else if (q.status === 'buzzed') {
            $('#finale-buzz-msg').html(
                '<div class="buzz-indicator">🎯 ' + esc(q.buzzer_username) + ' répond...</div>'
            );
            $('#btn-buzz-finale').prop('disabled', true);

        } else {
            $('#finale-buzz-msg').html('');
            if ($('#btn-buzz-finale').length === 0) {
                $('#finale-action-area').html(
                    '<button id="btn-buzz-finale" class="btn-buzz" disabled>BUZZ!</button>'
                );
                $('#btn-buzz-finale').off('click').on('click', function () { doBuzz(); });
            }
            if (data.can_buzz && !isBuzzing) {
                $('#btn-buzz-finale').prop('disabled', false);
            } else {
                $('#btn-buzz-finale').prop('disabled', true);
            }
        }
    }

    function updateFinaleSpectator(data) {
        var q = data.question;

        var f0 = data.finalists[0] || null;
        var f1 = data.finalists[1] || null;
        if (!f0 || !f1) return;

        $('#finale-left').removeClass('is-me opponent').addClass('spectator-finalist left');
        $('#finale-right').removeClass('is-me opponent').addClass('spectator-finalist right');
        renderFinaleCard('#finale-left', f0, false);
        renderFinaleCard('#finale-right', f1, false);

        updateGauge(q, data);

        if (q.status === 'transition') {
            showFinaleTransition();
        } else if (q.status === 'buzzed') {
            $('#finale-buzz-msg').html(
                '<div class="buzz-indicator">🎯 ' + esc(q.buzzer_username) + ' répond...</div>'
            );
            $('#finale-action-area').html(
                '<div class="spectator-banner">👁 Mode spectateur</div>'
            );
        } else {
            $('#finale-buzz-msg').html('');
            $('#finale-action-area').html(
                '<div class="spectator-banner">👁 Mode spectateur</div>'
            );
        }
    }

    function renderFinaleCard(selector, player, isMe) {
        var html = '';
        html += '<img src="assets/avatars/' + esc(player.avatar) + '" alt="">';
        html += '<div class="fp-name">' + esc(player.username) + '</div>';
        if (isMe) html += '<span class="you-tag">Vous</span>';
        html += '<div class="fp-score">' + player.score + '</div>';
        html += '<div class="fp-label">points</div>';
        $(selector).html(html);
    }

    function showFinaleTransition() {
        if ($('#finale-action-area .transition-box').length > 0) return;

        var icon  = '⏭️';
        var label = 'Prochaine question...';
        if (lastResult) {
            if (lastResult.correct) {
                icon  = '✅';
                label = 'Bonne réponse ! +' + lastResult.points + ' pt' + (lastResult.points > 1 ? 's' : '');
            } else {
                icon  = '❌';
                label = 'Mauvaise réponse...';
            }
        }

        $('#finale-action-area').html(
            '<div class="transition-box">' +
            '  <div class="transition-icon">' + icon + '</div>' +
            '  <div class="transition-label">' + label + '</div>' +
            '  <div class="transition-bar"><div class="transition-bar-inner"></div></div>' +
            '</div>'
        );
        $('#finale-buzz-msg').html('');
    }

    function updateGauge(q, data) {
        var quarter = q.current_quarter || 1;

        for (var i = 1; i <= 4; i++) {
            var $el = $('#gq' + i);
            $el.removeClass('past current future');
            if (i < quarter) {
                $el.addClass('past');
                $el.find('.gauge-fill').css('height', '0%');
            } else if (i === quarter) {
                $el.addClass('current');
                var elapsed = getElapsedEstimate(q);
                var quarterStart = (quarter - 1) * 7.5;
                // progressInQuarter va de 0 a 1 dans le quart courant
                var progressInQuarter = (elapsed - quarterStart) / 7.5;
                progressInQuarter = Math.max(0, Math.min(1, progressInQuarter));
                // La hauteur represente le temps ECOULE donc la jauge se "remplit" de haut en bas
                $el.find('.gauge-fill').css('height', Math.round(progressInQuarter * 100) + '%');
            } else {
                $el.addClass('future');
                $el.find('.gauge-fill').css('height', '0%');
            }
        }

        if (q.status === 'transition') {
            $('.gauge-quarter').removeClass('current future').addClass('past');
            $('.gauge-fill').css('height', '0%');
        }
    }

    function tick() {
        if (!gameState || !gameState.question) return;
        var q = gameState.question;

        if (q.status === 'displaying' || q.status === 'buzzed') {
            var elapsed = getElapsedEstimate(q);
            var words   = q.text.split(' ');
            var n       = Math.max(1, Math.ceil((elapsed / q.duration) * words.length));
            n           = Math.min(n, words.length);

            var $container = (currentPhase === 'finale')
                ? $('#finale-question-text')
                : $('#question-text-elim');

            // On retire la classe hidden sur les N premiers mots pour les reveler progressivement
            $container.find('.q-word').each(function () {
                if (parseInt($(this).data('wi')) < n) {
                    $(this).removeClass('q-word-hidden');
                }
            });
        }

        // En transition, on revele tous les mots d'un coup
        if (q.status === 'transition') {
            $('.q-word').removeClass('q-word-hidden');
        }

        if (currentPhase === 'finale' && q.status !== 'transition') {
            updateGauge(q, gameState);
        }

        if (buzzStartedAt !== null && q.status === 'buzzed') {
            var remaining = 10 - (Date.now() / 1000 - buzzStartedAt);
            remaining = Math.max(0, remaining);
            $('#buzz-countdown').text(Math.ceil(remaining));
        }
    }

    // Quand la question est en pause (buzzed), on utilise la valeur figee du serveur
    // Quand elle tourne, on interpole entre deux polls pour avoir une animation fluide
    function getElapsedEstimate(q) {
        if (q.status === 'buzzed') {
            return q.display_elapsed;
        }
        var elapsed = q.display_elapsed + (Date.now() / 1000 - lastPollAt);
        return Math.min(elapsed, q.duration);
    }

    $('#btn-buzz-elim').on('click', function () { doBuzz(); });

    function doBuzz() {
        // isBuzzing bloque le double-clic pendant que la requete est en vol
        if (isBuzzing || answered) return;
        isBuzzing = true;
        $('#btn-buzz-elim, #btn-buzz-finale').prop('disabled', true);

        $.post('api/game.php', { action: 'buzz', game_id: GAME_ID })
            .done(function (res) {
                if (res.success) {
                    buzzStartedAt = Date.now() / 1000;
                    // On affiche les choix immediatement sans attendre le prochain poll
                    showChoicesImmediate(res.choices);
                } else {
                    isBuzzing = false;
                }
            })
            .fail(function () {
                isBuzzing = false;
            });
    }

    function showChoicesImmediate(choices) {
        var $target = (currentPhase === 'finale')
            ? $('#finale-action-area')
            : $('#elim-choices-wrap');

        buildChoicesPanel($target, choices);

        if (currentPhase === 'eliminatoire') {
            $target.removeClass('hidden');
            $('#elim-buzz-msg').html('');
        }
    }

    function buildChoicesPanel($container, choices) {
        var html = '<div class="choices-panel">';
        html += '<div class="choices-countdown">Répondez en <span class="cd-num" id="buzz-countdown">5</span>s</div>';
        html += '<div class="choices-grid">';
        $.each(choices, function (i, choice) {
            html += '<button class="choice-btn" data-index="' + i + '">' + esc(choice) + '</button>';
        });
        html += '</div></div>';
        $container.html(html);

        $container.find('.choice-btn').on('click', function () {
            if (answered) return;
            answered = true;
            doAnswer(parseInt($(this).data('index')));
        });
    }

    function doAnswer(choiceIdx) {
        $('.choice-btn').prop('disabled', true);

        $.post('api/game.php', { action: 'answer', game_id: GAME_ID, choice: choiceIdx })
            .done(function (res) {
                lastResult = { correct: res.correct, points: res.points };

                $('.choice-btn').each(function () {
                    if (parseInt($(this).data('index')) === choiceIdx) {
                        $(this).addClass(res.correct ? 'correct' : 'wrong');
                    }
                });

                if (res.correct && res.points > 0) {
                    showPointsFlash('+' + res.points + ' pt' + (res.points > 1 ? 's' : ''));
                }

                buzzStartedAt = null;
                isBuzzing     = false;
                // Si la reponse est fausse, on remet answered a false pour pouvoir buzzer au prochain quart
                if (!res.correct) {
                    answered = false;
                }
            })
            .fail(function () {
                answered = false;
                $('.choice-btn').prop('disabled', false);
            });
    }

    function showVictory(data) {
        $('#loading-screen, #elim-layout, #finale-layout').addClass('hidden');

        var winner = null;
        $.each(data.players, function (i, p) {
            if (p.user_id === data.winner_id) { winner = p; }
        });

        var isMe = (data.winner_id === MY_USER_ID);

        var html = '';
        html += '<div class="victory-crown">' + (isMe ? '🏆' : '😢') + '</div>';
        html += '<h1>' + (isMe ? 'Félicitations !' : 'Bonne partie !') + '</h1>';

        if (winner) {
            html += '<img class="victory-avatar" src="assets/avatars/' + esc(winner.avatar) + '" alt="">';
            html += '<div class="victory-winner-name">' + esc(winner.username) + ' remporte la partie !</div>';
        }

        html += '<div class="victory-score-list">';
        $.each(data.players, function (i, p) {
            html += '<div class="victory-score-item">';
            html += '<img src="assets/avatars/' + esc(p.avatar) + '" alt="">';
            html += '<div class="vs-name">' + esc(p.username) + '</div>';
            html += '<div class="vs-pts">' + p.score + ' pts</div>';
            html += '</div>';
        });
        html += '</div>';

        html += '<div class="victory-actions">';
        if (data.salon_id) {
            html += '<button class="btn btn-secondary" id="btn-replay">Rejouer</button>';
        }
        html += '<a href="salons.php" class="btn btn-outline">Quitter</a>';
        html += '</div>';

        $('#victory-screen').removeClass('hidden').html(html);

        $('#btn-replay').on('click', function () {
            $(this).prop('disabled', true).text('...');
            // On remet le salon en "waiting" puis on retourne au lobby
            $.post('api/salons.php', { action: 'restart', salon_id: data.salon_id })
                .always(function () {
                    window.location.href = 'lobby.php?salon_id=' + data.salon_id;
                });
        });
    }

    // Formule paliers : floor((qNum - 1) / 5) + 1 donne 1 pour q1-5, 2 pour q6-10, etc.
    function getElimPoints(qNumber) {
        return Math.floor((qNumber - 1) / 5) + 1;
    }

    function showPointsFlash(text) {
        var $el = $('<div class="points-flash">' + esc(text) + '</div>');
        $('body').append($el);
        setTimeout(function () { $el.remove(); }, 1400);
    }

    function stopAll() {
        clearInterval(pollTimer);
        clearInterval(tickTimer);
    }

    // escHtml via jQuery : on cree un noeud texte et on lit le HTML, ca echappe automatiquement
    function esc(str) {
        return $('<div>').text(String(str)).html();
    }

    $('#btn-quit').on('click', function () {
        $('#quit-modal-overlay').addClass('active');
    });

    $('#btn-quit-cancel').on('click', function () {
        $('#quit-modal-overlay').removeClass('active');
    });

    $('#quit-modal-overlay').on('click', function (e) {
        if ($(e.target).is('#quit-modal-overlay')) {
            $('#quit-modal-overlay').removeClass('active');
        }
    });

    $('#btn-quit-confirm').on('click', function () {
        stopAll();
        window.location.href = 'salons.php';
    });

});
