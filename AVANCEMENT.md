# Avancement du projet AL TRANS

## Récapitulatif des travaux

### Application et authentification
- Application PHP avec Flight et base SQLite.
- Classes de l’application chargées via l’autoload Composer.
- Connexion, inscription, déconnexion, sessions sécurisées et jetons CSRF.
- Validation des formulaires côté serveur et validation AJAX.
- Affichage temporaire du mot de passe avec le bouton œil.
- Parcours « mot de passe oublié » et réinitialisation par lien à usage unique. L’envoi réel des e-mails nécessite la configuration d’un service mail PHP en production.

### Visiteur et autorisations
- L’accueil, les trajets et les tarifs sont consultables sans compte ni session.
- Les visiteurs ne peuvent pas créer de commande.
- Les utilisateurs et gestionnaires peuvent gérer leurs propres commandes (fonctionnalité à développer).
- Le gestionnaire a accès à la gestion des tarifs et aux fonctions opérationnelles prévues.
- L’administrateur gère les comptes et les rôles.
- Les pages et traitements protégés vérifient les autorisations côté serveur. Les formulaires sensibles utilisent CSRF.

### Tarifs et SQLite
- Les migrations SQL sont stockées dans `database/migrations/` et sont exécutées une seule fois.
- La migration `004_create_fares.sql` crée la table `fares` et ajoute les 14 destinations/prix fournis.
- L’accueil affiche les tarifs actifs depuis SQLite.
- Le gestionnaire peut ajouter une destination, modifier son prix ou masquer/réafficher un tarif depuis `/gestionnaire/tarifs`.

### Administration des comptes
- Le panneau `/admin` permet à l’administrateur de créer des comptes, attribuer les rôles `utilisateur`, `gestionnaire` ou `administrateur`, et activer/désactiver les comptes.
- Un administrateur ne peut pas se rétrograder ni désactiver son propre compte depuis ce panneau.
- Le système protège le dernier compte administrateur actif contre la rétrogradation et la désactivation.

## À faire maintenant : créer le premier administrateur

Dans un terminal, depuis le dossier racine du projet, lancer :

```text
php bin/create_first_admin.php
```

Le script demande le nom, l’adresse e-mail, puis le mot de passe et sa confirmation. La saisie du mot de passe est masquée dans le terminal. Il crée le compte avec le rôle `administrateur` dans la base SQLite configurée.

Ensuite :
1. Démarrer l’application si elle ne tourne pas encore.
2. Ouvrir `/login` et se connecter avec le compte créé.
3. Ouvrir `/admin` pour gérer les comptes et leurs rôles.
4. Ouvrir `/gestionnaire/tarifs` avec un compte gestionnaire pour administrer les prix.

Le script de premier administrateur refuse de créer un nouveau compte si un administrateur actif existe déjà.

## Vérifications effectuées
- Syntaxe des fichiers PHP contrôlée avec `php -l`.
- Migrations et lectures/écritures SQLite vérifiées sur une base temporaire.
- Tests de création, modification et désactivation des tarifs.
- Tests de création des comptes, changement de rôle/statut et protection du dernier administrateur.
- Accès anonyme aux pages et traitements administratifs redirigé vers la connexion.

## À compléter plus tard
- Développer les écrans de commande, gestion des trajets, affectations, chauffeurs, véhicules, facturation et statistiques.
- Configurer le service e-mail PHP et les variables `AL_TRANS_MAIL_FROM` et `AL_TRANS_APP_URL` pour la réinitialisation des mots de passe en production.
- Ajouter les informations réelles de trajets et horaires.
