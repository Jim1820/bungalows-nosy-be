<?php
declare(strict_types=1);

// Jeux d'essai de la facturation, non-cumul des remises (R8 à R10). Lancer : php tests/facturation.php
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

// Exemples avec remise : [nom, base, arrivée, départ, courriel, jour, sous-total, type, %, remise, net]
$exemples = [
    ['A',  180000, '2027-02-04', '2027-02-07', 'inconnu@exemple.mg', '2026-12-18',  612000, 'aucune',       0,       0,  612000],
    ['B',  180000, '2027-02-08', '2027-02-15', 'inconnu@exemple.mg', '2026-12-18', 1332000, 'longue durée', 10, 133200, 1198800],
    ['C',  180000, '2027-02-08', '2027-02-15', 'faly@exemple.mg',    '2026-12-18', 1332000, 'longue durée', 10, 133200, 1198800],
    ['D',  180000, '2027-02-08', '2027-02-13', 'faly@exemple.mg',    '2026-12-18',  936000, 'fidélité',      8,  74880,  861120],
    ['D2', 180000, '2027-02-08', '2027-02-13', 'rakoto@exemple.mg',  '2026-12-18',  936000, 'fidélité',      5,  46800,  889200],
    ['E',  180000, '2027-07-13', '2027-07-18', 'faly@exemple.mg',    '2026-12-18', 1350000, 'aucune',       0,       0, 1350000],
    ['F',  250000, '2027-03-01', '2027-03-15', 'inconnu@exemple.mg', '2026-12-18', 3700000, 'longue durée', 15, 555000, 3145000],
    ['G',  250000, '2027-03-01', '2027-03-11', 'inconnu@exemple.mg', '2027-02-26', 2600000, 'longue durée', 10, 260000, 2340000],
];
foreach ($exemples as [$nom, $base, $a, $d, $email, $jour, $sous, $type, $pct, $remise, $net]) {
    $r = FacturationModel::calculer($db, nuitsDeTest($base, $a, $d), $email, $jour);
    $egal("Exemple $nom", [$sous, $type, $pct, $remise, $net],
        [$r['sous_total'], $r['remise_type'], $r['remise_pct'], $r['remise'], $r['net']]);
}

// Choix de la remise (R10)
$egal('Égalité 10 % / 10 % : longue durée', 'longue durée', FacturationModel::choisirRemise(10, 10)['type']);
$egal('Durée 10 % contre fidélité 8 % : longue durée', 'longue durée', FacturationModel::choisirRemise(10, 8)['type']);
$egal('Durée 0 % contre fidélité 5 % : fidélité', 'fidélité', FacturationModel::choisirRemise(0, 5)['type']);
$egal('Aucune remise', 'aucune', FacturationModel::choisirRemise(0, 0)['type']);

// Séjours terminés et fidélité (R9), conservés
$egal('Rakoto : 2 séjours terminés', 2, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18'));
$egal('Faly : 5 séjours terminés', 5, FacturationModel::sejoursTermines($db, 'faly@exemple.mg', '2026-12-18'));
$egal('Courriel en majuscules avec espaces', 5, FacturationModel::sejoursTermines($db, '  FALY@Exemple.MG ', '2026-12-18'));
$egal('Fidélité : 5 séjours en haute saison', 0, FacturationModel::pourcentageFidelite(5, true));
$egal('Durée : 14 nuits', 15, FacturationModel::pourcentageDuree(14));

printf("\n%d réussis, %d échecs\n", $ok, $ko);
exit($ko === 0 ? 0 : 1);