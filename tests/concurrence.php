<?php
declare(strict_types=1);

/**
 * Preuve de concurrence (R15, question 7). Lancer : php concurrence.php
 *
 * Deux connexions SQLite ouvertes sur le MÊME fichier représentent deux clients simultanés.
 *  (a) vérification puis insertion SANS verrou : les deux clients passent, double réservation ;
 *  (b) méthode protégée (BEGIN IMMEDIATE) : le second client est refusé tant que le premier est en cours.
 */
require __DIR__ . '/vendor/autoload.php';

use Bungalows\models\DisponibiliteModel;
use Bungalows\models\ReservationModel;

$fichier = sys_get_temp_dir() . '/bungalows-concurrence-' . getmypid() . '.sqlite';

/** Nouvelle base de démonstration dans un fichier, puis une connexion par client (attente du verrou : 0 ms). */
function preparer(string $fichier): array
{
    foreach ([$fichier, $fichier . '-journal'] as $f) {
        if (file_exists($f)) {
            unlink($f);
        }
    }
    $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_TIMEOUT => 0];
    $a = new PDO('sqlite:' . $fichier, null, null, $options);
    $a->exec(file_get_contents(__DIR__ . '/schema.sql'));
    $a->exec(file_get_contents(__DIR__ . '/seed.sql'));
    $b = new PDO('sqlite:' . $fichier, null, null, $options);
    return [$a, $b];
}

function demande(string $nom): array
{
    return ['id_bungalow' => 2, 'nom_client' => $nom, 'email' => strtolower($nom) . '@exemple.mg',
            'arrivee' => '2027-05-10', 'depart' => '2027-05-13', 'adultes' => 2, 'enfants' => 0];
}
$devis = ['net' => 612000, 'taxe' => 12000, 'acompte' => 184000];
$jour = '2026-12-18';

function conflits(PDO $db): int
{
    return (int) $db->query("SELECT COUNT(*) FROM reservation WHERE id_bungalow = 2 AND arrivee = '2027-05-10' AND statut = 'CONFIRMEE'")->fetchColumn();
}

$echecs = 0;
$verifie = function (string $nom, bool $condition) use (&$echecs): void {
    printf("%s  %s\n", $condition ? 'OK ' : 'KO ', $nom);
    $echecs += $condition ? 0 : 1;
};

echo "(a) Sans verrou : vérification puis insertion\n";
[$a, $b] = preparer($fichier);
$libreA = DisponibiliteModel::estLibre($a, 2, '2027-05-10', '2027-05-13');   // 1. le client A vérifie
$libreB = DisponibiliteModel::estLibre($b, 2, '2027-05-10', '2027-05-13');   // 2. le client B vérifie, avant l'insertion de A
echo '    A trouve le bungalow libre : ' . var_export($libreA, true) . ', B aussi : ' . var_export($libreB, true) . "\n";
if ($libreA) {
    ReservationModel::enregistrer($a, demande('Rakoto'), $devis, $jour);       // 3. A insère
}
if ($libreB) {
    ReservationModel::enregistrer($b, demande('Rasoa'), $devis, $jour);        // 4. B insère
}
echo '    Réservations confirmées sur les mêmes nuits : ' . conflits($a) . "\n";
$verifie('Double réservation obtenue sans verrou', conflits($a) === 2);

echo "\n(b) Avec BEGIN IMMEDIATE : le second client est refusé tant que le premier est en cours\n";
[$a, $b] = preparer($fichier);
$a->exec('BEGIN IMMEDIATE');                                                 // 1. A prend le verrou d'écriture
$verifie('A : bungalow libre', DisponibiliteModel::estLibre($a, 2, '2027-05-10', '2027-05-13'));
$r = ReservationModel::reserver($b, demande('Rasoa'), $devis, $jour);        // 2. B tente de réserver pendant que A est en cours
echo '    B : ' . ($r['erreurs'][0] ?? '(aucun message)') . "\n";
$verifie('B refusé pendant que A est en cours', $r['ok'] === false);
$verifie('B n\'a rien inséré', conflits($a) === 0);
ReservationModel::enregistrer($a, demande('Rakoto'), $devis, $jour);         // 3. A insère
$a->exec('COMMIT');                                                          // 4. A termine
$r = ReservationModel::reserver($b, demande('Rasoa'), $devis, $jour);        // 5. B réessaie : le séjour est pris
echo '    B réessaie : ' . ($r['erreurs'][0] ?? '(aucun message)') . "\n";
$verifie('B refusé une fois A terminé (bungalow occupé)', $r['ok'] === false);
$b->exec('BEGIN IMMEDIATE'); // prouve que B n'a laissé aucune transaction ouverte : ce BEGIN réussit
$b->exec('ROLLBACK');
$verifie('B n\'a laissé aucune transaction ouverte', true);
$verifie('Une seule réservation confirmée', conflits($a) === 1);

echo "\n(c) La méthode protégée réserve normalement quand personne d'autre n'écrit\n";
[$a, $b] = preparer($fichier);
$r1 = ReservationModel::reserver($a, demande('Rakoto'), $devis, $jour);
$r2 = ReservationModel::reserver($b, demande('Rasoa'), $devis, $jour);
$verifie('Premier client accepté, second refusé', $r1['ok'] === true && $r2['ok'] === false);
$verifie('Une seule réservation confirmée', conflits($a) === 1);

foreach ([$fichier, $fichier . '-journal'] as $f) {
    if (file_exists($f)) {
        unlink($f);
    }
}
echo $echecs === 0 ? "\nTout est conforme.\n" : "\n$echecs vérification(s) en échec.\n";
exit($echecs === 0 ? 0 : 1);