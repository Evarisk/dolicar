# [DoliCar] [23.5.2] - Une seule unité en stock par véhicule ajouté

Description : un véhicule créé par l'ajout rapide est compté une seule fois en stock, même quand la recherche de plaque ne donne pas son numéro de châssis. **Mise à jour recommandée pour toutes les instances qui utilisent la recherche de plaque.**

**Cette version demande Saturne 23.16.0 ou supérieur.**

## Améliorations & corrections

### Stock des véhicules créés par l'ajout rapide

* **Véhicule sans numéro de châssis** : il était compté deux fois en stock, parfois dans deux entrepôts différents. Il a maintenant une seule unité, dans l'entrepôt choisi.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/b4212ea6d15d7dc67e03b6268b7274f1bd7a1646/dolicar-661/2-stock-apres.png" alt="Mouvements de stock d'un véhicule après un ajout rapide : une seule ligne, quantité +1">

* **Recherche de plaque abandonnée, puis reprise** : le véhicule était créé sans aucune unité en stock. Il reçoit maintenant la sienne.
* **Véhicules déjà créés** : leur stock n'est pas corrigé par la mise à jour. Si un véhicule compte deux unités, retirez celle en trop avec « Corriger le stock », dans l'onglet « Stock » de son produit.

## Testez les nouveautés maintenant

**Allez tester l'ajout rapide d'une carte grise sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.5.1](https://github.com/Evarisk/dolicar/compare/23.5.1...23.5.2) et 23.5.2

* [#661] [RegistrationCertificateFr] fix: une seule unité en stock pour un véhicule sans numéro de châssis [`ad7686a9`](https://github.com/Evarisk/dolicar/commit/ad7686a9)
