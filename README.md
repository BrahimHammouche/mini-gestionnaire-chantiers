# Mini-Gestionnaire de Chantiers - Test technique J4R

Salut ! Voici mon rendu pour le test technique J4R. C'est une petite appli Symfony qui permet
de gérer des chantiers et le matériel qui leur est assigné, avec un système pour marquer un
chantier comme terminé sans recharger la page (en AJAX, comme demandé).

## Ce que j'ai utilisé

- Symfony 6.4 (LTS) — j'ai choisi la 6.4 plutôt que la 6.3 parce que Composer bloquait
  l'installation à cause de failles de sécurité connues sur les anciennes versions 6.3
- Doctrine ORM + Migrations pour la base de données
- MySQL, via WampServer en local
- Bootstrap 5 (CDN) pour ne pas perdre de temps sur le CSS
- Du JS vanilla avec `fetch`, pas de framework front, l'appli est trop petite pour ça

## Le modèle de données

J'ai deux entités :

- **Chantier** : `id`, `nom`, `adresse`, `date_debut`, `statut` (en_attente / en_cours / termine)
- **Equipement** : `id`, `nom`, `quantite`

Je les ai reliées en `ManyToMany` plutôt qu'en `OneToMany` : un chantier a besoin de plusieurs
équipements, mais un équipement (une bétonnière par exemple) peut aussi tourner sur plusieurs
chantiers en même temps, donc ça m'a paru plus logique dans les deux sens.

## Comment lancer le projet en local

### Ce qu'il te faut avant de commencer

- PHP 8.1 minimum, avec les extensions `pdo_mysql` et `zip` activées (si tu utilises WampServer
  comme moi, pense à les décommenter dans `php.ini`, elles sont désactivées par défaut)
- Composer 2
- MySQL (WampServer, ou n'importe quel MySQL local)

### 1. Cloner le repo

```bash
git clone https://github.com/BrahimHammouche/mini-gestionnaire-chantiers.git
cd mini-gestionnaire-chantiers
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer la base

Copie le fichier d'exemple :

```bash
cp .env.example .env
```

Puis ouvre `.env` et mets tes propres identifiants MySQL dans `DATABASE_URL`, par exemple :
DATABASE_URL="mysql://root:TON_MOT_DE_PASSE@127.0.0.1:3306/j4r_chantiers?serverVersion=8.0.32&charset=utf8mb4"


### 4. Créer la base et charger les données de test

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

Ça va créer les tables et insérer :
- 5 équipements (échafaudage, bétonnière, groupe électrogène, niveau laser, compresseur)
- 3 chantiers avec des équipements et des statuts différents, histoire d'avoir un rendu qui
  ressemble à quelque chose dès le premier lancement

### 5. Lancer le serveur

```bash
php -S 127.0.0.1:8000 -t public
```

Et direction **http://127.0.0.1:8000/**

## Comment ça marche côté interface

La page d'accueil liste tous les chantiers avec leur adresse, leur date de début, les
équipements liés, et leur statut actuel. Chaque chantier pas encore terminé a un bouton
**"Marquer comme terminé"**.

Quand tu cliques dessus, ça envoie une requête `POST /chantier/{id}/terminer` en AJAX (via
`fetch`, pas de rechargement de page). Le serveur répond en JSON, et mon script JS
(`public/js/app.js`) va lire cette réponse pour mettre à jour le badge de statut et désactiver
le bouton directement dans le DOM.

Si jamais ça foire (chantier introuvable, erreur serveur, connexion coupée...), une alerte
rouge s'affiche avec un message clair, et le bouton redevient cliquable pour réessayer — j'ai
pris soin de bien gérer ce cas puisque c'était un des points d'attention de l'énoncé.

## Quelques choix que j'ai dû faire (pas tout était précisé dans l'énoncé)

- **La relation ManyToMany** plutôt que OneToMany, comme expliqué plus haut
- **`quantite` sur Equipement** : je l'ai pris comme le stock total disponible de cet
  équipement, pas une quantité spécifique par chantier
- **Le moteur InnoDB** : petite galère que j'ai eue en cours de route — WampServer créait mes
  tables en MyISAM par défaut, qui ne supporte pas les clés étrangères. J'ai dû forcer
  `default-storage-engine=InnoDB` dans `my.ini` pour que les contraintes de la table pivot
  fonctionnent correctement
- **Un seul bouton "Terminer"** : l'énoncé demandait explicitement de pouvoir passer au statut
  "Terminé", donc je suis resté sur ce périmètre plutôt que de faire un cycle complet de
  changement de statut. L'architecture (entité + endpoint AJAX) permettrait de l'étendre
  facilement si besoin
- **Sécurité de l'endpoint** : j'ai ajouté une vérification `isXmlHttpRequest()` pour
  filtrer les appels non-AJAX. Pour une vraie mise en prod il faudrait évidemment ajouter un
  vrai token CSRF et une authentification, mais c'est hors périmètre pour ce test

## Comment j'ai géré les erreurs

Côté backend, le contrôleur qui gère le changement de statut est dans un `try/catch` et
renvoie toujours du JSON avec le bon code HTTP (400, 404, 500 selon le cas), sans jamais
laisser fuiter de stack trace au client.

Côté frontend, mon `fetch` gère trois cas : réponse HTTP en erreur, JSON qui ne parse pas, et
requête réseau qui échoue complètement (serveur injoignable). Dans tous les cas, l'utilisateur
voit un message clair et peut réessayer sans recharger la page.

## Commandes utiles si tu veux repartir de zéro

```bash
php bin/console doctrine:database:drop --force
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

---

N'hésitez pas si vous avez des questions sur mes choix, j'ai essayé de rester le plus proche
possible de l'énoncé tout en documentant les endroits où j'ai dû trancher moi-même.