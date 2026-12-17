# [DoliCar] [23.6.0] - Cartes grises par l'API - Véhicule dans le bon entrepôt

Description : les cartes grises se créent de nouveau par l'API, et une nouvelle carte grise met le véhicule dans l'entrepôt choisi.

## Améliorations & corrections

### Cartes grises

* « Nouvelle carte grise » mettait le véhicule en stock dans l'entrepôt par défaut, avant même que l'entrepôt soit choisi. La mise en stock attend maintenant la création du véhicule, dans l'entrepôt choisi, comme dans l'ajout rapide.
* Une recherche de plaque restée en brouillon reste lisible après un changement de fournisseur d'API d'immatriculation.

### API

* Créer ou modifier une carte grise par l'API REST se terminait par une erreur fatale : c'est corrigé.

## Testez les nouveautés maintenant

**Allez créer une carte grise sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.5.2](https://github.com/Evarisk/dolicar/compare/23.5.2...23.6.0) et 23.6.0

* [#655] [API] fix: créer ou modifier une carte grise par l'API ne plante plus [`57ad0f10`](https://github.com/Evarisk/dolicar/commit/57ad0f10)
* [#670] [CI] add: contrôle du jeton CSRF dans l'intégration continue [`0b2e33b0`](https://github.com/Evarisk/dolicar/commit/0b2e33b0)
* [#667] [RegistrationCertificateFr] fix: une recherche de plaque en attente reste lisible après un changement de fournisseur d'API [`30f56a09`](https://github.com/Evarisk/dolicar/commit/30f56a09)
* [#663] [RegistrationCertificateFr] fix: « Nouvelle carte grise » met le véhicule dans l'entrepôt choisi [`466690e7`](https://github.com/Evarisk/dolicar/commit/466690e7)
