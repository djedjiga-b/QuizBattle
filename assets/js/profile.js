$(document).ready(function () {

    var avatars = [
        'avatar1.svg', 'avatar2.svg', 'avatar3.svg', 'avatar4.svg',
        'avatar5.svg', 'avatar6.svg', 'avatar7.svg', 'avatar8.svg'
    ];

    // On garde la valeur de l'avatar actuellement sauvegarde pour pouvoir la comparer plus tard
    var currentAvatar = $('#selected-avatar-profile').val();

    var html = '';
    $.each(avatars, function (i, av) {
        var sel = (av === currentAvatar) ? ' selected' : '';
        html += '<div class="avatar-option-profile' + sel + '" data-avatar="' + av + '">';
        html += '<img src="assets/avatars/' + av + '" alt="Avatar ' + (i + 1) + '">';
        html += '</div>';
    });
    $('#avatar-grid-profile').html(html);

    $(document).on('click', '.avatar-option-profile', function () {
        $('.avatar-option-profile').removeClass('selected');
        $(this).addClass('selected');
        var av = $(this).data('avatar');
        // On stocke le choix dans le champ cache et on met a jour la preview en temps reel
        $('#selected-avatar-profile').val(av);
        $('#preview-avatar').attr('src', 'assets/avatars/' + av);
    });

    // Les trois formulaires (pseudo, mdp, avatar) sont independants et envoient chacun leur propre champ
    $('#form-username').on('submit', function (e) {
        e.preventDefault();
        $('#username-error').text('');
        $('#username-success').text('');

        var username = $('#new-username').val().trim();
        if (!username) {
            $('#username-error').text('Veuillez entrer un nouveau nom');
            return;
        }

        var $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).text('Mise à jour...');

        $.post('api/profile.php', { action: 'update', username: username })
            .done(function (res) {
                if (res.success) {
                    $('#username-success').text('Nom mis à jour avec succès');
                    // On met a jour partout dans la page sans rechargement
                    $('#preview-name').text(res.username);
                    $('#header-username').text(res.username);
                    $('#new-username').val('').attr('placeholder', res.username);
                } else {
                    $('#username-error').text(res.error || 'Erreur');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (err) {}
                $('#username-error').text(res.error || 'Erreur serveur');
            })
            .always(function () {
                $btn.prop('disabled', false).text('Mettre à jour');
            });
    });

    $('#form-password').on('submit', function (e) {
        e.preventDefault();
        $('#password-error').text('');
        $('#password-success').text('');

        var password = $('#new-password').val();
        var confirm  = $('#confirm-password').val();

        if (!password) {
            $('#password-error').text('Veuillez entrer un nouveau mot de passe');
            return;
        }
        // On verifie la correspondance avant d'envoyer pour eviter un aller-retour inutile
        if (password !== confirm) {
            $('#password-error').text('Les mots de passe ne correspondent pas');
            return;
        }

        var $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).text('Mise à jour...');

        $.post('api/profile.php', { action: 'update', password: password })
            .done(function (res) {
                if (res.success) {
                    $('#password-success').text('Mot de passe mis à jour avec succès');
                    $('#new-password').val('');
                    $('#confirm-password').val('');
                } else {
                    $('#password-error').text(res.error || 'Erreur');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (err) {}
                $('#password-error').text(res.error || 'Erreur serveur');
            })
            .always(function () {
                $btn.prop('disabled', false).text('Mettre à jour');
            });
    });

    $('#btn-save-avatar').on('click', function () {
        $('#avatar-error').text('');
        $('#avatar-success').text('');

        var avatar = $('#selected-avatar-profile').val();
        var $btn   = $(this);
        $btn.prop('disabled', true).text('Mise à jour...');

        $.post('api/profile.php', { action: 'update', avatar: avatar })
            .done(function (res) {
                if (res.success) {
                    $('#avatar-success').text('Avatar mis à jour avec succès');
                    $('#header-avatar').attr('src', 'assets/avatars/' + res.avatar);
                    // On met a jour currentAvatar pour que la grille pre-selectionne le bon au prochain chargement
                    currentAvatar = res.avatar;
                } else {
                    $('#avatar-error').text(res.error || 'Erreur');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (err) {}
                $('#avatar-error').text(res.error || 'Erreur serveur');
            })
            .always(function () {
                $btn.prop('disabled', false).text('Mettre à jour');
            });
    });

});
