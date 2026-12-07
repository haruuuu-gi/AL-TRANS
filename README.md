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
Ouvrir http://localhost:8000. La base `database/sqlite.db` est créée automatiquement au premier
lancement à partir de `database/schema.sql` (tables seulement, aucun compte).

Avec Apache (XAMPP), pointer le dossier `public/` comme racine du site ; `public/.htaccess` redirige tout vers `index.php`.

## Premier compte administrateur
L'inscription crée toujours un compte `utilisateur`. Pour obtenir un administrateur, inscrivez-vous puis exécutez une fois :
```sql
UPDATE users SET role = 'administrateur' WHERE email = 'votre@email.mg';
```

## Routes
| Méthode | Adresse | Rôle |
|---|---|---|
| GET | `/` | redirige vers `/login` ou `/dashboard` |
| GET, POST | `/register` | visiteur : inscription (rôle `utilisateur` forcé côté serveur) |
| GET, POST | `/login` | visiteur : connexion |
| POST | `/logout` | connecté : déconnexion |
| GET | `/dashboard` | connecté |
| GET | `/admin` | administrateur seulement (sinon 403) |
| POST | `/api/validate/register`, `/api/validate/login` | validation AJAX (JSON) |

## Structure
- `app/config/` : configuration, session, services, routes
- `app/controllers/AuthController.php` : inscription, connexion, déconnexion
- `app/helpers/Auth.php` : session, rôles (`requireRole`), jeton CSRF
- `app/services/Validator.php` : règles de validation (une seule source de vérité, serveur)
- `app/repositories/UserRepository.php` : requêtes SQL préparées
- `app/model/Modelconnection.php` : connexion PDO SQLite
- `database/schema.sql` : schéma de la base

## Choix de sécurité (à justifier avec sources dans la note de recherche)
- Mot de passe : `password_hash()` / `password_verify()`, jamais stocké en clair
- Session PHP native, cookie `HttpOnly` + `SameSite=Lax`, `session_regenerate_id()` à la connexion
- Jeton CSRF sur les formulaires qui modifient l'état (connexion, inscription, déconnexion)
- Requêtes préparées (pas d'injection SQL), échappement des sorties HTML
- Verrouillage temporaire après 5 échecs (15 min) : valeurs réglables dans `app/config/config.php`

## Points ouverts
- Mot de passe oublié par e-mail (niveau 3) : la table `password_resets` est prête, le code reste à écrire
- Valeurs de verrouillage et longueur minimale du mot de passe : à appuyer sur une source citée
