# Mini-Jira

Gestion de projets et de tickets pour équipes de développement.
Laravel 13, React 19 avec Inertia, MySQL 8.4, Redis, Docker.

## Démo en ligne

**<https://jira.makjesminijira.ca>** : le bouton « Essayer la démo » crée en un clic un espace temporaire, sans compte ni mot de passe. Chaque visiteur reçoit son propre jeu de données (équipe, projet, 3 sprints, 16 tickets, commentaires, 3 collègues) et y est administrateur : glisser des cartes sur le tableau, filtrer, commenter, mentionner, joindre des fichiers.

- L'espace est supprimé automatiquement après 4 heures (`demo:purge`, planifié toutes les 10 minutes, fichiers S3 compris).
- Courriels, invitations et réglages du compte sont désactivés en mode démo ; 5 pièces jointes au plus ; 30 espaces simultanés et 5 créations par heure et par adresse IP.
- L'inscription publique est fermée en production (`REGISTRATION_ENABLED=false`) ; la démo est la seule porte d'entrée.

## Aperçu

![Tableau Kanban du sprint](docs/captures/tableau-kanban.jpg)

![Liste des tickets avec filtres](docs/captures/liste-filtres.jpg)

![Fiche d'un ticket : propriétés, permissions, commentaires avec mention et historique](docs/captures/fiche-ticket.jpg)

## Architecture

- **Application** : Laravel 13 (Fortify, politiques par équipe et rôle), React 19 + TypeScript servis par Inertia, Tailwind 4.
- **Données** : MySQL 8.4 (RDS en production), Redis (cache, sessions, file d'attente), S3 pour les pièces jointes (rôle IAM, aucune clé dans l'application).
- **Conteneurs** : une seule image FrankenPHP utilisée par trois services : `app` (HTTPS automatique), `queue` (courriels et tâches), `scheduler` (nettoyage des démos).
- **Livraison** : GitHub Actions (format, lint, types, Vitest, PHPStan, Pest, audit des dépendances) puis image sur GHCR et déploiement SSH sur EC2.

## Démarrer

Il faut seulement [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```bash
docker compose up --build
```

Le premier démarrage est long : il télécharge les images et les paquets.

| Adresse               | Contenu                              |
| --------------------- | ------------------------------------ |
| http://localhost:8000 | Application                          |
| http://localhost:8025 | Courriels envoyés en local (Mailpit) |

## Essayer avec des données de démonstration

```bash
docker compose exec app php artisan db:seed
```

Crée 50 comptes (`camille@`, `youssef@`, `alice@`, `theo@minijira.test` puis
`membreNN@minijira.test`), trois équipes (Atelier, Plateforme, Mobile), des
invitations, quatre projets (WEB, DSG, API, APP) et 150 tickets avec étiquettes et
historique. Le mot de passe de tous les comptes est `password`.

## Équipes et rôles

| Action                              | Administrateur | Gestionnaire | Développeur |
| ----------------------------------- | :------------: | :----------: | :---------: |
| Voir l'équipe et ses membres        |      oui       |     oui      |     oui     |
| Renommer ou supprimer l'équipe      |      oui       |     non      |     non     |
| Inviter, changer les rôles, retirer |      oui       |     non      |     non     |
| Quitter l'équipe                    |      oui       |     oui      |     oui     |

- Le rôle est propre à chaque équipe.
- Une équipe garde toujours au moins un administrateur.
- Une invitation expire après 7 jours et ne sert qu'une fois.

## Projets et tickets

| Action                                | Administrateur | Gestionnaire | Développeur |
| ------------------------------------- | :------------: | :----------: | :---------: |
| Voir projets et tickets               |      oui       |     oui      |     oui     |
| Créer, renommer, archiver un projet   |      oui       |     non      |     non     |
| Gérer les étiquettes                  |      oui       |     oui      |     non     |
| Créer un ticket, assigner             |      oui       |     oui      |     non     |
| Modifier un ticket, changer le statut |      oui       |     oui      |     oui     |
| Supprimer un ticket                   |      oui       |     non      |     non     |

- Les tickets sont numérotés par projet (`WEB-1`, `WEB-2`…).
- Un ticket ne passe « En cours » que s'il est assigné.
- Un projet archivé est en lecture seule.
- La liste se filtre par statut, priorité, assigné, étiquette et texte ; les filtres restent dans l'adresse.
- Chaque changement de statut, priorité, assigné ou étiquettes est inscrit dans l'historique du ticket.

## Tableau et sprints

- **Trois vues par projet** : liste (filtres), tableau et sprints.
- **Tableau** : quatre colonnes de statut ; on glisse une carte d'une colonne à l'autre, ou on utilise la liste « Déplacer » de la carte (clavier et mobile). Les règles sont les mêmes que sur la fiche : un ticket ne passe « En cours » que s'il est assigné. Par défaut le tableau montre le sprint en cours ; filtre par sprint, backlog ou personne, conservé dans l'adresse.
- **Sprints** : créés, modifiés, démarrés, terminés et supprimés par les administrateurs et gestionnaires. Un seul sprint en cours par projet. Terminer un sprint renvoie ses tickets non terminés au backlog ; un sprint terminé ne change plus ; seul un sprint planifié se supprime.
- **Planifier** : le sprint d'un ticket se change depuis sa fiche (administrateurs et gestionnaires) ; chaque changement entre dans l'historique du ticket.

## Commentaires, pièces jointes et courriels

- **Commentaires** : tous les membres commentent (sauf projet archivé) ; l'auteur modifie, l'auteur et les administrateurs suppriment. Une mention s'insère avec la liste « Mentionner… » (`@[Prénom Nom](id)` dans le texte) ; seuls les membres de l'équipe sont mentionnables.
- **Pièces jointes** : 10 Mo et 10 fichiers par ticket ; images, PDF, texte, CSV et ZIP (pas de SVG ni de HTML). Stockées sous un nom aléatoire dans un bucket privé ; le téléchargement passe par l'application, qui vérifie les droits à chaque fois, et force toujours le téléchargement. Par défaut en développement, les fichiers sont sur le disque privé du conteneur (`ATTACHMENTS_DRIVER=local`). Pour tester avec un stockage compatible S3, **MinIO** est disponible en option : `ATTACHMENTS_DRIVER=s3 docker compose --profile minio up -d` (console http://localhost:9001, `minijira` / `minijira-secret`). En production, on change seulement les variables `AWS_*` pour un vrai bucket S3.
- **Courriels** (en file d'attente, visibles dans Mailpit) : ticket assigné, nouveau commentaire (assigné et auteur du ticket), mention. Personne n'est prévenu de ses propres actions ni deux fois pour le même commentaire. Le texte des personnes est neutralisé dans les courriels.
- Le seed ajoute des commentaires de démonstration sans envoyer de courriel.

## Sécurité

- **Mots de passe** : 12 caractères minimum, majuscules, minuscules, chiffres et symboles, à l'inscription, à la réinitialisation et au changement ; en production, vérification en plus contre les mots de passe déjà piratés. Stockés hachés (bcrypt, 12 tours). Les comptes de démonstration (`password`) n'existent que par `db:seed` : à ne jamais lancer en production.
- **Connexion** : 5 essais par minute et par couple courriel + IP ; double authentification et clés d'accès ; 10 envois par minute et par IP sur inscription et mot de passe oublié.
- **Accès** : politiques par équipe puis par rôle ; une personne extérieure à l'équipe reçoit une 404 ; les routes sont liées à leur parent (un ticket d'un autre projet est introuvable).
- **Entrées** : Form Requests partout, assignation en masse limitée par `Fillable`, recherche avec caractères spéciaux échappés, React échappe le texte (aucun HTML brut côté utilisateur).
- **Navigateur** : CSRF Laravel, cookies de session `HttpOnly`, `SameSite=Lax`, chiffrés ; en-têtes `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` ; en production `HSTS` et politique `Content-Security-Policy` avec jeton à usage unique.
- **Invitations** : jeton aléatoire de 48 caractères, seul son hachage est stocké, usage unique, 7 jours.
- **Chaîne logicielle** : `composer audit` et `npm audit` dans la CI.
- **Production** (phase 7) : `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `TRUSTED_PROXIES` réglé sur le répartiteur de charge, secrets hors dépôt.

## Performance et mesures

- **Chargement anticipé** : les relations affichées (assigné, sprint, étiquettes, auteurs des commentaires) sont toujours chargées en une requête chacune. Hors production, le chargement paresseux est interdit (`Model::preventLazyLoading`) : une régression N+1 fait échouer les tests ou la page en développement. Des tests vérifient que le nombre de requêtes de la liste, du tableau et de la fiche ne dépend pas du nombre de lignes.
- **Index** sur les filtres fréquents : `(project_id, status, position)`, `(project_id, priority)`, `(project_id, updated_at)`, `(project_id, sprint_id)`, `(assignee_id, status)`, plus l'unicité `(project_id, number)`.
- **Recherche** dans les titres : index FULLTEXT sur MySQL (mots entiers ou début de mot, tous les mots demandés) ; une recherche d'un mot de moins de 3 lettres, ou sur SQLite, retombe sur `LIKE`.

Pour mesurer soi-même, sur MySQL (jamais en production) :

```bash
docker compose exec app php artisan migrate
docker compose exec app php artisan perf:benchmark --tickets=50000
```

La commande crée 50 000 tickets de test (5 projets), mesure chaque scénario « avant » (N+1, sans index, `LIKE`) et « après » (chargement anticipé, index, FULLTEXT), affiche un tableau puis supprime ses données (`--keep` pour les garder).

### Résultats

Mesures sur 50 000 tickets (5 projets de 10 000), MySQL 8.4 dans Docker, médiane de 7 exécutions à chaud, commande `php artisan perf:benchmark`.

| Mesure                                                  | Variante                                                                | Requêtes | Temps (ms) |  Gain |
| ------------------------------------------------------- | ----------------------------------------------------------------------- | -------: | ---------: | ----: |
| Liste des tickets (page de 25)                          | N+1                                                                     |       66 |       99,6 |  1,0× |
| Liste des tickets (page de 25)                          | chargement anticipé                                                     |        5 |       15,8 |  6,3× |
| Tableau Kanban (301 cartes)                             | N+1                                                                     |      542 |      917,7 |  1,0× |
| Tableau Kanban (301 cartes)                             | chargement anticipé                                                     |        3 |       90,0 | 10,2× |
| Fiche d'un ticket (200 commentaires)                    | N+1                                                                     |      201 |      264,8 |  1,0× |
| Fiche d'un ticket (200 commentaires)                    | chargement anticipé                                                     |        2 |       17,1 | 15,5× |
| Filtre statut + tri                                     | sans index `(project_id, status, position)` : ≈ 18 264 lignes examinées |        1 |       38,9 |  1,0× |
| Filtre statut + tri                                     | avec l'index : ≈ 2 419 lignes examinées                                 |        1 |        2,5 | 15,6× |
| Recherche « formulaire » (mot courant, 1 250 résultats) | `LIKE '%mot%'`                                                          |        1 |       36,4 |  1,0× |
| Recherche « formulaire » (mot courant, 1 250 résultats) | FULLTEXT                                                                |        1 |       66,9 |  0,5× |
| Recherche « 4821 » (mot rare, 1 résultat)               | `LIKE '%mot%'`                                                          |        1 |       32,0 |  1,0× |
| Recherche « 4821 » (mot rare, 1 résultat)               | FULLTEXT                                                                |        1 |        1,6 | 20,0× |

À retenir :

- Le chargement anticipé ramène chaque page à un nombre de requêtes **constant** (2 à 5), alors que le N+1 croît avec le nombre de lignes affichées ; le gain en temps est de 6× à 15×.
- L'index composé réduit d'un facteur 7 le nombre de lignes lues pour un filtre par statut.
- Le FULLTEXT est **bien plus rapide pour un mot rare** (20×), mais **plus lent pour un mot présent dans 12 % des titres** : MySQL doit alors parcourir l'index sur toute la table (50 000 lignes) avant de filtrer par projet, alors que `LIKE` ne lit que les 10 000 lignes du projet. Le compromis est assumé : une recherche vise d'ordinaire un mot discriminant, et l'écart du `LIKE` croît avec la taille de la table, pas celui du FULLTEXT.

## Tests

- **PHP** (Pest) : permissions par rôle et par équipe, règles des tickets, sprints, commentaires, fichiers, courriels, sécurité.
- **React** (Vitest + Testing Library) : `npm test` — badges, commentaires (mentions, droits, confirmation de suppression), pièces jointes.
- `composer ci:check` lance tout : format, types, tests React, Pint, PHPStan, Pest.

## Déploiement

Production sur AWS : EC2 (Docker), RDS MySQL, S3 pour les pièces jointes et SES pour les courriels. Une seule image (`Dockerfile`, FrankenPHP) sert l'application en HTTPS automatique, exécute la file d'attente et le planificateur (purge des démos). GitHub Actions construit l'image après une CI réussie, la publie sur GHCR et déploie en SSH (`.github/workflows/deploy.yml`, `deploy/deploy.sh`).

Guide pas à pas : [docs/deploiement-aws.md](docs/deploiement-aws.md). Modèle des variables du serveur : `.env.production.example`.

## Vérifier

```bash
docker compose exec app composer ci:check
```

## Notes

`composer.lock` fait partie du dépôt : il fige les versions PHP installées.

Les mots de passe de `compose.yaml` et `.env.example` servent au développement local seulement.
