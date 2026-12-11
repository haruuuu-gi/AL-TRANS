# AL-TRANS — Gestion de transport en taxi-brousse

Application web développée en PHP avec le framework **Flight PHP** et une base **SQLite**. Elle permet de gérer les comptes, les lignes, les chauffeurs, les voyages, les réservations et les paiements.

Projet réalisé en binôme dans le cadre de la formation ITUniversity — décembre 2026.

## Fonctionnalités

### Public
- Consultation de l’accueil, des tarifs et des informations du projet.
- Consultation de la liste des voyages disponibles.
- Consultation des places disponibles par voyage.
- Inscription avec rôle `utilisateur` imposé côté serveur.
- Connexion et déconnexion.
- Inscription soumise à l’approbation administrative.
- Demandes de changement d’adresse et de réinitialisation traitées par un administrateur.

### Utilisateur
- Profil et paramètres personnels.
- Modification du profil.
- Modification de son propre mot de passe.
- Sélection de plusieurs places.
- Création d’une réservation avec recalcul serveur du montant.
- Réservation atomique : les places sont réservées dans une transaction SQLite.

### Gestionnaire
- Gestion des lignes et de leurs tarifs.
- Gestion des chauffeurs.
- Planification et suivi des voyages.
- Consultation des réservations et modification de leur statut.
- Consultation des paiements.
- Accès aux tableaux de bord, rapports et activités métier.

### Administrateur
- Toutes les opérations disponibles aux gestionnaires.
- Gestion des comptes utilisateurs.
- Attribution des rôles `utilisateur`, `gestionnaire` ou `administrateur`.
- Activation ou désactivation des comptes.
- Protection contre la désactivation du dernier administrateur actif.
- Consultation du journal d’audit.

> La matrice d’autorisations est centralisée dans `app/helpers/Auth.php`. Tous les contrôles sont également effectués côté serveur dans les contrôleurs.

## Technologies

- PHP 8.1 ou supérieur
- Flight PHP 3
- SQLite
- PDO
- Bootstrap 5
- JavaScript
- Composer

## Prérequis

- PHP 8.1+
- Extension PHP `pdo_sqlite`
- Composer
- Extension PHP recommandée : `mbstring`

## Installation

Depuis la racine du projet :

```bash
composer install
php -S localhost:8900 -t public public/index.php
```

Puis ouvrir :

```text
http://localhost:8900
```

Au premier démarrage, les fichiers SQL présents dans `database/migrations/` sont appliqués automatiquement dans l’ordre numérique. La base créée se trouve par défaut dans `database/sqlite.db`.

La migration `010_demo_data.sql` peut ajouter des données de démonstration, notamment des véhicules, chauffeurs et voyages. Une nouvelle migration SQL doit être ajoutée dans `database/migrations/` avec un nom numéroté, par exemple `013_nom_du_changement.sql`.

## Approbation des comptes et récupération

Les nouvelles inscriptions sont en attente; seuls les comptes actifs peuvent se connecter. L’administrateur traite les inscriptions, suspensions, réactivations et demandes d’adresse depuis `/admin/comptes`.

La récupération de mot de passe n’envoie aucun e-mail. Une demande est ajoutée à la file d’administration et une réponse générique est affichée. L’administrateur doit vérifier l’identité par un moyen indépendant (par exemple une vérification en personne ou un canal déjà convenu) avant d’autoriser le reset. Les questions secrètes, si configurées, ne sont qu’un signal complémentaire. Après approbation, un lien temporaire à usage unique s’affiche une fois dans l’espace admin; il doit être remis directement à la personne vérifiée et expire après 15 minutes. N’inscrivez jamais ce lien dans un journal partagé ou un ticket public.

Les trois questions de sécurité sont facultatives, mais doivent être toutes renseignées ensemble. Leurs réponses sont normalisées puis hachées; elles ne sont jamais affichées. Les demandes de reset sont limitées à 3 par compte et 10 par adresse IP (hachée) par heure.

`AL_TRANS_APP_URL` est facultative; elle permet à l’application de construire l’URL complète du lien temporaire. Sans valeur, l’hôte et le protocole de la requête sont utilisés. L’application n’a plus besoin de Gmail SMTP ni de PHPMailer.

## Créer le premier administrateur

Aucun compte administrateur n’est créé automatiquement. Après installation, lancer :

```bash
php bin/create_first_admin.php
```

Le script demande :
- le nom complet ;
- l’adresse e-mail ;
- le mot de passe ;
- la confirmation du mot de passe.

Il crée un compte avec le rôle `administrateur`. Il refuse la création d’un autre premier administrateur lorsqu’un administrateur actif existe déjà.

Se connecter ensuite sur `/login`, puis ouvrir `/admin` pour gérer les comptes.

## Routes principales

| Méthode | Route | Accès |
|---|---|---|
| `GET` | `/` | accueil public |
| `GET` | `/trajets` | raccourci vers les trajets |
| `GET` | `/utilisateur/trajets` | utilisateur connecté |
| `POST` | `/utilisateur/reservations` | création de réservation, utilisateur connecté |
| `GET, POST` | `/register` | inscription publique |
| `GET, POST` | `/login` | connexion |
| `GET, POST` | `/forgot-password` | demande de réinitialisation |
| `GET, POST` | `/reset-password` | réinitialisation du mot de passe |
| `POST` | `/logout` | utilisateur connecté |
| `GET` | `/dashboard` | utilisateur connecté |
| `GET` | `/parametres` | utilisateur connecté |
| `POST` | `/parametres/profil` | modification du profil |
| `POST` | `/parametres/mot-de-passe` | modification du mot de passe |
| `GET` | `/admin` | tableau de bord administrateur |
| `GET` | `/admin/comptes` | gestion des comptes |
| `POST` | `/admin/comptes/creer` | création d’un compte |
| `POST` | `/admin/comptes/role` | modification de rôle |
| `POST` | `/admin/comptes/statut` | activation/désactivation |
| `GET` | `/admin/lignes` | lignes et tarifs |
| `GET, POST` | `/admin/lignes/...` | création, modification et suppression des lignes |
| `GET` | `/admin/chauffeurs` | gestion des chauffeurs |
| `GET, POST` | `/admin/chauffeurs/...` | création, consultation, modification et suppression |
| `GET` | `/admin/voyages` | gestion des voyages |
| `GET, POST` | `/admin/voyages/...` | création, consultation, modification, statut et suppression |
| `GET` | `/admin/reservations` | liste des réservations |
| `GET` | `/admin/reservations/@id` | détail d’une réservation |
| `POST` | `/admin/reservations/@id/statut` | modification du statut |
| `GET` | `/admin/paiements` | liste des paiements |
| `GET` | `/admin/paiements/@id` | détail d’un paiement |
| `GET` | `/admin/activites` | journal d’audit |
| `GET` | `/admin/dashboard` | tableau de bord statistique |
| `POST` | `/api/validate/register` | validation AJAX de l’inscription |
| `POST` | `/api/validate/login` | validation AJAX de la connexion |

Toutes les opérations utilisant `POST` sont protégées par un jeton CSRF lorsque le formulaire modifie l’état de l’application.

## Rôles et autorisations

| Rôle | Accès principal |
|---|---|
| Visiteur | accueil, trajets, tarifs, inscription, connexion |
| Utilisateur | réservation, consultation de ses propres données, paramètres |
| Gestionnaire | lignes, chauffeurs, voyages, réservations, paiements, tableaux de bord |
| Administrateur | toutes les fonctions d’exploitation, comptes, rôles, audit et paramètres système |

## Structure du projet

```text
AL-TRANS/
├── app/
│   ├── config/          configuration, sessions, services et routes
│   ├── controllers/     contrôleurs Flight
│   ├── helpers/         authentification, autorisation et audit
│   ├── model/           connexion PDO SQLite
│   ├── repositories/    accès aux données SQL
│   ├── services/        validation utilisateur
│   └── views/           vues PHP organisées par module
├── bin/                 scripts en ligne de commande
├── database/
│   └── migrations/      migrations SQL versionnées
├── public/              fichiers publics et point d’entrée index.php
├── vendor/              dépendances Composer
├── composer.json
└── README.md
```

## Base de données

Les migrations couvrent notamment :

- utilisateurs et réinitialisation des mots de passe ;
- index de recherche ;
- anciennes données tarifaires puis remplacement par les lignes/routes ;
- villes et lignes ;
- véhicules et chauffeurs ;
- voyages ;
- réservations et paiements ;
- journal d’audit ;
- données de démonstration.

SQLite applique les clés étrangères via `PRAGMA foreign_keys = ON`. Les migrations déjà enregistrées dans `schema_migrations` ne sont pas rejouées.

## Sécurité

- Hash des mots de passe avec `password_hash()` et `password_verify()`.
- Sessions PHP natives avec cookies `HttpOnly` et `SameSite=Lax`.
- Cookie `Secure` activé automatiquement lorsque la requête HTTPS est détectée.
- Régénération de l’identifiant de session après connexion.
- Jetons CSRF pour les actions sensibles.
- Requêtes préparées via PDO.
- Échappement des données affichées dans les vues.
- Protection contre les tentatives répétées de connexion : cinq échecs entraînent un verrouillage de quinze minutes.
- Validation côté serveur indépendante des validations AJAX.
- Contrôles d’accès basés sur les rôles.

Les principales constantes d’authentification sont configurables dans `app/config/config.php` : nombre de tentatives de connexion, durée de verrouillage et taille minimale du mot de passe. Les liens de récupération approuvés expirent après 15 minutes.

## Vérifications locales

La syntaxe PHP peut être contrôlée avec :

```bash
find app bin public -name '*.php' -print0 | xargs -0 -n1 php -l
```

Avant chaque livraison, vérifier au minimum :
1. inscription, connexion et déconnexion ;
2. création du premier administrateur ;
3. gestion des comptes et des rôles ;
4. création des lignes, véhicules, chauffeurs et voyages ;
5. recherche des trajets et création d’une réservation ;
6. modification des statuts de réservation et consultation des paiements ;
7. absence d’accès anonyme aux routes administratives.

## Validation des comptes

- Les inscriptions publiques créent un compte `pending` qui ne peut pas se connecter.
- L’administrateur peut approuver (`active`), refuser (`rejected`), suspendre (`suspended`) ou réactiver un compte suspendu.
- Un changement d’adresse reste en attente jusqu’à acceptation; l’adresse principale ne change qu’après décision et vérification de disponibilité.
- Les décisions sensibles sont consignées dans le journal d’audit.
- La migration `014_admin_account_workflows.sql` est conçue pour la base SQLite existante; elle préserve les utilisateurs actuels et importe les demandes de changement d’adresse e-mail non expirées.
