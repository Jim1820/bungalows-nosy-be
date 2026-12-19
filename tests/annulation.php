<?php
declare(strict_types=1);

// Lancer : php tests/annulation.php   (depuis le dossier du projet)
// Vérifie la pénalité d'annulation (R13) : paliers, arrondi, remboursement et reste dû.
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\models\AnnulationModel;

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

// Paliers de R13, de chaque côté de chaque seuil (hors haute saison)
$paliers = [
    [30, 0], [14, 0], [13, 30], [7, 30], [6, 70], [2, 70], [1, 100], [0, 100], [-1, 100], [-10, 100],
];
foreach ($paliers as [$jours, $pct]) {
    verifier("$jours jour(s) avant l'arrivée : $pct %", AnnulationModel::pourcentagePenalite($jours), $pct);
}

// Paliers de R14, doublés pour une arrivée en haute saison
$paliersHaute = [
    [28, 0], [27, 30], [14, 30], [13, 70], [4, 70], [3, 100], [0, 100], [-1, 100],
];
foreach ($paliersHaute as [$jours, $pct]) {
    verifier("$jours jour(s) avant une arrivée en haute saison : $pct %", AnnulationModel::pourcentagePenalite($jours, true), $pct);
}

// Nombre de jours entre la date d'annulation et l'arrivée
verifier('2026-12-27 → 2027-01-10 : 14 jours', AnnulationModel::joursAvantArrivee('2026-12-27', '2027-01-10'), 14);
verifier('2027-01-10 → 2027-01-10 : 0 jour', AnnulationModel::joursAvantArrivee('2027-01-10', '2027-01-10'), 0);
verifier("arrivée dépassée : négatif", AnnulationModel::joursAvantArrivee('2027-01-12', '2027-01-10'), -2);

// Arrondi à l'ariary le plus proche, 0,5 vers le haut
verifier('30 % de 5 = 1,5 → 2', AnnulationModel::penalite(5, 30), 2);
verifier('30 % de 1001 = 300,3 → 300', AnnulationModel::penalite(1001, 30), 300);
verifier('70 % de 5 = 3,5 → 4', AnnulationModel::penalite(5, 70), 4);
verifier('0 % de 456000 = 0', AnnulationModel::penalite(456000, 0), 0);

// Remboursement et reste dû ne sont jamais négatifs
verifier('versé 100, pénalité 40 : remboursé 60', AnnulationModel::remboursement(100, 40), 60);
verifier('versé 100, pénalité 100 : remboursé 0', AnnulationModel::remboursement(100, 100), 0);
verifier('versé 100, pénalité 150 : remboursé 0 (pas négatif)', AnnulationModel::remboursement(100, 150), 0);
verifier('versé 100, pénalité 150 : reste dû 50', AnnulationModel::resteDu(100, 150), 50);
verifier('versé 100, pénalité 40 : reste dû 0 (pas négatif)', AnnulationModel::resteDu(100, 40), 0);

// Jeux d'essai de l'énoncé : Rakoto (Ylang, 10 → 14 janvier 2027, net 456 000, versé 137 000)
$essais = [
    ['2026-12-27', 14, 0,   0,      137000,      0],
    ['2027-01-03',  7, 30,  136800,    200,      0],
    ['2027-01-05',  5, 70,  319200,      0, 182200],
];
foreach ($essais as [$date, $jours, $pct, $penalite, $remboursement, $resteDu]) {
    $r = AnnulationModel::calculer(456000, 137000, '2027-01-10', $date);
    verifier("Rakoto annule le $date", $r, [
        'jours' => $jours, 'pourcentage' => $pct, 'penalite' => $penalite,
        'remboursement' => $remboursement, 'reste_du' => $resteDu,
    ]);
}

// Jeux d'essai de l'énoncé en haute saison : Vanille, 10 → 15 août 2027
$essaisHaute = [
    ['2027-07-13', 28, 0,      0,      438000,      0],
    ['2027-07-28', 13, 70, 1020600,       0,  582600],
    ['2027-08-06',  4, 70, 1020600,       0,  582600],
    ['2027-08-07',  3, 100,1458000,       0, 1020000],
];
foreach ($essaisHaute as [$date, $jours, $pct, $penalite, $remboursement, $resteDu]) {
    $r = AnnulationModel::calculer(1458000, 438000, '2027-08-10', $date);
    verifier("Arrivée haute saison, annulation le $date", $r, [
        'jours' => $jours, 'pourcentage' => $pct, 'penalite' => $penalite,
        'remboursement' => $remboursement, 'reste_du' => $resteDu,
    ]);
}

// L'arrivée seule determine R14 : 14 juillet est moyenne, 15 juillet est haute.
$moyenne = AnnulationModel::calculer(100000, 30000, '2027-07-14', '2027-07-01');
$haute = AnnulationModel::calculer(100000, 30000, '2027-07-15', '2027-07-02');
verifier('14 juillet, saison moyenne, 13 jours : 30 %', $moyenne['pourcentage'], 30);
verifier('15 juillet, haute saison, 13 jours : 70 %', $haute['pourcentage'], 70);

// Arrivée dépassée ou le jour même : 100 % du net
$r = AnnulationModel::calculer(456000, 137000, '2027-01-10', '2027-01-10');
verifier('Annulation le jour de l\'arrivée : 100 %, reste dû 319 000', [$r['pourcentage'], $r['penalite'], $r['reste_du']], [100, 456000, 319000]);

echo $echecs === 0 ? "\nTout est OK.\n" : "\n$echecs échec(s).\n";
exit($echecs === 0 ? 0 : 1);