# Journal de bord individuel

**Nom et prénom :** RANDRIAMBOLOLONA Jimmy
**Numéro étudiant :** ETU004068
**Binôme avec :** RATOVONIAINA Faneva Mamisoa (ETU004246)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 1 | 18/12 | 1 | Condition de chevauchement de deux périodes (R2), tableau de l'énoncé rempli à la main | b07d5cc04e4db49e5af099365c3ed1bc2aced462 | Tableau à la main : 10→14 / 14→16 non, 10→14 / 13→15 oui, 10→20 / 12→13 oui, 10→12 / 10→12 oui (4 cas sur 4) | Condition retenue : `arrivee < :depart AND depart > :arrivee`, comparaisons strictes pour accepter un départ et une arrivée le même jour |
| 2 | 18/12 | 1 | Requête SQL de disponibilité sur les réservations, `src/models/Disponibilite.php` (méthodes `conflits` et `estLibre`) | b07d5cc04e4db49e5af099365c3ed1bc2aced462 | Ylang 14→16, 13→15, 12→16 janvier : refus ; Ylang 16→18 janvier : accepté | Une seule requête SQL qui compte les lignes en conflit, paramètres liés, aucune boucle PHP. Filtre `statut = 'CONFIRMEE'` : une réservation annulée ne bloque plus |
| 3 | 18/12 | 1 | Prise en compte des fermetures dans la même requête | b07d5cc04e4db49e5af099365c3ed1bc2aced462 | Vanille 2→4 mars : refus ; 27 février→1er mars : accepté ; 8→10 mars : accepté | Mêmes bornes que les réservations : `debut` inclus, `fin` exclu |
| 4 | 18/12 | 1 | Paramètre optionnel pour ignorer une réservation précise | b07d5cc04e4db49e5af099365c3ed1bc2aced462 | Ylang 14→16 janvier en ignorant Rasoa : accepté ; 13→15 janvier en ignorant Rasoa : refus (Rakoto bloque encore) | Prévu pour la modification d'un séjour existant (tp-etudiant.md, niveau 1, point 3) |
| 5 | 18/12 | 1 | Textes de refus (`refus`) et script de tests `tests/disponibilite.php` | b07d5cc04e4db49e5af099365c3ed1bc2aced462 | `php tests/Disponibilite.php` : 23 vérifications, 0 échec | Texte distinct pour réservation et fermeture, les deux peuvent s'afficher ensemble (section 2.4) |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | | | |
| 2 | | | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
