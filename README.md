# Quiz Battle

> Jeu de quiz multijoueur en temps réel, jouable à 2-4 joueurs sur réseau local, chacun sur son propre navigateur.

---

## Sommaire

1. [Présentation](#présentation)
2. [Règles du jeu](#règles-du-jeu)
3. [Fonctionnalités](#fonctionnalités)
4. [Stack technique](#stack-technique)
5. [Structure du projet](#structure-du-projet)
6. [Installation](#installation)
7. [Jouer en réseau local](#jouer-en-réseau-local)

---

## Présentation

**Quiz Battle** est un jeu de quiz compétitif à jouer entre amis ou en classe, sur un même réseau Wi-Fi. Chaque joueur se connecte depuis son propre PC. La synchronisation se fait par polling Ajax, sans dépendance externe côté serveur.

La partie se déroule en deux phases : une **phase éliminatoire** jusqu'à ce qu'il ne reste que deux joueurs, puis une **finale**. Les questions se révèlent **mot par mot** : plus on attend, plus on a d'indices, mais moins on gagne de points.

---

## Règles du jeu

### Démarrage

| Nombre de joueurs | Phase de départ |
|---|---|
| 2 joueurs | Finale directement |
| 3 ou 4 joueurs | Phase éliminatoire |

### Phase éliminatoire

- Tous les joueurs jouent en même temps, chacun sur son écran.
- La question se révèle mot par mot en 20 secondes.
- Le premier à appuyer sur **BUZZ!** prend la main et dispose de 10 secondes pour répondre parmi 5 choix.
- Bonne réponse : points gagnés, question suivante. Mauvaise réponse : l'affichage reprend et les autres peuvent buzzer.
- Atteindre **12 points** qualifie pour la manche suivante. Le dernier joueur sans 12 points est éliminé.
- Les scores sont remis à 0 entre chaque manche.

Les points montent par paliers de 5 questions : 1 pt pour les questions 1 à 5, 2 pts pour 6 à 10, 3 pts pour 11 à 15, et ainsi de suite.

### Finale

Les 2 finalistes s'affrontent sur des questions de 30 secondes, divisées en 4 quarts qui rapportent de moins en moins de points.

| Quart | Durée | Points |
|---|---|---|
| Q1 (vert) | 7.5 s | 4 pts |
| Q2 (bleu) | 7.5 s | 3 pts |
| Q3 (jaune) | 7.5 s | 2 pts |
| Q4 (orange) | 7.5 s | 1 pt |

Chaque joueur peut buzzer une seule fois par quart. Le premier à **12 points** gagne.

### Mode spectateur

Les joueurs éliminés assistent à la finale : ils voient la question et les scores des deux finalistes, mais ne peuvent pas buzzer.

---

## Fonctionnalités

- **Comptes** : inscription (pseudo, mot de passe, avatar parmi 8), session PHP, mots de passe hashés en bcrypt, page profil modifiable.
- **Salons** : création de salons publics (4 joueurs maximum), liste des salons publics et de ses propres salons, suppression.
- **Lobby** : affichage en temps réel des joueurs connectés ; seul le créateur lance la partie (à partir de 2 joueurs).
- **Jeu** : manches éliminatoires, finale avec jauge animée par quarts, révélation mot par mot, buzzer atomique (premier arrivé, premier servi), transitions animées, écran de victoire et bouton Rejouer.
- **Questions** : 100 questions éliminatoires et 50 questions de finale, tirées aléatoirement sans répétition.

---

## Stack technique

| Couche | Technologie |
|---|---|
| Frontend | HTML5, CSS3, JavaScript, jQuery 3.7 |
| Backend | PHP (sans framework) |
| Données | Fichiers JSON (sans base de données) |
| Synchronisation | Ajax polling (400ms jeu, 1s lobby, 2s salons) |

Aucune librairie n'est utilisée en dehors de jQuery.

---

## Structure du projet

```
quiz-battle/
|
|- index.php                        # Connexion et inscription
|- salons.php                       # Salons (onglets publics / mes salons)
|- lobby.php                        # Salle d'attente avant la partie
|- game.php                         # Page de jeu
|- profile.php                      # Profil utilisateur
|
|- api/
|  |- helpers.php                   # Fonctions partagées (readJSON, writeJSON, flock...)
|  |- auth.php                      # login, inscription, logout, check
|  |- salons.php                    # list, mine, create, join, leave, delete, restart
|  |- lobby.php                     # state, start
|  |- game.php                      # state, buzz, answer
|  `- profile.php                   # get, update
|
|- data/
|  |- users.json                    # Comptes joueurs
|  |- salons.json                   # Salons (waiting / playing / finished)
|  |- games/                        # Un fichier JSON par partie en cours
|  |- questions_eliminatoire.json   # 100 questions
|  `- questions_finale.json         # 50 questions
|
|- assets/
|  |- css/style.css                 # CSS global (thème sombre)
|  |- js/                           # auth, salons, lobby, game, profile
|  `- avatars/                      # 8 avatars SVG prédéfinis
|
`- README.md
```

---

## Installation

### Prérequis

- PHP 7.4 ou supérieur (extensions `json` et `session`, activées par défaut)
- Un navigateur moderne (Chrome, Firefox, Edge)
- Aucune base de données ni dépendance Composer

### Lancement

S'assurer que le dossier `data/` est accessible en écriture, puis lancer le serveur PHP intégré :

```bash
chmod -R 755 data/
php -S localhost:8080
```

Ouvrir ensuite `http://localhost:8080`.

Le projet fonctionne aussi sous XAMPP / WAMP (copier dans `htdocs/` ou `www/`) ou derrière Apache / Nginx, sans configuration particulière.

---

## Jouer en réseau local

Tous les appareils doivent être connectés au même réseau Wi-Fi ou filaire.

**1. Lancer le serveur sur toutes les interfaces :**

```bash
php -S 0.0.0.0:8080
```

Le `0.0.0.0` est indispensable : avec `localhost`, seul le PC hôte peut se connecter.

**2. Trouver l'adresse IP locale du PC hôte :**

- Linux / macOS : `ip a` (chercher `inet 192.168.x.x`)
- Windows : `ipconfig` (chercher "Adresse IPv4")

**3. Les autres joueurs ouvrent dans leur navigateur :**

```
http://192.168.x.x:8080
```

(remplacer par l'IP trouvée à l'étape 2). Le PC hôte joue via `http://localhost:8080`.

Si la connexion échoue, autoriser le port dans le pare-feu : `sudo ufw allow 8080` sous Linux, ou ajouter PHP / le port 8080 dans le pare-feu Windows.
