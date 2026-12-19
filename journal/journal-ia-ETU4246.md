# Journal d'usage de l'IA individuel

**Nom et prénom :** RATOVONIAINA Faneva Mamisoa
**Numéro étudiant :** ETU004246
**Binôme avec :** RANDRIAMBOLOLONA Jimmy (ETU004068)

## Règle

L'usage d'un assistant IA est **autorisé, à condition de le déclarer** dans ce journal. Vous restez responsable du code livré : vous devez pouvoir l'expliquer et le modifier en séance.

À déclarer : chaque échange qui a influencé le code, les jeux d'essai, la table de décision, les notes ou les réponses aux questions. Une ligne par échange important (pas par message). Si vous n'avez pas utilisé d'IA, écrivez-le en une phrase dans la section « Journal ».

## Mode d'emploi

Copiez ce modèle sous le nom `journal-ia-ETU` suivi de **votre** numéro, par exemple `journal/journal-ia-ETU1234.md`. Chaque personne du binôme tient son propre fichier. Validez-le et poussez-le avec le reste (`git push`) : il fait partie du dépôt public.

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12/2026 13h05 | GitHub Copilot | Implémenter R1 dans `DateModel` : format strict, vraie date, arrivée dans le passé et départ après l'arrivée | Gardée avec modifications | J'ai ajouté la vérification séparée de la date du jour, limité les contrôles de durée après validation des dates et retenu des messages d'erreur compréhensibles | Création et exécution de `tests/dates.php` : format, 30 février, arrivée passée, même date de départ | `6f75552` |
| 2 | 18/12/2026 13h30 | GitHub Copilot | Implémenter R3 et R4 dans `CapaciteModel` : adulte obligatoire, enfants arrondis à la place supérieure et 30 nuits maximum | Gardée avec modifications | J'ai séparé les contrôles de capacité et de durée, vérifié le bungalow existant et cumulé les erreurs possibles | Création et exécution de `tests/capacite.php` et `tests/duree.php` | `92c6a1a` |
| 3 | 18/12/2026 14h40 | GitHub Copilot | Compléter `POST /devis` et relier les contrôles de date, capacité, durée et disponibilité | Modifiée | J'ai contrôlé l'ordre imposé par le TP : dates invalides seules, puis durée/adulte/capacité, puis séjour minimal/disponibilité | Création et exécution de `tests/niveau1.php` ; vérification des jeux d'essai du niveau 1 | `4aa3ad0` |
| 4 | 18/12/2026 15h15 | Claude, Claude Sonnet (Medium) | Implémenter R5 et R6 dans `TarifModel` : saison par nuit, week-end multiplicatif et arrondi entier | Gardée avec modifications | J'ai vérifié les bornes incluses, le calcul sur la date du soir et remplacé les nombres à virgule par des calculs entiers | Création et exécution de `tests/tarif.php` : exemples A, B, D, E, F, G, H et les trois prix de référence | `cdc82b6` |
| 5 | 18/12/2026 15h27 | Claude, Claude Sonnet (Medium) | Implémenter R7 dans `SejourMinimalModel` : 5 nuits à Noël, 3 en haute saison, sinon 1 | Gardée | J'ai conservé la règle la plus forte et exclu le jour de départ de la liste des nuits | Création et exécution de `tests/sejour_minimal.php` : 24→27 décembre refusé, 14→16 juillet refusé, 20→23 décembre accepté | `1ecd7a8` |
| 6 | 18/12/2026 16h05 | Claude, Claude Sonnet (Medium) | Implémenter R13 dans `AnnulationModel` : paliers, arrondi, remboursement et reste dû | Modifiée | J'ai conservé les montants entiers, vérifié les paliers de chaque côté des seuils et ajouté les résultats au journal | Création et exécution de `tests/annulation.php` : paliers R13, arrondi, remboursement, reste dû et jeu Rakoto | `1a82b86` |
| 7 | 19/12/2026 07h22 | Claude, Claude Sonnet (Medium) avec GitHub Copilot | Compléter R14 dans `AnnulationModel` : seuils doublés seulement quand la nuit d'arrivée est en haute saison | Gardée avec modifications | J'ai ajouté un paramètre `hauteSaison`, utilisé `TarifModel::saison()` sur la date d'arrivée et étendu les cas de test | Mise à jour et exécution de `tests/annulation.php` : 28/27/14/13/4/3 jours, jeu Vanille du 10 août et différence 14 juillet/15 juillet | `737832a` |

## Bilan personnel (trois à cinq lignes)

1. L'IA a proposé à certaines étapes des calculs trop généraux ; je les ai vérifiés avec les bornes exactes du TP, les arrondis entiers et les jeux d'essai.
2. J'ai compris qu'une date du soir représente une nuit, que le jour de départ n'est pas compté et que les bornes incluses ou exclues doivent être vérifiées manuellement.
3. Je sais expliquer R1, R3, R4, R5, R6, R7, R13 et R14 : formats de date, capacité, durée, saison, week-end, séjour minimal et pénalités d'annulation.
4. Je sais distinguer une remise non cumulée d'une remise non applicable et expliquer pourquoi R14 dépend uniquement de la nuit d'arrivée.

## Déclaration

- [x] Ce journal est complet : tous les usages personnels de l'IA qui ont influencé ma partie y figurent.
- [x] Je peux expliquer les modèles et contrôleurs  mais j'ai besoin de documentation.
- [x] Je ne peux pas expliquer les tests.
