# [DoliCar] [23.4.0] - Garanties des factures suivies sur la fiche du véhicule - Service de réparation par véhicule

Description : Les garanties d'une facture client ou fournisseur s'enregistrent dans un onglet « Garanties », avec leur date de fin et leur certificat, et la fiche du véhicule les rassemble. Chaque véhicule peut aussi recevoir son propre service de réparation, les événements de son historique prennent photos et fichiers, l'ajout rapide pose des tags sur le nouveau client, et le carnet de bord public s'installe comme une application sur le téléphone.

**Cette version demande Saturne 23.13.0 ou supérieur.**

## Nouvelles fonctionnalités et innovations

### Garanties des factures

* **Un onglet « Garanties »** sur les factures clients et les factures fournisseurs : pour chaque garantie, un libellé, une date de fin et un ou plusieurs certificats joints (PDF, image…). La loupe ouvre l'aperçu du certificat, la corbeille supprime la garantie. Une garantie expirée est signalée par une icône d'avertissement.
* Ajouter ou supprimer une garantie demande le droit de créer et modifier les factures (clients ou fournisseurs, selon la facture) ; le droit de lecture suffit pour les consulter.
* Une facture clonée ne reprend pas les garanties de la facture d'origine.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/refs/heads/assets/release-23.4.0/invoice-warranties.png" alt="Onglet Garanties de la facture fournisseur brouillon (PROV410), réf. fournisseur FV-2026-1187, tiers Freinage Vauban : deux garanties, Plaquettes et disques de frein avant jusqu'au 09/12/2028 avec le certificat garantie-freinage-avant.pdf, et Batterie 12 V 60 Ah jusqu'au 09/12/2029 avec le certificat garantie-batterie.pdf, chacune avec sa loupe d'aperçu et sa corbeille, puis la ligne d'ajout : libellé, date de fin, bouton trombone pour joindre le certificat et bouton Ajouter">

* **Les garanties du véhicule sur sa fiche** : la fiche carte grise affiche un bloc « Garanties du véhicule » qui reprend les garanties des factures de son historique (facture client remontée dans l'historique à sa validation, facture ou facture fournisseur rattachée à un événement du véhicule). Le bloc indique leur nombre et commence par les fins de garantie les plus lointaines ; une garantie en cours porte une coche verte, une garantie expirée est grisée avec une icône d'avertissement. L'icône de la facture mène à la facture, la loupe ouvre le certificat. Un véhicule sans garantie n'affiche pas le bloc.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/refs/heads/assets/release-23.4.0/vehicle-warranties.png" alt="Fiche de la carte grise GK-527-RV, état Actif, tiers Taxis Bellevue, produit Renault_Clio, numéro de châssis VF1RJA00068527014, kilométrage actuel 84 250 km, avec le bloc Garanties du véhicule (2) : Batterie 12 V 60 Ah, coche verte, 09/12/2029, et Plaquettes et disques de frein avant, coche verte, 09/12/2028, chacune précédée de l'icône de sa facture et suivie de la loupe d'aperçu du certificat">

### Service de réparation par véhicule

* **Un service dédié à chaque véhicule**, pour porter ses réparations dans les commandes fournisseur : le coût d'une réparation reste rattaché au véhicule pour lequel elle a été faite. Le réglage « Créer un service de réparation par véhicule » se trouve dans la configuration de DoliCar, onglet « Réglages », section « Service de réparation par véhicule ». Il est désactivé par défaut et demande le module Services.
* Une fois le réglage activé, le service est créé à l'enregistrement d'une carte grise, y compris depuis l'ajout rapide, ou à la prochaine modification d'un véhicule qui n'en a pas encore. Sa référence et sa description suivent deux masques, avec les champs `{PLAQUE}` (immatriculation) et `{VIN}` (numéro de série) : par défaut `DIVREP-{PLAQUE}-{VIN}` et « Divers réparation sur le véhicule : {PLAQUE} {VIN} ». Un véhicule sans numéro de série donne une référence sans tiret en trop.
* Le service est ouvert à la vente et à l'achat, avec le taux de TVA par défaut du pays de la société et les comptes comptables par défaut des services du module Comptabilité. Compléter plus tard le numéro de série du véhicule renomme son service au lieu d'en créer un second.
* **« Générer les services manquants »** crée le service des véhicules enregistrés avant l'activation du réglage, sauf les brouillons et les véhicules archivés. Les véhicules qui en ont déjà un ne changent pas.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/refs/heads/assets/release-23.4.0/repair-service-setup.png" alt="Section Service de réparation par véhicule de la configuration de DoliCar : interrupteur Créer un service de réparation par véhicule (À la création d'une carte grise, un service dédié au véhicule est créé automatiquement pour porter les réparations dans les commandes fournisseur), champs Référence du service DIVREP-{PLAQUE}-{VIN} et Description du service Divers réparation sur le véhicule : {PLAQUE}…, avec les champs disponibles {PLAQUE} et {VIN}, boutons Enregistrer et Générer les services manquants">

### Historique du véhicule : photos et fichiers

* Le formulaire **« Ajouter un événement véhicule »** gagne une ligne « Photos et fichiers » : prendre une photo (l'appareil photo s'ouvre directement sur téléphone), choisir des photos existantes, ou joindre un fichier, comme un devis ou un bon d'intervention. Une photo passe par l'éditeur de photo avant d'être ajoutée.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/refs/heads/assets/release-23.4.0/vehicle-event-form.png" alt="Formulaire Ajouter un événement véhicule : Type d'événement, Date 09/12/2026 avec le lien Maintenant, Kilométrage en km, Note, et la nouvelle ligne Photos et fichiers avec trois boutons : appareil photo, choix de photos et trombone pour joindre un fichier">

* Une **colonne « Photos et fichiers »** dans le tableau de l'historique : les miniatures s'ouvrent dans la visionneuse, les documents sont listés en liens. Les photos envoyées depuis le carnet de bord public avec une réparation ou un signalement de problème y apparaissent aussi.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/refs/heads/assets/release-23.4.0/vehicle-history.png" alt="Historique du véhicule : événement Révision du 09/12/2026 à 84 250 km, note Remplacement des plaquettes et disques avant, batterie neuve., créé par userai, document lié la facture fournisseur (PROV410) de 378,48 EUR, et dans la colonne Photos et fichiers la miniature d'une photo de disque de frein et le lien bon-intervention.pdf">

### Ajout rapide d'une carte grise

* **Prestataire d'API fixé par les réglages** : la recherche de plaque utilise toujours l'API choisie dans la configuration de DoliCar, affichée en lecture seule dans l'en-tête de l'étape 1. Le menu qui permettait d'en changer à chaque recherche disparaît.
* **Tags du nouveau tiers** : dans le bloc « Ou créer un nouveau tiers », un champ « Tags/catégories clients/prosp. » sous « Email ». Les tags choisis sont posés sur le tiers à sa création (module Catégories actif et droit de lecture des tags).

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/refs/heads/assets/release-23.4.0/quickcreation.png" alt="Étape 1 de l'ajout rapide : bloc Numéro d'immatriculation (A) avec le prestataire API immatriculationapi.com affiché en lecture seule dans l'en-tête et la plaque GK-527-RV saisie, bloc Client / Tiers avec Tiers existant vide puis, sous Ou créer un nouveau tiers, le nom Taxis Bellevue, Client, Téléphone, Email et le champ Tags/catégories clients/prosp. avec les tags Flotte professionnelle et Taxi / VTC, bouton Lancer la recherche">

### Carnet de bord public : installer l'application

* L'écran de saisie de la plaque propose un bandeau **« Installer l'application »** : le bouton « Installer » ajoute DoliCar à l'écran d'accueil du téléphone, pour ouvrir le carnet de bord comme une application. Sur iPhone ou avec Firefox, qui n'installent pas d'un bouton, une fiche explique la marche à suivre. La croix referme le bandeau, qui n'apparaît pas dans l'application installée.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/dolicar/refs/heads/assets/release-23.4.0/public-pwa-install.png" width="32%" alt="Carnet de bord public sur téléphone : en-tête DoliCar Carnet de bord public du véhicule, bandeau bleu Installer l'application, Ouvrez DoliCar directement depuis votre écran d'accueil, avec le bouton Installer et la croix, puis la carte Saisir la plaque d'immatriculation avec le champ AB-123-CD et le bouton Continue">

## Améliorations & corrections

### Liste des cartes grises

* La colonne « Numéro d'immatriculation (A) », qui répétait la référence, est masquée par défaut. Elle reste proposée dans le sélecteur de colonnes.
* Les colonnes ne gardent plus les largeurs minimales du formulaire : les textes longs sont tronqués comme dans les listes de Dolibarr.
* **Colonnes de contrôle DigiQuali** : elles reprennent aussi les contrôles rattachés au numéro de série du véhicule, comme ceux créés depuis le raccourci de contrôle de la fiche ou depuis le carnet de bord public, et plus seulement ceux de la carte grise. Un contrôle rattaché aux deux n'est compté qu'une fois.

### Devis, commandes et factures

* **Note publique conservée** : à la création d'un devis, d'une commande ou d'une facture avec carte grise, puis à chaque changement de carte grise ou de kilométrage, DoliCar remplaçait toute la note publique : la note du client ou le texte saisi à la main disparaissait des PDF. Le bloc véhicule est maintenant mis à jour à sa place, ou ajouté en tête de la note s'il n'y est pas encore.
* **Date de première immatriculation** : changer la carte grise d'un document vidait sa date de première immatriculation. Elle reprend celle de la nouvelle carte grise.

### Carnet de bord public

* **Heures justes** : sur un serveur à l'heure de Paris, départ, retour et réparation étaient enregistrés avec une heure d'avance (deux en été). L'heure enregistrée est celle saisie.
* Le libellé « Carnet de bord public du véhicule » est corrigé : il était écrit « publique ».
* Les contrôles renforcés publiés en 23.3.1 (plaque recherchée, entité du lien, signature du conducteur) font partie de cette version.

### Stabilité

* Plus d'avertissement PHP quand un autre module, comme ExternalAccess, déclenche un événement que DoliCar ne traite pas.
* **Saturne introuvable** : le message d'erreur indique maintenant où installer Saturne, dans le même dossier que DoliCar (en général `custom/`), ou à côté de sa cible si DoliCar est un lien symbolique.

## Testez les nouveautés maintenant

**Allez tester les garanties d'une facture et leur suivi sur la fiche du véhicule sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.3.1](https://github.com/Evarisk/dolicar/compare/23.3.1...23.4.0) et 23.4.0

* [#642] [QuickCreation] feat: prestataire d'API des réglages seulement, tags du nouveau tiers [`e91f41f8`](https://github.com/Evarisk/dolicar/commit/e91f41f8)
* [#643] [PWA] add: bouton « Installer l'application » sur l'accueil du carnet de bord [`2ada8de9`](https://github.com/Evarisk/dolicar/commit/2ada8de9)
* [#640] [Extrafields] fix: changer la carte grise d'un document garde sa date de première immatriculation [`5a3bf00c`](https://github.com/Evarisk/dolicar/commit/5a3bf00c)
* [#328] [Note] fix: le bloc véhicule rejoint la note publique au lieu de la remplacer [`35c8ccde`](https://github.com/Evarisk/dolicar/commit/35c8ccde)
* [#274] [Logbook] fix: dates du carnet de bord public lues dans le fuseau du serveur [`b526bbbf`](https://github.com/Evarisk/dolicar/commit/b526bbbf)
* [#636] [Saturne] fix: message explicite quand l'amorçage ne trouve pas Saturne [`4ec6b0e5`](https://github.com/Evarisk/dolicar/commit/4ec6b0e5)
* [Public] fix: recherche du véhicule par immatriculation et entité du lien contrôlées [`36e70d52`](https://github.com/Evarisk/dolicar/commit/36e70d52)
* [VehicleLogbook] fix: signature du carnet de bord public enregistrée seulement si c'est une image [`050f668a`](https://github.com/Evarisk/dolicar/commit/050f668a)
* [#629] [RegistrationCertificateFr] feat: colonne « Numéro d'immatriculation (A) » masquée par défaut dans la liste, elle répète la référence [`e8ca1c25`](https://github.com/Evarisk/dolicar/commit/e8ca1c25)
* [#626] [RegistrationCertificateFr] fix: colonnes de la liste sans les largeurs minimales du formulaire, tronquées comme dans les listes du cœur [`32bc633d`](https://github.com/Evarisk/dolicar/commit/32bc633d)
* [#619] [RegistrationCertificateFr] fix: colonnes de contrôle de la liste nourries par les contrôles de la carte grise et de son lot (VIN) [`800939ea`](https://github.com/Evarisk/dolicar/commit/800939ea)
* [#622] [Trigger] fix: plus d'avertissement sur un événement sans « _ » ou dont l'objet n'est pas un CommonObject [`49ce5eeb`](https://github.com/Evarisk/dolicar/commit/49ce5eeb)
* [#621] [Readme] docs: lien « Projet GitHub » vers Evarisk/dolicar, plus vers l'ancien dépôt Eoxia/Dolicar [`c8b9610f`](https://github.com/Evarisk/dolicar/commit/c8b9610f)
* [#620] [Langs] fix: « Carnet de bord public du véhicule », public au masculin [`134c2ae7`](https://github.com/Evarisk/dolicar/commit/134c2ae7)
* [#475] [Invoice] rework: move the warranties to their own invoice tab [`d9c6f642`](https://github.com/Evarisk/dolicar/commit/d9c6f642)
* [#475] [VehicleRepairService] remove: vat rate and accounting code settings [`264d608f`](https://github.com/Evarisk/dolicar/commit/264d608f)
* [#475] [VehicleRepairService] add: settings action to create the services of an existing fleet [`338d67bf`](https://github.com/Evarisk/dolicar/commit/338d67bf)
* [#475] [DoliCar] fix: review findings on the repair service, event medias and warranties [`cf45c068`](https://github.com/Evarisk/dolicar/commit/cf45c068)
* [#475] [Invoice] feat: warranties on supplier invoices [`91c8e3ef`](https://github.com/Evarisk/dolicar/commit/91c8e3ef)
* [#475] [RegistrationCertificateFr] rework: compact warranties block with document preview [`fd40143d`](https://github.com/Evarisk/dolicar/commit/fd40143d)
* [#475] [Invoice] rework: attach warranty certificates with the saturne media block [`4db817b9`](https://github.com/Evarisk/dolicar/commit/4db817b9)
* [#475] [Invoice] rework: move the warranties block inside the card table [`ccaef45d`](https://github.com/Evarisk/dolicar/commit/ccaef45d)
* [#475] [RegistrationCertificateFr] feat: list the vehicle warranties from its history invoices [`835a7c4a`](https://github.com/Evarisk/dolicar/commit/835a7c4a)
* [#475] [DoliCar] feat: vehicle repair service, event medias and invoice warranties [`a384225e`](https://github.com/Evarisk/dolicar/commit/a384225e)
