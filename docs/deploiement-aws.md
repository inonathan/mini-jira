# Déploiement sur AWS

Architecture retenue, volontairement simple et peu coûteuse :

```
Internet ──► EC2 (Ubuntu + Docker)
              ├─ app    : FrankenPHP (PHP 8.4 + Caddy, HTTPS automatique)
              ├─ queue  : worker de la file d'attente (courriels)
              └─ redis  : sessions, cache, file d'attente
                 │
                 ├─► RDS MySQL 8.4   (privé, seulement joignable depuis l'EC2)
                 ├─► S3              (pièces jointes, bucket privé)
                 └─► SES             (envoi des courriels)
```

Chaque `push` sur `main` lance la CI ; si tout est vert, GitHub Actions construit l'image, la publie sur GitHub Container Registry (GHCR), se connecte à l'EC2 en SSH, applique les migrations et redémarre l'application.

> Ce guide ne peut pas être testé sans ton compte AWS : suis-le dans l'ordre et note toute étape qui diffère de ce que tu vois dans la console.

## 0. Avant de commencer

- Compte AWS avec **MFA activé sur le compte racine**. Pour travailler, crée un utilisateur IAM (ou IAM Identity Center) et n'utilise plus le compte racine.
- **Alerte de budget** : Billing → Budgets → budget mensuel de 10 $ avec courriel d'alerte. À faire avant de créer quoi que ce soit.
- Région : `ca-central-1` (Montréal), la plus proche de toi. Garde la même partout.
- **Forfait du compte** (vérifié sur la documentation AWS en décembre 2026) : à l'inscription, un nouveau compte choisit entre le _forfait gratuit_ (jusqu'à 200 $ de crédits, **le compte se ferme au bout de 6 mois ou quand les crédits sont épuisés**, accès limité à certains services) et le _forfait payant_ (accès à tout, les crédits s'appliquent aux factures). EC2 `t3.small` et RDS `db.t4g.micro` (MySQL) sont admissibles au forfait gratuit. Si un service est refusé, le bouton « Upgrade plan » de la console passe au forfait payant sans perdre les crédits.
- Ordre de grandeur du coût : environ 35 à 45 $ US par mois (EC2 `t3.small` + RDS `db.t4g.micro` + S3 + **adresse IPv4 publique : 0,005 $/h, soit environ 3,65 $/mois, facturée même quand elle est attachée à l'instance**), à vérifier avec la calculatrice AWS. Les crédits couvrent donc quelques mois. Pour une démonstration de portfolio, tu peux tout arrêter ou supprimer après.

## 1. Groupes de sécurité (pare-feu)

Dans EC2 → Security Groups, crée deux groupes dans le VPC par défaut :

| Groupe   | Entrées autorisées                                                                           |
| -------- | -------------------------------------------------------------------------------------------- |
| `sg-web` | TCP 80 et 443 depuis `0.0.0.0/0` ; TCP 443 UDP (HTTP/3) ; **TCP 22 depuis ton IP seulement** |
| `sg-db`  | TCP 3306 **depuis `sg-web` seulement** (pas d'adresse IP)                                    |

Ne jamais ouvrir 3306 ni 6379 à Internet. Redis n'est d'ailleurs pas publié hors de Docker.

## 2. Base de données RDS

RDS → Create database :

- MySQL **8.4**, modèle « Free tier » ou « Dev/Test », `db.t4g.micro`, 20 Go gp3.
- Identifiant maître : `admin` ; mot de passe long et aléatoire (gestionnaire de mots de passe).
- **Public access : No**, groupe de sécurité `sg-db`.
- Chiffrement activé, sauvegardes automatiques 7 jours, **Deletion protection** activée.
- Nom de base initial : `minijira`.

Ensuite, depuis l'EC2 (étape 5), crée l'utilisateur de l'application avec des droits limités à cette base :

```sql
CREATE USER 'minijira'@'%' IDENTIFIED BY '<mot-de-passe-long>';
GRANT ALL PRIVILEGES ON minijira.* TO 'minijira'@'%';
```

L'application utilise cet utilisateur, jamais `admin`. La connexion est chiffrée (certificats RDS inclus dans l'image).

## 3. Bucket S3 des pièces jointes

S3 → Create bucket :

- Nom unique (ex. `minijira-pieces-jointes-<ton-nom>`), même région.
- **Block all public access : activé** (les 4 cases). Les fichiers ne sont jamais publics : l'application les sert après avoir vérifié les droits.
- Chiffrement par défaut SSE-S3 et **Bucket Versioning** activés (permet de récupérer un fichier supprimé par erreur).

## 4. Rôle IAM de l'EC2 (aucune clé AWS dans l'application)

IAM → Policies → Create policy (JSON), nom `minijira-s3` :

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Effect": "Allow",
            "Action": ["s3:PutObject", "s3:GetObject", "s3:DeleteObject"],
            "Resource": "arn:aws:s3:::NOM-DU-BUCKET/*"
        },
        {
            "Effect": "Allow",
            "Action": "s3:ListBucket",
            "Resource": "arn:aws:s3:::NOM-DU-BUCKET"
        }
    ]
}
```

IAM → Roles → Create role → service EC2 → attache `minijira-s3` → nom `minijira-ec2`.

## 5. Serveur EC2

EC2 → Launch instance :

- Ubuntu **24.04 LTS**, architecture **x86_64** (l'image est construite pour x86), `t3.small`, disque 30 Go gp3.
- Paire de clés : crée une clé `minijira` et garde le `.pem` en sécurité.
- Groupe de sécurité `sg-web`, profil d'instance IAM `minijira-ec2`.
- **Allocate Elastic IP** et associe-la à l'instance (l'adresse ne change plus au redémarrage).

Les conteneurs doivent pouvoir joindre le service de métadonnées pour obtenir les droits du rôle. Ce réglage se fait **au lancement** de l'instance, dans la section **Advanced details** : _Metadata accessible_ = Enabled, _Metadata version_ = **V2 only (token required)**, _Metadata response hop limit_ = **2**. La console ne permet pas de changer le hop limit après coup (seulement la ligne de commande) : si tu l'oublies, utilise :

```bash
aws ec2 modify-instance-metadata-options --instance-id i-XXXXXXXX \
  --http-tokens required --http-put-response-hop-limit 2 --http-endpoint enabled
```

Connexion et installation de Docker (documentation officielle : docs.docker.com/engine/install/ubuntu) :

```bash
ssh -i minijira.pem ubuntu@<ELASTIC_IP>

sudo apt-get update && sudo apt-get install -y ca-certificates curl mysql-client
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo $VERSION_CODENAME) stable" | sudo tee /etc/apt/sources.list.d/docker.list
sudo apt-get update && sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-compose-plugin
sudo apt-get install -y unattended-upgrades   # correctifs de sécurité automatiques
```

Crée l'utilisateur de l'application dans la base (étape 2) :

```bash
mysql -h <ENDPOINT_RDS> -u admin -p
```

## 6. Utilisateur de déploiement et dossier

```bash
sudo adduser --disabled-password --gecos "" deploy
sudo usermod -aG docker deploy
sudo mkdir -p /opt/minijira && sudo chown deploy:deploy /opt/minijira
```

Sur ton PC, crée une clé SSH **réservée au déploiement** :

```powershell
ssh-keygen -t ed25519 -f minijira-deploy -C "github-actions"
```

Ajoute le contenu de `minijira-deploy.pub` dans `/home/deploy/.ssh/authorized_keys` sur le serveur (dossier `.ssh` en 700, fichier en 600, propriétaire `deploy`).

Copie les fichiers de production dans `/opt/minijira` :

```powershell
scp -i minijira.pem compose.prod.yaml deploy/deploy.sh ubuntu@<ELASTIC_IP>:/tmp/
```

```bash
sudo mv /tmp/compose.prod.yaml /tmp/deploy.sh /opt/minijira/
sudo chown deploy:deploy /opt/minijira/* && sudo chmod +x /opt/minijira/deploy.sh
```

## 7. Fichier `.env` du serveur

Crée `/opt/minijira/.env` (propriétaire `deploy`, droits `600`) à partir de `.env.production.example`. Points d'attention :

- `APP_KEY` : `docker run --rm ghcr.io/<toi>/mini-jira:latest php artisan key:generate --show` (après le premier build), ou `base64:` + 32 octets aléatoires. **Sauvegarde cette clé** : sans elle, les sessions et les données chiffrées sont perdues.
- `DB_HOST` : l'endpoint RDS. `DB_PASSWORD` : celui de l'utilisateur `minijira`.
- `AWS_BUCKET`, `AWS_DEFAULT_REGION` : ton bucket. **Laisse `AWS_ACCESS_KEY_ID` et `AWS_SECRET_ACCESS_KEY` absents** : le rôle IAM suffit.
- `REDIS_PASSWORD` : lettres et chiffres, 32 caractères.

## 8. Domaine (recommandé) ou adresse IP

**Avec un domaine** : crée un enregistrement DNS `A` (ex. `jira.exemple.com`) vers l'Elastic IP **avant le premier démarrage**, puis mets `SERVER_NAME=jira.exemple.com` et `APP_URL=https://jira.exemple.com`. Le certificat Let's Encrypt est obtenu et renouvelé automatiquement (ports 80 et 443 ouverts).

**Sans domaine** : `SERVER_NAME=:80`, `APP_URL=http://<ELASTIC_IP>` et **`SESSION_SECURE_COOKIE=false`**. L'application fonctionne mais en HTTP clair : les mots de passe circulent sans chiffrement. À réserver à un essai rapide.

## 9. Courriels avec Amazon SES

1. SES → Verified identities → vérifie ton domaine (enregistrements DKIM à ajouter au DNS) ou, à défaut, une adresse de courriel.
2. Un compte SES neuf est en **mode bac à sable** : il n'envoie qu'à des adresses vérifiées. Demande l'accès à la production (Account dashboard → bannière « sandbox » → Request production access). La demande est examinée par AWS (compte environ un jour) : vérifie ton domaine avant, donne l'adresse du site et décris précisément l'usage (courriels transactionnels : invitations et notifications de tickets). Une demande vague est refusée.
3. SMTP settings → Create SMTP credentials → reporte l'identifiant et le mot de passe dans `MAIL_USERNAME` et `MAIL_PASSWORD`.

## 10. Accès à l'image (GHCR)

L'image est publiée sur `ghcr.io/<ton-compte>/mini-jira`. Elle est privée par défaut. Sur le serveur, connecte Docker avec un jeton limité à la lecture :

1. GitHub → Settings → Developer settings → Personal access tokens (classic) → permission `read:packages` uniquement.
2. Sur le serveur, en tant que `deploy` : `echo <JETON> | docker login ghcr.io -u <ton-compte> --password-stdin`.

(Autre option : rendre le paquet public dans GitHub → Packages ; l'image ne contient aucun secret.)

## 11. Secrets GitHub

Dépôt → Settings → Secrets and variables → Actions :

| Nom                  | Type     | Valeur                                                                              |
| -------------------- | -------- | ----------------------------------------------------------------------------------- |
| `DEPLOY_SSH_KEY`     | Secret   | contenu de la clé **privée** `minijira-deploy`                                      |
| `DEPLOY_KNOWN_HOSTS` | Secret   | sortie de `ssh-keyscan -t ed25519 <ELASTIC_IP>` (empreinte vérifiée au déploiement) |
| `DEPLOY_HOST`        | Secret   | l'Elastic IP                                                                        |
| `DEPLOY_USER`        | Secret   | `deploy`                                                                            |
| `APP_URL`            | Variable | `https://jira.exemple.com` (sert au test final)                                     |
| `DEPLOY_ENABLED`     | Variable | `true` : **active** le déploiement automatique (inactif tant qu'elle n'existe pas)  |

Settings → Environments → `production` : tu peux exiger une approbation manuelle avant chaque déploiement.

## 12. Premier déploiement

1. Teste d'abord l'image sur ton PC : `docker build --target production -t mini-jira-prod .` (elle doit se construire sans erreur).
2. Pousse sur `main` : la CI tourne, puis « Déploiement » démarre. Tu peux aussi lancer « Déploiement » à la main (Actions → Run workflow).
3. Le workflow termine par un test de `https://…/up`.
4. Ouvre le site et **crée ton compte** (le premier compte devient administrateur de sa propre équipe). Ne lance **jamais** `db:seed` en production : les données de démonstration utilisent un mot de passe connu (le seeder refuse d'ailleurs de s'exécuter en production).

## 13. Contrôles après la mise en ligne

- `curl -I https://jira.exemple.com` : présence de `Strict-Transport-Security` et `Content-Security-Policy`.
- Analyse gratuite : securityheaders.com et ssllabs.com.
- Joins un fichier à un ticket : il apparaît dans le bucket, sous un nom aléatoire.
- Invite une adresse : le courriel part (file d'attente + SES).
- `docker compose -f compose.prod.yaml logs -f app queue` pour suivre les journaux.

## 14. Exploitation

- **Retour arrière** : `/opt/minijira/deploy.sh ghcr.io/<toi>/mini-jira <ancien-sha>` (les migrations déjà appliquées restent : écris-les de façon rétrocompatible, en ajoutant avant de retirer).
- **Sauvegardes** : RDS (automatiques, 7 jours) ; S3 avec versions. Fais un test de restauration une fois.
- **Mises à jour** : Dependabot ou `composer update` régulier ; `composer audit` et `npm audit` tournent dans la CI.
- **Inscription ouverte** : n'importe qui peut créer un compte. Pour une démonstration publique, c'est voulu ; sinon, ferme les inscriptions (`Features::registration()` dans `config/fortify.php`).
- **Pour arrêter les coûts** : arrête l'EC2, crée un instantané RDS puis supprime l'instance RDS, vide et supprime le bucket, libère l'Elastic IP (une adresse non associée est facturée).

## Liste de contrôle sécurité

- [ ] MFA sur le compte racine, compte racine inutilisé
- [ ] Port 22 limité à ton IP ; RDS non public ; 3306 et 6379 fermés à Internet
- [ ] Bucket sans accès public, chiffré, versionné
- [ ] Aucune clé AWS dans l'application (rôle IAM) ni dans GitHub
- [ ] `APP_DEBUG=false`, cookies sécurisés, `TRUSTED_PROXIES` vide (aucun proxy devant l'application)
- [ ] `.env` du serveur en `600`, `APP_KEY` sauvegardée hors du serveur
- [ ] Alerte de budget active
