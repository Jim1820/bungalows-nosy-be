<?php
declare(strict_types=1);

// Lancer : php tests/sejour_minimal.php   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\DevisModel;
use Bungalows\models\SejourMinimalModel;

$echecs = 0;
function verifier(string $libelle, mixed $obtenu, mixed $attendu): void
{
    global $echecs;
    $ok = $obtenu === $attendu;
    $echecs += $ok ? 0 : 1;
    printf("%s  %s\n", $ok ? 'OK    ' : 'ÉCHEC ', $libelle);
    if (!$ok) {
        echo '           obtenu : ' . json_encode($obtenu, JSON_UNESCAPED_UNICODE) . ' ; attendu : ' . json_encode($attendu) . "\n";
    }
}

// Nombre minimal de nuits : [arrivée, départ, minimum attendu, commentaire]
$minimums = [
    ['2027-12-24', '2027-12-27', 5, 'nuit du 24 décembre : 5'],
    ['2027-12-23', '2027-12-24', 3, 'le 24 est le jour du départ, pas une nuit : haute saison, 3'],
    ['2027-12-23', '2027-12-25', 5, 'nuits des 23 et 24 : 5'],
    ['2027-12-31', '2028-01-02', 5, 'nuits du 31 décembre et du 1er janvier : 5'],
    ['2028-01-01', '2028-01-02', 5, 'nuit du 1er janvier (inclus) : 5'],
    ['2028-01-02', '2028-01-03', 3, 'nuit du 2 janvier : haute saison, 3'],
    ['2028-01-05', '2028-01-06', 3, 'nuit du 5 janvier : haute saison (borne incluse), 3'],
    ['2028-01-06', '2028-01-07', 1, 'nuit du 6 janvier : basse saison, 1'],
    ['2027-07-14', '2027-07-16', 3, 'nuits des 14 et 15 juillet : la nuit du 15 est haute, 3'],
    ['2027-07-14', '2027-07-15', 1, 'nuit du 14 juillet : moyenne saison, 1'],
    ['2027-09-15', '2027-09-16', 3, 'nuit du 15 septembre : haute saison (borne incluse), 3'],
    ['2027-12-14', '2027-12-15', 1, 'nuit du 14 décembre : basse saison, 1'],
    ['2027-12-14', '2027-12-16', 3, 'nuits des 14 et 15 décembre : la nuit du 15 est haute, 3'],
    ['2027-02-10', '2027-02-11', 1, 'basse saison : 1'],
];
foreach ($minimums as [$arrivee, $depart, $attendu, $commentaire]) {
    verifier("minimum $arrivee -> $depart : $commentaire", SejourMinimalModel::nuitsMinimales($arrivee, $depart), $attendu);
}

// Refus ou acceptation : [arrivée, départ, refus attendu ?, commentaire]
$cas = [
    ['2027-12-24', '2027-12-27', true,  'TP : 24 -> 27 déc. (3 nuits pour 5) : refus'],
    ['2027-12-24', '2027-12-29', false, '5 nuits à Noël : accepté'],
    ['2027-12-28', '2028-01-02', false, '5 nuits dont le 1er janvier : accepté'],
    ['2027-07-14', '2027-07-16', true,  'TP : 14 -> 16 juillet (2 nuits pour 3) : refus'],
    ['2027-07-14', '2027-07-17', false, '3 nuits avec une nuit de haute saison : accepté'],
    ['2027-12-20', '2027-12-23', false, 'TP : 20 -> 23 déc. (3 nuits pour 3) : accepté'],
    ['2027-12-20', '2027-12-22', true,  '20 -> 22 déc. (2 nuits pour 3) : refus'],
    ['2027-02-10', '2027-02-11', false, 'une nuit en basse saison : accepté'],
    ['2027-02-30', '2027-03-04', false, 'date invalide : rien à contrôler ici, pas d\'erreur fatale'],
    ['2027-02-10', '2027-02-10', false, 'départ = arrivée : refus relevant de DateModel, pas de R7'],
];
foreach ($cas as [$arrivee, $depart, $refus, $commentaire]) {
    $erreurs = SejourMinimalModel::verifier($arrivee, $depart);
    verifier($commentaire, $erreurs !== [], $refus);
}

// Dans la demande complète (DevisModel) : Vanille, 2 adultes, date du jour simulée 2026-12-18
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$demande = fn (string $a, string $d): array => DevisModel::verifier(
    $db,
    ['id_bungalow' => 2, 'arrivee' => $a, 'depart' => $d, 'adultes' => 2, 'enfants' => 0],
    '2026-12-18'
);
verifier('demande complète 24 -> 27 déc. 2027 : refus « Séjour minimal »', str_contains(implode('|', $demande('2027-12-24', '2027-12-27')), 'Séjour minimal'), true);
verifier('demande complète 14 -> 16 juillet 2027 : refus « Séjour minimal »', str_contains(implode('|', $demande('2027-07-14', '2027-07-16')), 'Séjour minimal'), true);
verifier('demande complète 20 -> 23 déc. 2027 : acceptée', $demande('2027-12-20', '2027-12-23'), []);

echo $echecs === 0 ? "\nTous les cas passent.\n" : "\n$echecs cas en échec.\n";
exit($echecs === 0 ? 0 : 1);