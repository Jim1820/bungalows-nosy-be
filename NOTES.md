# Notes du binôme

**Binôme :** Faneva Mamisoa RATOVONIAINA (A) et Jimmy RANDRIAMBOLOLONA (B)
**Groupe / classe :** B / S5-P18

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | Validation de la demande (R1, R3, R4) | Disponibilité (R2) |
| 2 | Saisons, week-end, séjour minimal (R5 à R7) | Remises, taxe, acompte (R8 à R12) |
| 3 | Annulation (R13, R14) | Réservation sûre (R9, R15) |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

| Classe | Rôle |
|---|---|
| `Base.php` | Ouvre la connexion SQLite et initialise la base depuis `schema.sql` et `seed.sql` |
| `Dates.php` | Lire les dates strictement, calculer les écarts, ajouter des jours et énumérer les nuits |
| `DateModel.php` | Vérifier les dates, l'arrivée dans le passé, l'ordre des dates et les 30 nuits maximum |
| `CapaciteModel.php` | Vérifier au moins un adulte, les enfants négatifs, l'existence du bungalow et sa capacité |
| `DisponibiliteModel.php` | Compter les réservations confirmées chevauchantes et les fermetures en conflit avec une requête SQL |
| `SejourMinimalModel.php` | Calculer les minimums de 5 nuits à Noël, 3 nuits en haute saison ou 1 nuit |
| `TarifModel.php` | Déterminer les saisons, les majorations de week-end et le prix de chaque nuit |
| `FacturationModel.php` | Choisir les remises, compter les séjours terminés, calculer taxe, net, total et acompte |
| `DevisModel.php` | Enchaîner les validations puis produire les données du devis |
| `DevisController.php` | Recevoir la demande, appeler les modèles et transmettre les erreurs ou lignes au formulaire |
| `ReservationModel.php` | Enregistrer une réservation et protéger le contrôle-disponibilité-insertion avec `BEGIN IMMEDIATE` |
| `AnnulationModel.php` | Calculer les jours restants, la pénalité, le remboursement et le reste dû |
| `DateController.php` | Fournir un contrôle isolé des dates pour les étapes de développement |

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | `2027-02-30` avec `curl`, arrivée avant l'entrée | Retourner uniquement l'erreur de date invalide | `php tests/dates.php` |
| 2 | R2 | Ylang : 10 → 14 janvier puis 14 → 16 janvier | Pas de chevauchement, puisque le départ et l'arrivée sont sur le même jour | `php tests/disponibilite.php` |
| 3 | R2 | Ylang : 13 → 15 janvier pour Rasoa du 14 → 16 janvier | Refus : une nuit du 14 est commune aux deux séjours | `php tests/disponibilite.php` |
| 4 | R3 | Vanille : 2 adultes et 5 enfants | Refus : 2 adultes + 3 places d'enfants = 5 places pour une capacité de 4 | `php tests/capacite.php` |
| 5 | R4 | Séjour de 31 nuits | Refus : la durée dépasse les 30 nuits maximum | `php tests/duree.php` |
| 6 | R7 | 24 → 27 décembre : 3 nuits demandées | Refus : au moins une nuit Noël impose 5 nuits minimum | `php tests/sejour_minimal.php` |
| 7 | R8/R10 | 7 nuits avec une remise durée de 10 % et fidélité d'au moins 8 % | Retenir 10 % : la remise durée gagne à égalité ou dépasse la fidélité | `php tests/facturation.php` |
| 8 | R12 | Arrivée dans moins de 7 jours | Exiger le net entier comme acompte, sans arrondi au millier | `php tests/facturation.php`, exemple G |
| 9 | R14 | Arrivée du 10 août 2027 annulée 13 jours avant | Pénalité de 70 % : les seuils sont doublés en haute saison | `php tests/annulation.php` |
| 10 | R15 | Deux requêtes réservant exactement les mêmes nuits | La deuxième transaction est refusée après verrouillage ou vérification | `php concurrence.php` |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus | 0 % | Non applicable |
| 28 jours ou plus | Non applicable | 0 % |
| 7 à 13 jours | 30 % | Non applicable |
| 14 à 27 jours | Non applicable | 30 % |
| 2 à 6 jours | 70 % | Non applicable |
| 4 à 13 jours | Non applicable | 70 % |
| 0 à 1 jour | 100 % | Non applicable |
| 0 à 3 jours | Non applicable | 100 % |
| Arrivée dépassée | 100 % | 100 % |

## Réponses aux questions

1. La condition unique est `arrivée1 < départ2 AND arrivée2 < départ1`. Le premier séjour et le deuxième se chevauchent seulement si une nuit est commune. Les comparaisons sont strictes pour qu'un départ à J et une arrivée à J soient acceptés.

2. Un client quitte le bungalow le 14 janvier après sa dernière nuit du 13. Un nouveau client peut arriver le 14 janvier : les deux séjours n'ont aucune nuit en commun. Les arrivées/départs permettent de relouer le bungalow dès que le précédent est parti.

3. Dans l'exemple C, la remise de fidélité est calculée mais elle ne gagne pas face à la remise de longue durée : on parle de remises non cumulables. Dans l'exemple E, la fidélité n'est pas applicable dès que le séjour contient au moins une nuit de haute saison : elle est mise à zéro avant la comparaison.

4. La taxe est de 2 000 Ar par adulte et par nuit sur les 7 premières nuits seulement. Dans l'exemple F, il y a 2 adultes pendant 14 nuits : `2 × 2000 × 7 = 28 000 Ar`. Elle n'est pas remisée.

5. Le 14 juillet appartient à la saison moyenne, mais le 15 juillet appartient à la haute saison. Pour une annulation 13 jours avant l'arrivée, les seuils hors haute saison donnent 30 %, tandis que les seuils doublés donnent 70 % en haute saison.

6. Une suppression logique est nécessaire pour garder le numéro, le client, les dates, le net, la taxe, l'acompte, la pénalité, le remboursement et la date d'annulation. Un `DELETE` perdrait au minimum l'historique de l'annulation et les montants calculés nécessaires à la comptabilité.

7. Sans transaction, A vérifie que les nuits sont libres, puis B vérifie aussi les nuits libres avant qu'une insertion ait été faite. A insère sa réservation, puis B insère la sienne sur les mêmes nuits : une double réservation est obtenue. `BEGIN IMMEDIATE` fait prendre le verrou d'écriture dès le début, avant la vérification. Le second client attend ou est refusé selon l'état du verrou, puis ne peut pas insérer tant que la transaction du premier n'a pas été terminée.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.

1. **Symptôme :** une double réservation pouvait être possible si deux clients vérifiaient la disponibilité presque en même temps.
2. **Cause :** la vérification des nuits libres puis l'insertion étaient séparées et aucune transaction ne verrouillait l'écriture.
3. **Correction :** la méthode `ReservationModel::reserver()` a été modifiée pour démarrer `BEGIN IMMEDIATE`.
4. **Sécurité :** la vérification de disponibilité et l'insertion sont maintenant exécutées dans la même transaction.
5. **Preuve :** `php concurrence.php` vérifie le scénario sans verrou, avec verrou et après annulation ou exception.
