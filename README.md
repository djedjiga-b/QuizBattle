# Quiz Battle

> Jeu de quiz multijoueur en temps réel, jouable à 2-4 joueurs sur réseau local, chacun sur son propre navigateur.

---

## Sommaire

1. [Présentation](#présentation)
2. [Règles du jeu](#règles-du-jeu)
3. [Fonctionnalités](#fonctionnalités)
4. [Stack technique](#stack-technique)
5. [Structure du projet](#structure-du-projet)
6. [Prérequis](#prérequis)
7. [Installation et lancement](#installation-et-lancement)
8. [Jouer en réseau local](#jouer-en-réseau-local)

---

## Présentation

**Quiz Battle** est un jeu de quiz compétitif multijoueur conçu pour être joué en local, entre amis ou en classe. Chaque joueur se connecte depuis son propre PC sur le même réseau Wi-Fi. La synchronisation est assurée par polling Ajax, sans aucune dépendance externe côté serveur.

Le jeu se déroule en deux phases : une **phase éliminatoire** où les joueurs s'affrontent jusqu'à ce qu'il n'en reste que deux, puis une **finale** sous haute tension où chaque seconde compte.

Les questions sont révélées **mot par mot** : plus on attend, plus on a d'indices, mais moins on gagne de points.

---


## Règles du jeu

### Démarrage

| Nombre de joueurs | Phase de départ |
|---|---|
| 2 joueurs | Finale directement |
| 3 ou 4 joueurs | Phase éliminatoire |

### Phase éliminatoire

- Tous les joueurs jouent en même temps, chacun sur son écran
- La question se révèle **mot par mot** en 20 secondes
- Le premier à appuyer sur **BUZZ!** prend la main
- Il dispose de **10 secondes** pour répondre parmi 5 choix
- Bonne réponse : points gagnés, question suivante
- Mauvaise réponse : l'affichage reprend, les autres peuvent buzzer
- Atteindre **12 points** : qualification pour la manche suivante
- Le dernier joueur sans 12 points est **eliminé**
- Les scores sont remis à 0 entre chaque manche

**Points par bonne réponse (paliers de 5 questions) :**

| Questions | Points |
|---|---|
| 1 - 5 | 1 pt |
| 6 - 10 | 2 pts |
| 11 - 15 | 3 pts |
| ... | ... |

### Finale

- Les 2 finalistes s'affrontent sur des questions de 30 secondes divisées en 4 quarts
- Chaque quart rapporte moins de points que le précédent

| Quart | Durée | Points |
|---|---|---|
| Q1 (vert) | 7.5 s | 4 pts |
| Q2 (bleu) | 7.5 s | 3 pts |
| Q3 (jaune) | 7.5 s | 2 pts |
| Q4 (orange) | 7.5 s | 1 pt |

- Chaque joueur peut buzzer **une seule fois par quart**
- Premier à **12 points** : victoire

### Mode spectateur

Les joueurs éliminés en phase éliminatoire assistent à la finale en mode spectateur : ils voient la question et les scores des deux finalistes, mais ne peuvent pas buzzer.

---

## Fonctionnalités

### Comptes et profils
- Inscription avec pseudo (3-20 caractères), mot de passe (minimum 4 caractères) et avatar parmi 8 disponibles
- Connexion avec session PHP persistante
- Mots de passe hashés en bcrypt
- Page profil pour modifier le pseudo, le mot de passe et l'avatar en temps réel

### Salons
- Création de salons publics avec un nom personnalisé
- Page "Salons publics" : liste tous les salons en attente créés par d'autres joueurs
- Page "Mes salons" : liste ses propres salons, avec bouton Supprimer
- Maximum 4 joueurs par salon
- Un salon vide n'est pas supprimé automatiquement

### Lobby (salle d'attente)
- Affichage en temps réel des joueurs connectés avec leurs avatars
- Seul le créateur du salon peut lancer la partie (a partir de 2 joueurs)
- Les autres joueurs voient un message d'attente
- Bouton "Quitter le salon" qui retire proprement le joueur

### Jeu
- Phase éliminatoire avec manches successives
- Finale avec jauge verticale animée par quarts
- Révélation des questions mot par mot, sans déplacement de la phrase
- Buzzer en temps réel avec verrou atomique (premier arrivé, premier servi)
- Timer de réponse de 10 secondes après un buzz
- Transitions de 3 secondes animées entre les questions
- Bouton "Quitter" discret avec modal de confirmation, disponible à tout moment
- Écran de victoire avec scores finaux
- Bouton "Rejouer" pour relancer une partie dans le même salon

### Questions
- 100 questions éliminatoires (e1 - e100)
- 50 questions de finale (f1 - f50)
- Tirage aléatoire sans répétition, reprend depuis le début si toutes épuisées

---

## Stack technique

| Couche | Technologie |
|---|---|
| Frontend | HTML5, CSS3, JavaScript, jQuery 3.7 |
| Backend | PHP (sans framework) |
| Données | Fichiers JSON (sans base de données) |
| Synchronisation | Ajax polling (400ms jeu, 1s lobby, 2s salons) |
| Timer local | Tick toutes les 80ms (interpolation entre polls) |

Aucune librairie supplémentaire n'est utilisée en dehors de jQuery.

---

## Structure du projet

```
quiz-battle/
|
|- index.php                        # Page de connexion et d'inscription
|- salons.php                       # Page des salons (onglets publics / mes salons)
|- lobby.php                        # Salle d'attente avant la partie
|- game.php                         # Page de jeu
|- profile.php                      # Page de profil utilisateur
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
|  |- css/
|  |  `- style.css                  # CSS global (theme sombre, tous les composants)
|  |- js/
|  |  |- auth.js
|  |  |- salons.js
|  |  |- lobby.js
|  |  |- game.js
|  |  `- profile.js
|  `- avatars/                      # 8 avatars SVG predéfinis
|
|- rapport.pdf       # rapport technique du projet
`- README.md         # Présentation du Projet 
```

---

## Prérequis

- **PHP 7.4 ou supérieur** avec les extensions `json` et `session` (activées par défaut)
- Un navigateur moderne (Chrome, Firefox, Edge)
- Aucune base de données requise
- Aucune dépendance Composer

Vérifier la version de PHP :

```bash
php --version
```

---

## Installation et lancement

### 1. Cloner le dépôt

```bash
git clone <url-du-repo> quiz-battle
cd quiz-battle
```

### 2. Vérifier les permissions d'écriture

Le dossier `data/` doit être accessible en écriture par le serveur PHP :

```bash
chmod -R 755 data/
```

### 3. Lancer le serveur de développement

#### Option A - Serveur PHP intégré (recommandé pour tester)

```bash
php -S localhost:8080
```

Ouvrir ensuite : `http://localhost:8080`

#### Option B - XAMPP / WAMP / MAMP

Copier le projet dans le dossier `htdocs/` (XAMPP) ou `www/` (WAMP), puis démarrer Apache.

Ouvrir : `http://localhost/quiz-battle`

#### Option C - Apache ou Nginx

Configurer le `DocumentRoot` vers le dossier du projet.  
Aucune configuration `.htaccess` particulière n'est nécessaire.

---

## Jouer en réseau local

Pour jouer à plusieurs, chaque joueur doit accéder au **même serveur** depuis son propre navigateur. Tous les appareils doivent être connectés sur le **même réseau Wi-Fi ou filaire**.

### Etape 1 - Lancer le serveur en écoutant sur toutes les interfaces

```bash
php -S 0.0.0.0:8080
```

> Le `0.0.0.0` est indispensable : il permet aux autres machines du réseau de se connecter.  
> Avec `localhost`, seul le PC hôte peut accéder au jeu.

### Etape 2 - Trouver l'adresse IP locale du PC hôte

**Linux / macOS :**
```bash
ip a
# ou
ifconfig
```
Chercher une ligne contenant `inet 192.168.x.x`

**Windows :**
```cmd
ipconfig
```
Chercher "Adresse IPv4"

### Etape 3 - Les autres joueurs se connectent

Sur chaque autre PC, ouvrir le navigateur et saisir :

```
http://192.168.x.x:8080
```

(remplacer `192.168.x.x` par l'IP trouvée à l'étape 2)

Le PC hôte peut lui-même jouer via `http://localhost:8080`.

### Si la connexion échoue - vérifier le pare-feu

**Linux (UFW) :**
```bash
sudo ufw allow 8080
```

**Windows :**  
Ouvrir "Pare-feu Windows Defender" > "Autoriser une application" > ajouter PHP ou le port 8080.


