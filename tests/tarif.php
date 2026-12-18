<?php
declare(strict_types=1);

// Lancer : php tests/tarif.php   (depuis le dossier du projet)
// Vérifie la saison (R5), le week-end (R6), le prix d'une nuit et les sous-totaux des exemples du TP.
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\models\TarifModel;

const VANILLE = 180000;
const BAOBAB = 250000;

$echecs = 0;
function verifier(string $libelle, mixed $obtenu, mixed $attendu): void
{
    global $echecs;
    $ok = $obtenu === $attendu;
    $echecs += $ok ? 0 : 1;
    printf("%s  %s\n", $ok ? 'OK    ' : 'ÉCHEC ', $libelle);
    if (!$ok) {
        echo '           obtenu : ' . json_encode($obtenu) . ' ; attendu : ' . json_encode($attendu) . "\n";
    }
}

// R5 : saisons, bornes incluses
$saisons = [
    ['2027-01-01', 'haute'],   ['2027-01-05', 'haute'],   ['2027-01-06', 'basse'],
    ['2027-04-30', 'basse'],   ['2027-05-01', 'moyenne'], ['2027-07-14', 'moyenne'],
    ['2027-07-15', 'haute'],   ['2027-09-15', 'haute'],   ['2027-09-16', 'moyenne'],
    ['2027-11-30', 'moyenne'], ['2027-12-01', 'basse'],   ['2027-12-14', 'basse'],
    ['2027-12-15', 'haute'],   ['2027-12-31', 'haute'],
];
foreach ($saisons as [$nuit, $attendue]) {
    verifier("saison de la nuit du $nuit : $attendue", TarifModel::saison($nuit), $attendue);
}

// R6 : week-end = nuits du vendredi et du samedi
$weekEnds = [['2027-02-04', false, 'jeudi'], ['2027-02-05', true, 'vendredi'], ['2027-02-06', true, 'samedi'], ['2027-02-07', false, 'dimanche']];
foreach ($weekEnds as [$nuit, $attendu, $jourSemaine]) {
    verifier("$nuit ($jourSemaine) : week-end = " . ($attendu ? 'oui' : 'non'), TarifModel::estWeekEnd($nuit), $attendu);
}

// Prix d'une nuit, exemples du TP (Vanille, 180 000 Ar)
verifier('jeudi 4 février 2027 : 180 000', TarifModel::prixNuit(VANILLE, '2027-02-04'), 180000);
verifier('vendredi 5 février 2027 : 216 000 (week-end)', TarifModel::prixNuit(VANILLE, '2027-02-05'), 216000);
verifier('vendredi 16 juillet 2027 : 324 000 (haute saison x week-end)', TarifModel::prixNuit(VANILLE, '2027-07-16'), 324000);
verifier('arrondi : 25 Ar x 150 % = 37,5 donne 38 (0,5 vers le haut)', TarifModel::prixNuit(25, '2027-07-15'), 38);

// Sous-totaux des exemples du TP
$sejours = [
    ['A Vanille 4 -> 7 février 2027',        VANILLE, '2027-02-04', '2027-02-07',  3,  612000],
    ['B Vanille 8 -> 15 février 2027',       VANILLE, '2027-02-08', '2027-02-15',  7, 1332000],
    ['D Vanille 8 -> 13 février 2027',       VANILLE, '2027-02-08', '2027-02-13',  5,  936000],
    ['E Vanille 13 -> 18 juillet 2027',      VANILLE, '2027-07-13', '2027-07-18',  5, 1350000],
    ['F Baobab 1er -> 15 mars 2027',         BAOBAB,  '2027-03-01', '2027-03-15', 14, 3700000],
    ['G Baobab 1er -> 11 mars 2027',         BAOBAB,  '2027-03-01', '2027-03-11', 10, 2600000],
    ['H Vanille 28 déc. 2027 -> 3 jan. 2028', VANILLE, '2027-12-28', '2028-01-03',  6, 1728000],
];
foreach ($sejours as [$libelle, $base, $arrivee, $depart, $nuits, $sousTotal]) {
    $detail = TarifModel::prixDesNuits($base, $arrivee, $depart);
    verifier("$libelle : $nuits nuits", count($detail), $nuits);
    verifier("$libelle : sous-total $sousTotal", TarifModel::sousTotal($detail), $sousTotal);
}

echo $echecs === 0 ? "\nTous les cas passent.\n" : "\n$echecs cas en échec.\n";
exit($echecs === 0 ? 0 : 1);