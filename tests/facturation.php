<?php
declare(strict_types=1);

// Jeux d'essai de la facturation, remise de longue durée (R8). Lancer : php tests/facturation.php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\FacturationModel;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));

/** Aide de test seulement : prix des nuits selon R5 et R6 (en production, c'est le travail de la personne A). */
function nuitsDeTest(int $base, string $arrivee, string $depart): array
{
    $liste = [];
    foreach (Dates::nuits($arrivee, $depart) as $nuit) {
        $md = substr($nuit, 5);
        $haute = ($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05';
        $moyenne = ($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30');
        $saison = $haute ? 150 : ($moyenne ? 120 : 100);
        $jourSemaine = (int) Dates::lire($nuit)->format('N');
        $weekEnd = in_array($jourSemaine, [5, 6], true) ? 120 : 100;
        $liste[] = ['nuit' => $nuit, 'prix' => intdiv($base * $saison * $weekEnd + 5000, 10000), 'haute' => $haute];
    }
    return $liste;
}

$ok = 0;
$ko = 0;
$egal = function (string $nom, mixed $attendu, mixed $obtenu) use (&$ok, &$ko): void {
    $bon = $attendu === $obtenu;
    $bon ? $ok++ : $ko++;
    printf("%s  %s (attendu %s, obtenu %s)\n", $bon ? 'OK ' : 'KO ', $nom, json_encode($attendu), json_encode($obtenu));
};

// Remise de longue durée (R8) : [nom, base, arrivée, départ, sous-total, %, remise, net]
$exemples = [
    ['A (3 nuits)',  180000, '2027-02-04', '2027-02-07',  612000,  0,      0,  612000],
    ['B (7 nuits)',  180000, '2027-02-08', '2027-02-15', 1332000, 10, 133200, 1198800],
    ['F (14 nuits)', 250000, '2027-03-01', '2027-03-15', 3700000, 15, 555000, 3145000],
    ['G (10 nuits)', 250000, '2027-03-01', '2027-03-11', 2600000, 10, 260000, 2340000],
];
foreach ($exemples as [$nom, $base, $a, $d, $sous, $pct, $remise, $net]) {
    $r = FacturationModel::calculer(nuitsDeTest($base, $a, $d));
    $egal("Exemple $nom", [$sous, $pct, $remise, $net], [$r['sous_total'], $r['remise_pct'], $r['remise'], $r['net']]);
}

$egal('Durée : 6 nuits', 0, FacturationModel::pourcentageDuree(6));
$egal('Durée : 7 nuits', 10, FacturationModel::pourcentageDuree(7));
$egal('Durée : 13 nuits', 10, FacturationModel::pourcentageDuree(13));
$egal('Durée : 14 nuits', 15, FacturationModel::pourcentageDuree(14));
$egal('Arrondi au plus proche, 0,5 vers le haut (1 Ar × 50 %)', 1, FacturationModel::pourcentage(1, 50));
$egal('Arrondi : 1 Ar × 49 %', 0, FacturationModel::pourcentage(1, 49));

printf("\n%d réussis, %d échecs\n", $ok, $ko);
exit($ko === 0 ? 0 : 1);