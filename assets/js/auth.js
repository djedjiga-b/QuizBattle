$(document).ready(function () {

    var avatars = [
        'avatar1.svg', 'avatar2.svg', 'avatar3.svg', 'avatar4.svg',
        'avatar5.svg', 'avatar6.svg', 'avatar7.svg', 'avatar8.svg'
    ];

    var gridHtml = '';
    $.each(avatars, function (i, av) {
        gridHtml += '<div class="avatar-option" data-avatar="' + av + '">';
        gridHtml += '<img src="assets/avatars/' + av + '" alt="Avatar ' + (i + 1) + '">';
        gridHtml += '</div>';
    });
    $('#avatar-grid').html(gridHtml);

    // On pré-sélectionne le premier avatar pour que le champ caché ait toujours une valeur
    $('.avatar-option').first().addClass('selected');
    $('#selected-avatar').val(avatars[0]);

    $(document).on('click', '.avatar-option', function () {
        $('.avatar-option').removeClass('selected');
        $(this).addClass('selected');
        // La vraie valeur qui sera envoyee au serveur est dans ce champ cache
        $('#selected-avatar').val($(this).data('avatar'));
    });

    $('.tab-btn').on('click', function () {
        var target = $(this).data('tab');
        $('.tab-btn').removeClass('active');
        $(this).addClass('active');
        $('.tab-content').removeClass('active');
        $('#tab-' + target).addClass('active');
        $('.error-msg').text('');
    });

    $('#form-login').on('submit', function (e) {
        e.preventDefault();
        $('#login-error').text('');

        var data = {
            action:   'login',
            username: $(this).find('[name="username"]').val().trim(),
            password: $(this).find('[name="password"]').val()
        };

        var $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).text('Connexion...');

        $.post('api/auth.php', data)
            .done(function (res) {
                if (res.success) {
                    window.location.href = res.redirect;
                } else {
                    $('#login-error').text(res.error);
                    $btn.prop('disabled', false).text('Se connecter');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (err) {}
                $('#login-error').text(res.error || 'Erreur de connexion');
                $btn.prop('disabled', false).text('Se connecter');
            });
    });

    $('#form-register').on('submit', function (e) {
        e.preventDefault();
        $('#register-error').text('');

        var password = $(this).find('[name="password"]').val();
        var confirm  = $(this).find('[name="password_confirm"]').val();

        // On verifie la correspondance des mots de passe cote client pour eviter un aller-retour inutile
        if (password !== confirm) {
            $('#register-error').text('Les mots de passe ne correspondent pas');
            return;
        }
        if (!$('#selected-avatar').val()) {
            $('#register-error').text('Veuillez choisir un avatar');
            return;
        }

        var data = {
            action:   'register',
            username: $(this).find('[name="username"]').val().trim(),
            password: password,
            avatar:   $('#selected-avatar').val()
        };

        var $btn = $(this).find('button[type="submit"]');
        $btn.prop('disabled', true).text('Inscription...');

        $.post('api/auth.php', data)
            .done(function (res) {
                if (res.success) {
                    window.location.href = res.redirect;
                } else {
                    $('#register-error').text(res.error);
                    $btn.prop('disabled', false).text('S\'inscrire');
                }
            })
            .fail(function (xhr) {
                var res = {};
                try { res = JSON.parse(xhr.responseText); } catch (err) {}
                $('#register-error').text(res.error || 'Erreur lors de l\'inscription');
                $btn.prop('disabled', false).text('S\'inscrire');
            });
    });

});
