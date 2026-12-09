# Taxi-brousse : application de gestion (Flight PHP + SQLite)

Projet en binôme, ITUniversity, décembre 2026. Étape actuelle : **authentification**.

## Prérequis
- PHP 8.1 ou plus, avec l'extension `pdo_sqlite`
- Composer

## Installation
```bash
composer install
php -S localhost:8000 -t public public/index.php
```
Ouvrir http://localhost:8000. La base `database/sqlite.db` est créée automatiquement et les
migrations SQL non encore appliquées de `database/migrations/` sont exécutées au démarrage.
Chaque migration est un fichier `.sql` numéroté ; ajoutez un nouveau fichier pour chaque changement
de schéma. Aucun compte n'est créé automatiquement.

Avec Apache (XAMPP), pointer le dossier `public/` comme racine du site ; `public/.htaccess` redirige tout vers `index.php`.

## Mot de passe oublié
La page `/forgot-password` envoie un lien de réinitialisation à durée limitée par le service `mail()` de PHP.
Configurez le serveur de courrier PHP ainsi que les variables d’environnement `AL_TRANS_MAIL_FROM`
(adresse expéditrice) et `AL_TRANS_APP_URL` (URL publique complète, par ex. `https://altrans.example`)
pour que l’envoi fonctionne en production. En local, sans serveur mail configuré, le formulaire reste
neutre mais aucun courrier ne peut être livré ; l’échec est enregistré dans le journal PHP. Les liens
expirent après 30 minutes et sont limités à trois demandes par compte et par heure.

## Premier compte administrateur
L'inscription publique crée toujours un compte `utilisateur`. Pour créer le premier administrateur,
lancez `php bin/create_first_admin.php` dans un terminal du projet ; le script demande le nom, l’e-mail
et le mot de passe (saisie masquée), puis crée le rôle `administrateur` sans exposer de secret dans l’URL.
Le script refuse de créer un second premier administrateur si un administrateur actif existe déjà.
Ensuite, connectez-vous et ouvrez `/admin` pour créer/désactiver les comptes et attribuer les rôles.

## Routes
| Méthode | Adresse | Rôle |
|---|---|---|
| GET | `/` | accueil public, trajets et tarifs consultables sans compte |
| GET | `/trajets` | raccourci vers la section trajets de l’accueil public |
| GET | `/utilisateur/trajets` | utilisateur connecté : consulter les trajets, filtrer par destination et voir les places disponibles |
| POST | `/utilisateur/reservations` | utilisateur : sélectionner des places et confirmer une réservation, jeton CSRF obligatoire |
| GET | `/tarifs` | raccourci vers la section tarifs de l’accueil |
| GET, POST | `/register` | visiteur : inscription (rôle `utilisateur` forcé côté serveur) |
| GET, POST | `/login` | visiteur : connexion |
| POST | `/logout` | connecté : déconnexion |
| GET | `/dashboard` | connecté |
| GET | `/admin` | administrateur seulement (sinon 403) |
| POST | `/admin/comptes/creer`, `/role`, `/statut` | administrateur, jeton CSRF obligatoire |
| GET | `/gestionnaire/tarifs` | gestionnaire : consulter, ajouter, modifier ou masquer les tarifs |
| POST | `/gestionnaire/tarifs/ajouter`, `/modifier`, `/statut` | gestionnaire, jeton CSRF obligatoire |
| POST | `/api/validate/register`, `/api/validate/login` | validation AJAX (JSON) |

## Autorisations par rôle
La matrice est centralisée dans `app/helpers/Auth.php` : le visiteur correspond à l’absence de session,
l’utilisateur et le gestionnaire peuvent gérer leurs propres commandes, le gestionnaire dispose en plus
des opérations (commandes globales, affectations, ressources, rapports et facturation), et l’administrateur
gère les comptes et les rôles. L’administrateur n’a pas les droits de
commande/gestionnaire. Les contrôles sont faits côté serveur. Les tarifs sont enregistrés dans SQLite,
modifiés depuis `/gestionnaire/tarifs` et affichés sur l’accueil lorsqu’ils sont actifs. Les trajets
affichés sur `/utilisateur/trajets` sont ceux programmés dans la base avec un véhicule et un chauffeur actifs.
L’utilisateur connecté peut choisir plusieurs places ; le tarif est recalculé côté serveur et les sièges
sont réservés dans une transaction. La planification des trajets, l’audit et les paramètres système
restent à développer.

## Structure
- `app/config/` : configuration, session, services, routes
- `app/controllers/AuthController.php` : inscription, connexion, déconnexion
- `app/helpers/Auth.php` : session, rôles (`requireRole`), jeton CSRF
- `app/services/Validator.php` : règles de validation (une seule source de vérité, serveur)
- `app/repositories/UserRepository.php` : requêtes SQL préparées
- `app/repositories/FareRepository.php` : lecture et modification des tarifs SQLite
- `app/repositories/TripRepository.php` : consultation des départs, places libres et réservations
- `app/views/trips/index.php` : recherche publique des trajets et interface de sélection des sièges
- `app/views/manager/fares.php` : interface de gestion des tarifs réservée au gestionnaire
- `app/model/Modelconnection.php` : connexion PDO SQLite
- `database/migrations/` : une migration SQL versionnée par fichier

## Choix de sécurité (à justifier avec sources dans la note de recherche)
- Mot de passe : `password_hash()` / `password_verify()`, jamais stocké en clair
- Session PHP native, cookie `HttpOnly` + `SameSite=Lax`, `session_regenerate_id()` à la connexion
- Jeton CSRF sur les formulaires qui modifient l'état (connexion, inscription, déconnexion)
- Requêtes préparées (pas d'injection SQL), échappement des sorties HTML
- Verrouillage temporaire après 5 échecs (15 min) : valeurs réglables dans `app/config/config.php`

## Points ouverts
- Mot de passe oublié par e-mail : nécessite la configuration d’un service mail PHP en production
- Valeurs de verrouillage et longueur minimale du mot de passe : à appuyer sur une source citée
