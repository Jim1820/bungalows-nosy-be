<?php
declare(strict_types=1);

// Lancer : php tests/capacite.php   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\CapaciteModel;

// Base en mémoire avec les bungalows de démonstration : Ylang 2 pl., Vanille 4 pl., Baobab 6 pl.
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));

const CAPACITE = 'Capacité dépassée';
const ADULTE = 'au moins un adulte';

// [id bungalow, adultes, enfants, extraits de refus attendus (vide = accepté), commentaire]
$cas = [
    [1, 2, 1, [CAPACITE],            'Ylang 2/1 : 3 places pour 2'],
    [2, 2, 4, [],                    'Vanille 2/4 : 4 places, accepté'],
    [2, 2, 5, [CAPACITE],            'Vanille 2/5 : 5 places pour 4 (arrondi supérieur)'],
    [2, 0, 1, [ADULTE],              'Vanille 0/1 : au moins un adulte'],
    [2, 2, 0, [],                    'Vanille 2/0 : accepté'],
    [2, 4, 0, [],                    'Vanille 4/0 : plein, accepté'],
    [2, 3, 1, [],                    'Vanille 3/1 : 4 places, accepté'],
    [2, 4, 1, [CAPACITE],            'Vanille 4/1 : 5 places (un enfant seul compte une place)'],
    [1, 1, 2, [],                    'Ylang 1/2 : 2 places, accepté'],
    [1, 1, 3, [CAPACITE],            'Ylang 1/3 : 3 places pour 2'],
    [3, 6, 0, [],                    'Baobab 6/0 : accepté'],
    [3, 6, 1, [CAPACITE],            'Baobab 6/1 : 7 places pour 6'],
    [3, 0, 13, [ADULTE, CAPACITE],   'Baobab 0/13 : les deux refus se cumulent'],
    [2, 2, -1, ["négatif"],          'enfants négatif : refus'],
    [99, 2, 0, ["n'existe pas"],     'bungalow inexistant : refus'],
];

$echecs = 0;
foreach ($cas as [$id, $adultes, $enfants, $attendus, $commentaire]) {
    $erreurs = CapaciteModel::verifier($db, $id, $adultes, $enfants);
    $texte = implode(' | ', $erreurs);
    $ok = count($erreurs) === count($attendus);
    foreach ($attendus as $extrait) {
        $ok = $ok && str_contains($texte, $extrait);
    }
    $echecs += $ok ? 0 : 1;
    printf("%s  %s\n", $ok ? 'OK    ' : 'ÉCHEC ', $commentaire);
    if (!$ok) {
        echo '        erreurs obtenues : ' . json_encode($erreurs, JSON_UNESCAPED_UNICODE) . "\n";
    }
}
echo $echecs === 0 ? "\nTous les cas passent.\n" : "\n$echecs cas en échec.\n";
exit($echecs === 0 ? 0 : 1);