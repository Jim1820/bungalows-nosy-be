<?php
declare(strict_types=1);

// Lancer : php tests/duree.php   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\models\DateModel;

// [arrivée, départ, refus attendu ?, commentaire]
$cas = [
    ['2027-02-10', '2027-02-11', false, '1 nuit'],
    ['2027-02-10', '2027-03-12', false, '30 nuits : accepté (limite)'],
    ['2027-02-10', '2027-03-13', true,  '31 nuits : refus (10 février -> 13 mars)'],
    ['2028-02-01', '2028-03-02', false, '30 nuits, année bissextile : accepté'],
    ['2028-02-01', '2028-03-03', true,  '31 nuits, année bissextile : refus'],
    ['2027-12-20', '2028-01-19', false, '30 nuits à cheval sur deux années : accepté'],
    ['2027-12-20', '2028-01-20', true,  '31 nuits à cheval sur deux années : refus'],
    ['2027-02-10', '2027-02-10', false, '0 nuit : pas une affaire de durée maximale (refusé par DateModel::verifier)'],
    ['2027-02-30', '2027-03-04', false, 'date invalide : ignorée ici, sans erreur fatale'],
];

$echecs = 0;
foreach ($cas as [$arrivee, $depart, $refus, $commentaire]) {
    $erreurs = DateModel::verifierDuree($arrivee, $depart);
    $ok = ($erreurs !== []) === $refus;
    $echecs += $ok ? 0 : 1;
    printf("%s  %s\n", $ok ? 'OK    ' : 'ÉCHEC ', $commentaire);
    if (!$ok) {
        echo '        erreurs obtenues : ' . json_encode($erreurs, JSON_UNESCAPED_UNICODE) . "\n";
    }
}
echo $echecs === 0 ? "\nTous les cas passent.\n" : "\n$echecs cas en échec.\n";
exit($echecs === 0 ? 0 : 1);