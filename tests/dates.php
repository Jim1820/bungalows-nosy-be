<?php
declare(strict_types=1);

// Lancer : php tests/dates.php   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\models\DateModel;

$aujourdhui = '2026-12-18';

// [arrivée, départ, refus attendu ?, commentaire]
$cas = [
    ['2027-02-10', '2027-02-13', false, 'séjour normal'],
    ['2027-02-10', '2027-02-10', true,  'départ = arrivée : refus'],
    ['2027-02-10', '2027-02-09', true,  'départ avant arrivée : refus'],
    ['2027-2-5',   '2027-02-08', true,  '2027-2-5 : format non strict, refus'],
    ['2027-02-05', '2027-2-8',   true,  'départ au format non strict : refus'],
    ['2027-02-30', '2027-03-04', true,  '30 février : date inexistante'],
    ['27-02-10',   '2027-02-13', true,  'année sur 2 chiffres'],
    ['2027/02/10', '2027-02-13', true,  'mauvais séparateur'],
    ['',           '2027-02-13', true,  'arrivée vide'],
    ['2027-02-10', '',           true,  'départ vide'],
    [' 2027-02-10', '2027-02-13', true, 'espace avant la date'],
    ['2026-12-12', '2026-12-14', true,  'arrivée dans le passé'],
    ['2026-12-18', '2026-12-19', false, 'arriver le jour même est permis'],
    ['2028-02-29', '2028-03-01', false, '29 février 2028 : année bissextile'],
    ['2027-02-29', '2027-03-01', true,  '29 février 2027 : pas bissextile'],
];

$echecs = 0;
foreach ($cas as [$arrivee, $depart, $refus, $commentaire]) {
    $erreurs = DateModel::verifier($arrivee, $depart, $aujourdhui);
    $ok = ($erreurs !== []) === $refus;
    $echecs += $ok ? 0 : 1;
    printf("%s  %-14s -> %-12s  %s\n", $ok ? 'OK    ' : 'ÉCHEC ', "'$arrivee'", "'$depart'", $commentaire);
    if (!$ok) {
        echo '        erreurs obtenues : ' . json_encode($erreurs, JSON_UNESCAPED_UNICODE) . "\n";
    }
}
echo $echecs === 0 ? "\nTous les cas passent.\n" : "\n$echecs cas en échec.\n";
exit($echecs === 0 ? 0 : 1);
