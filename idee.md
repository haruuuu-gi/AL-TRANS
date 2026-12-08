Page / action	Visiteur	Utilisateur	Gestionnaire	Administrateur
Accueil, présentation, tarifs	✅	✅	✅	✅
Connexion / mot de passe oublié	✅	–	–	–
Saisir une commande (course)	❌	✅	✅	❌
Voir/modifier/annuler ses commandes	❌	✅	✅	❌
Voir toutes les commandes	❌	❌	✅	❌
Affecter chauffeur / véhicule	❌	❌	✅	❌
Gérer chauffeurs, véhicules, tarifs	❌	❌	✅	❌
Statistiques, exports, facturation	❌	❌	✅	❌
Créer / désactiver des comptes	❌	❌	❌	✅
Attribuer / changer les rôles	❌	❌	❌	✅
Journal d'audit, paramètres système	❌	❌	❌	✅


Base de données : une table users avec un champ role (utilisateur, gestionnaire, administrateur). Le visiteur n'a pas de compte, c'est simplement l'absence de session.

Authentification : session sécurisée ou JWT, qui contient l'identifiant et le rôle de l'utilisateur.