<?php
declare(strict_types=1);

// Jeux d'essai de la facturation, remises et taxe de séjour (R8 à R11). Lancer : php tests/facturation.php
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

// Exemples : [nom, base, arrivée, départ, adultes, courriel, jour, sous-total, type, %, remise, net, taxe]
$exemples = [
    ['A',  180000, '2027-02-04', '2027-02-07', 2, 'inconnu@exemple.mg', '2026-12-18',  612000, 'aucune',       0,       0,  612000, 12000],
    ['B',  180000, '2027-02-08', '2027-02-15', 2, 'inconnu@exemple.mg', '2026-12-18', 1332000, 'longue durée', 10, 133200, 1198800, 28000],
    ['C',  180000, '2027-02-08', '2027-02-15', 2, 'faly@exemple.mg',    '2026-12-18', 1332000, 'longue durée', 10, 133200, 1198800, 28000],
    ['D',  180000, '2027-02-08', '2027-02-13', 3, 'faly@exemple.mg',    '2026-12-18',  936000, 'fidélité',      8,  74880,  861120, 30000],
    ['D2', 180000, '2027-02-08', '2027-02-13', 2, 'rakoto@exemple.mg',  '2026-12-18',  936000, 'fidélité',      5,  46800,  889200, 20000],
    ['E',  180000, '2027-07-13', '2027-07-18', 2, 'faly@exemple.mg',    '2026-12-18', 1350000, 'aucune',       0,       0, 1350000, 20000],
    ['F',  250000, '2027-03-01', '2027-03-15', 2, 'inconnu@exemple.mg', '2026-12-18', 3700000, 'longue durée', 15, 555000, 3145000, 28000],
    ['G',  250000, '2027-03-01', '2027-03-11', 2, 'inconnu@exemple.mg', '2027-02-26', 2600000, 'longue durée', 10, 260000, 2340000, 28000],
    ['H',  180000, '2027-12-28', '2028-01-03', 2, 'inconnu@exemple.mg', '2026-12-18', 1728000, 'aucune',       0,       0, 1728000, 24000],
];
foreach ($exemples as [$nom, $base, $a, $d, $adultes, $email, $jour, $sous, $type, $pct, $remise, $net, $taxe]) {
    $r = FacturationModel::calculer($db, nuitsDeTest($base, $a, $d), $adultes, $email, $jour);
    $egal("Exemple $nom", [$sous, $type, $pct, $remise, $net, $taxe, $net + $taxe],
        [$r['sous_total'], $r['remise_type'], $r['remise_pct'], $r['remise'], $r['net'], $r['taxe'], $r['total']]);
}

// Taxe (R11)
$egal('Taxe : 2 adultes, 3 nuits', 12000, FacturationModel::taxe(2, 3));
$egal('Taxe : 2 adultes, 7 nuits', 28000, FacturationModel::taxe(2, 7));
$egal('Taxe : 2 adultes, 8 nuits (plafond de 7 nuits)', 28000, FacturationModel::taxe(2, 8));
$egal('Taxe : 3 adultes, 5 nuits (les enfants ne comptent pas)', 30000, FacturationModel::taxe(3, 5));

// Remises, conservées
$egal('Égalité 10 % / 10 % : longue durée', 'longue durée', FacturationModel::choisirRemise(10, 10)['type']);
$egal('Faly : 5 séjours terminés', 5, FacturationModel::sejoursTermines($db, 'faly@exemple.mg', '2026-12-18'));
$egal('Fidélité : 5 séjours en haute saison', 0, FacturationModel::pourcentageFidelite(5, true));

printf("\n%d réussis, %d échecs\n", $ok, $ko);
exit($ko === 0 ? 0 : 1);