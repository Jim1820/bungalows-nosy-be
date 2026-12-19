# Journal de bord individuel

**Nom et prénom :** RATOVONIAINA Faneva Mamisoa
**Numéro étudiant :** ETU004246
**Binôme avec :** RANDRIAMBOLOLONA Jimmy (ETU004068)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 |18/12 13h05 | 1 | Validation des dates | `6f75552` | tests/dates.php | lecture stricte du format |
| 2 |18/12 13h30 |1| Contrôle de capacité et d'adulte (R3, R4) | `92c6a1a`| tests/capacite.php et php tests/duree.php  | date invalide : ignorée ici, sans erreur fatale |
| 3 |18/12 14h40 | 1 | Route `POST /devis`, affichage des refus  | `4aa3ad0`| php tests/niveau1.php | une arrivée le jour d'un départ doit être acceptée, parce que le client précédent quitte le bungalow le matin et le suivant arrive l'après-midi. Sinon, le bungalow resterait vide une nuit entière pour rien.|
| 4 |  18/12 15h15 | 2 | R5 + R6 : saison et week-end (prix d'une nuit) | `cdc82b6` | tests/tarif.php | Il couvre les bornes des saisons (14 dates), les week-ends, les 3 prix du TP (180 000, 216 000, 324 000), l'arrondi du demi vers le haut, et les sous-totaux des exemples A, B, D, E, F, G et H (par exemple A = 612 000 et F = 3 700 000).| 
| 5 |  18/12 15h27 | 2 | Le séjour minimal (R7) | `1ecd7a8` | tests/sejour_minimal.php |  |
| 6 |  18/12 16h05 | 3 |  R13 et R14 : Pénalité d'annulation et arrivee En Haute Saison| `1a82b86` | tests/annulation.php | annulation |
| 7 |19/12/2026 07h10|Application de R14 : seuils d’annulation doublés en haute saison| 3 |`737832a`|php tests/annulation.php : cas 28, 27, 14, 13, 4, 3 jours ; toute vérification est OK|La pénalité dépend de la nuit d’arrivée : elle utilise les seuils 28/14/4 seulement si l’arrivée est en haute|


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
| 1 | `niveau-1` | `9fe3489` |
| 2 | `niveau-2` | `0682a47` |
| 3 | `niveau-3` | `675cc6a` |
