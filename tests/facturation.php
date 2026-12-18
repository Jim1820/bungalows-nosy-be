<?php
declare(strict_types=1);

// Jeux d'essai des remises, de la taxe et de l'acompte (R8 à R12). Lancer : php tests/facturation.php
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

// Exemples A à H de l'énoncé : [nom, base, arrivée, départ, adultes, courriel, jour, sous-total, type, %, remise, net, taxe, acompte]
$exemples = [
    ['A',  180000, '2027-02-04', '2027-02-07', 2, 'inconnu@exemple.mg', '2026-12-18',  612000, 'aucune',       0,       0,  612000, 12000,  184000],
    ['B',  180000, '2027-02-08', '2027-02-15', 2, 'inconnu@exemple.mg', '2026-12-18', 1332000, 'longue durée', 10, 133200, 1198800, 28000,  360000],
    ['C',  180000, '2027-02-08', '2027-02-15', 2, 'faly@exemple.mg',    '2026-12-18', 1332000, 'longue durée', 10, 133200, 1198800, 28000,  360000],
    ['D',  180000, '2027-02-08', '2027-02-13', 3, 'faly@exemple.mg',    '2026-12-18',  936000, 'fidélité',      8,  74880,  861120, 30000,  259000],
    ['D2', 180000, '2027-02-08', '2027-02-13', 2, 'rakoto@exemple.mg',  '2026-12-18',  936000, 'fidélité',      5,  46800,  889200, 20000,  267000],
    ['E',  180000, '2027-07-13', '2027-07-18', 2, 'faly@exemple.mg',    '2026-12-18', 1350000, 'aucune',       0,       0, 1350000, 20000,  405000],
    ['F',  250000, '2027-03-01', '2027-03-15', 2, 'inconnu@exemple.mg', '2026-12-18', 3700000, 'longue durée', 15, 555000, 3145000, 28000,  944000],
    ['G',  250000, '2027-03-01', '2027-03-11', 2, 'inconnu@exemple.mg', '2027-02-26', 2600000, 'longue durée', 10, 260000, 2340000, 28000, 2340000],
    ['H',  180000, '2027-12-28', '2028-01-03', 2, 'inconnu@exemple.mg', '2026-12-18', 1728000, 'aucune',       0,       0, 1728000, 24000,  519000],
];
foreach ($exemples as [$nom, $base, $a, $d, $adultes, $email, $jour, $sous, $type, $pct, $remise, $net, $taxe, $acompte]) {
    $r = FacturationModel::calculer($db, nuitsDeTest($base, $a, $d), $adultes, $email, $a, $jour);
    $egal("Exemple $nom", [$sous, $type, $pct, $remise, $net, $taxe, $net + $taxe, $acompte],
        [$r['sous_total'], $r['remise_type'], $r['remise_pct'], $r['remise'], $r['net'], $r['taxe'], $r['total'], $r['acompte']]);
}

// Séjours terminés (R9)
$egal('Rakoto : 2 séjours terminés au 2026-12-18 (le séjour de janvier 2027 ne compte pas)', 2, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18'));
$egal('Faly : 5 séjours terminés (celui de février 2027 ne compte pas)', 5, FacturationModel::sejoursTermines($db, 'faly@exemple.mg', '2026-12-18'));
$egal('Courriel en majuscules avec espaces', 5, FacturationModel::sejoursTermines($db, '  FALY@Exemple.MG ', '2026-12-18'));
$egal('Départ le jour même : le séjour compte (Rakoto, jour 2026-03-05)', 1, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-03-05'));
$egal('Veille du départ : le séjour ne compte pas (jour 2026-03-04)', 0, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-03-04'));
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE email = 'rakoto@exemple.mg' AND arrivee = '2026-03-02'");
$egal('Un séjour annulé ne compte pas', 1, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18'));

// Pourcentages et bornes
$egal('Durée : 6 nuits', 0, FacturationModel::pourcentageDuree(6));
$egal('Durée : 7 nuits', 10, FacturationModel::pourcentageDuree(7));
$egal('Durée : 13 nuits', 10, FacturationModel::pourcentageDuree(13));
$egal('Durée : 14 nuits', 15, FacturationModel::pourcentageDuree(14));
$egal('Fidélité : 1 séjour', 0, FacturationModel::pourcentageFidelite(1, false));
$egal('Fidélité : 2 séjours', 5, FacturationModel::pourcentageFidelite(2, false));
$egal('Fidélité : 4 séjours', 5, FacturationModel::pourcentageFidelite(4, false));
$egal('Fidélité : 5 séjours', 8, FacturationModel::pourcentageFidelite(5, false));
$egal('Fidélité : 5 séjours en haute saison', 0, FacturationModel::pourcentageFidelite(5, true));
$egal('Égalité 10 % / 10 % : longue durée', 'longue durée', FacturationModel::choisirRemise(10, 10)['type']);
$egal('Fidélité 5 % seule', 'fidélité', FacturationModel::choisirRemise(0, 5)['type']);

// Taxe (R11)
$egal('Taxe : 2 adultes, 3 nuits', 12000, FacturationModel::taxe(2, 3));
$egal('Taxe : 2 adultes, 7 nuits', 28000, FacturationModel::taxe(2, 7));
$egal('Taxe : 2 adultes, 8 nuits (plafond de 7 nuits)', 28000, FacturationModel::taxe(2, 8));

// Acompte (R12)
$egal('Acompte : arrivée dans 7 jours pile, 30 %', 300000, FacturationModel::acompte(1000000, '2027-01-08', '2027-01-01'));
$egal('Acompte : arrivée dans 6 jours, net entier', 1000000, FacturationModel::acompte(1000000, '2027-01-07', '2027-01-01'));
$egal('Acompte : arrondi au millier supérieur (100 001 → 30 001 → 31 000)', 31000, FacturationModel::acompte(100001, '2027-06-01', '2027-01-01'));
$egal('Acompte : jamais plus que le net (net 1 000)', 1000, FacturationModel::acompte(1000, '2027-06-01', '2027-01-01'));
$egal('Arrondi au plus proche, 0,5 vers le haut (1 Ar × 50 %)', 1, FacturationModel::pourcentage(1, 50));
$egal('Arrondi : 1 Ar × 49 %', 0, FacturationModel::pourcentage(1, 49));

printf("\n%d réussis, %d échecs\n", $ok, $ko);
exit($ko === 0 ? 0 : 1);