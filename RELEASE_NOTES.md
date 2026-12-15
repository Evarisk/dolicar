# [DoliCar] [23.5.1] - Cartes grises actives dès leur création - Bon numéro de châssis après une recherche de plaque

Description : une carte grise créée après une recherche de plaque devient tout de suite un véhicule actif, avec le bon numéro de châssis. **Mise à jour recommandée pour toutes les instances qui utilisent la recherche de plaque.**

**Cette version demande Saturne 23.16.0 ou supérieur.**

## Améliorations & corrections

### Création d'une carte grise après une recherche de plaque

* **Ajout rapide** : la carte grise restait en « Brouillon », sans bouton pour l'activer. Elle est maintenant « Actif » dès le clic sur « Créer », et son service de réparation est créé si cette option est en place.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/0fe332d715a3ef9b1b2331e4250588769249bd10/dolicar-656/2-ajout-rapide-apres.png" alt="Fiche d'une carte grise après un ajout rapide : le statut Actif en haut à droite, la plaque, le produit et le numéro de châssis">

* **Formulaire « Nouvelle carte grise »** : « Créer » était refusé avec le message « Référence utilisée pour la création existe déjà ». La carte grise est maintenant créée, active et complète.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/0fe332d715a3ef9b1b2331e4250588769249bd10/dolicar-656/4-nouveau-apres.png" alt="Fiche d'une carte grise créée depuis le formulaire Nouvelle carte grise : statut Actif, numéro de châssis repris de la recherche">

* **Carte grise déjà bloquée en brouillon** : refaites l'ajout rapide sur sa plaque, elle devient active. Cette recherche ne consomme pas de jeton.

### Numéro de châssis

* Quand un numéro de châssis était déjà connu de Dolibarr, par exemple pour un véhicule supprimé puis recréé, l'ajout rapide pouvait rattacher la carte grise au numéro d'un autre véhicule. Le formulaire « Nouvelle carte grise », lui, en inventait un nouveau. Le bon numéro est maintenant repris. Les fiches déjà créées ne sont pas corrigées : en cas de doute, vérifiez leur numéro de châssis.
* Avec immatriculationapi.com, le formulaire « Nouvelle carte grise » restait vide quand la réponse ne contenait pas de numéro de châssis. Il est maintenant prérempli, avec un numéro provisoire.

## Testez les nouveautés maintenant

**Allez tester l'ajout rapide d'une carte grise sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.5.0](https://github.com/Evarisk/dolicar/compare/23.5.0...23.5.1) et 23.5.1

* [#656] [RegistrationCertificateFr] fix: la recherche de plaque garde le bon numéro de châssis [`58bdd9c3`](https://github.com/Evarisk/dolicar/commit/58bdd9c3)
* [#656] [RegistrationCertificateFr] fix: la carte grise créée après une recherche de plaque devient active [`903612cf`](https://github.com/Evarisk/dolicar/commit/903612cf)
