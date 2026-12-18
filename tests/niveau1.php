<?php
declare(strict_types=1);

// Lancer : php tests/niveau1.php   (depuis le dossier du projet)
// Rejoue les 15 jeux d'essai du niveau 1 du TP, date du jour simulée : 2026-12-18.
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\DevisModel;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$jour = '2026-12-18';

// [n°, id bungalow, arrivée, départ, adultes, enfants, extraits de refus attendus (vide = accepté), libellé]
$essais = [
    [1,  1, '2027-02-10', '2027-02-13', 2, 1, ['Capacité dépassée'],    'Ylang 10->13 fév, 2/1 : capacité'],
    [2,  2, '2027-02-10', '2027-02-13', 2, 4, [],                       'Vanille 10->13 fév, 2/4 : accepté'],
    [3,  2, '2027-02-10', '2027-02-13', 2, 5, ['Capacité dépassée'],    'Vanille 2/5 : capacité (arrondi supérieur)'],
    [4,  2, '2027-02-10', '2027-02-13', 0, 1, ['au moins un adulte'],   'Vanille 0/1 : au moins un adulte'],
    [5,  2, '2027-02-30', '2027-03-04', 2, 0, ["pas une date valide"],  'Vanille 30 fév -> 4 mars : date invalide'],
    [6,  2, '2027-02-10', '2027-02-10', 2, 0, ['strictement après'],    'Vanille 10->10 fév : départ pas après arrivée'],
    [7,  2, '2027-02-10', '2027-03-13', 2, 0, ['maximum'],              'Vanille 10 fév -> 13 mars : plus de 30 nuits'],
    [8,  1, '2026-12-10', '2026-12-12', 2, 0, ['dans le passé'],        'Ylang 10->12 déc 2026 : arrivée dans le passé'],
    [9,  1, '2027-01-14', '2027-01-16', 2, 0, ['occupé'],               'Ylang 14->16 jan : occupé (Rasoa)'],
    [10, 1, '2027-01-13', '2027-01-15', 2, 0, ['occupé'],               'Ylang 13->15 jan : occupé (une nuit en commun)'],
    [11, 1, '2027-01-12', '2027-01-16', 2, 0, ['occupé'],               'Ylang 12->16 jan : occupé'],
    [12, 1, '2027-01-16', '2027-01-18', 2, 0, [],                       'Ylang 16->18 jan : accepté (arrivée le jour d\'un départ)'],
    [13, 2, '2027-03-02', '2027-03-04', 2, 0, ['fermeture'],            'Vanille 2->4 mars : fermeture'],
    [14, 2, '2027-02-27', '2027-03-01', 2, 0, [],                       'Vanille 27 fév -> 1er mars : accepté (départ le jour de la fermeture)'],
    [15, 2, '2027-03-08', '2027-03-10', 2, 0, [],                       'Vanille 8->10 mars : accepté (arrivée le jour de la réouverture)'],
];

$echecs = 0;
foreach ($essais as [$n, $id, $arrivee, $depart, $adultes, $enfants, $attendus, $libelle]) {
    $saisie = ['id_bungalow' => $id, 'arrivee' => $arrivee, 'depart' => $depart, 'adultes' => $adultes, 'enfants' => $enfants];
    $erreurs = DevisModel::verifier($db, $saisie, $jour);
    $texte = implode(' | ', $erreurs);
    $ok = count($erreurs) === count($attendus);
    foreach ($attendus as $extrait) {
        $ok = $ok && str_contains($texte, $extrait);
    }
    $echecs += $ok ? 0 : 1;
    printf("%s  %2d. %s\n", $ok ? 'OK    ' : 'ÉCHEC ', $n, $libelle);
    if (!$ok) {
        echo '           erreurs obtenues : ' . json_encode($erreurs, JSON_UNESCAPED_UNICODE) . "\n";
    }
}
echo $echecs === 0 ? "\nLes 15 essais passent.\n" : "\n$echecs essai(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);