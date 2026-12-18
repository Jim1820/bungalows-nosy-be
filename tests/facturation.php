<?php
declare(strict_types=1);

// Jeux d'essai de la facturation, remise de longue durée et fidélité (R8, R9). Lancer : php tests/facturation.php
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

// Durée (R8)
$egal('Durée : 6 nuits', 0, FacturationModel::pourcentageDuree(6));
$egal('Durée : 7 nuits', 10, FacturationModel::pourcentageDuree(7));
$egal('Durée : 13 nuits', 10, FacturationModel::pourcentageDuree(13));
$egal('Durée : 14 nuits', 15, FacturationModel::pourcentageDuree(14));
$egal('Arrondi au plus proche, 0,5 vers le haut (1 Ar × 50 %)', 1, FacturationModel::pourcentage(1, 50));
$egal('Arrondi : 1 Ar × 49 %', 0, FacturationModel::pourcentage(1, 49));
$egal('Exemple B : 7 nuits', 1198800, FacturationModel::calculer(nuitsDeTest(180000, '2027-02-08', '2027-02-15'))['net']);

// Séjours terminés (R9)
$egal('Rakoto : 2 séjours terminés au 2026-12-18 (le séjour de janvier 2027 ne compte pas)', 2, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18'));
$egal('Faly : 5 séjours terminés (celui de février 2027 ne compte pas)', 5, FacturationModel::sejoursTermines($db, 'faly@exemple.mg', '2026-12-18'));
$egal('Client inconnu : 0 séjour', 0, FacturationModel::sejoursTermines($db, 'inconnu@exemple.mg', '2026-12-18'));
$egal('Courriel en majuscules avec espaces', 5, FacturationModel::sejoursTermines($db, '  FALY@Exemple.MG ', '2026-12-18'));
$egal('Départ le jour même : le séjour compte (Rakoto, jour 2026-03-05)', 1, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-03-05'));
$egal('Veille du départ : le séjour ne compte pas (jour 2026-03-04)', 0, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-03-04'));
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE email = 'rakoto@exemple.mg' AND arrivee = '2026-03-02'");
$egal('Un séjour annulé ne compte pas', 1, FacturationModel::sejoursTermines($db, 'rakoto@exemple.mg', '2026-12-18'));

// Pourcentage de fidélité (R9)
$egal('Fidélité : 1 séjour', 0, FacturationModel::pourcentageFidelite(1, false));
$egal('Fidélité : 2 séjours', 5, FacturationModel::pourcentageFidelite(2, false));
$egal('Fidélité : 4 séjours', 5, FacturationModel::pourcentageFidelite(4, false));
$egal('Fidélité : 5 séjours', 8, FacturationModel::pourcentageFidelite(5, false));
$egal('Fidélité : 5 séjours en haute saison', 0, FacturationModel::pourcentageFidelite(5, true));

printf("\n%d réussis, %d échecs\n", $ok, $ko);
exit($ko === 0 ? 0 : 1);