<?php
declare(strict_types=1);

// Jeux d'essai de la disponibilité (R2). Lancer : php tests/disponibilite.php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\models\DisponibiliteModel as Disponibilite;

$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));

$ok = 0;
$ko = 0;
$verifie = function (string $nom, bool $attendu, bool $obtenu) use (&$ok, &$ko): void {
    $bon = $attendu === $obtenu;
    $bon ? $ok++ : $ko++;
    printf("%s  %s (attendu %s, obtenu %s)\n", $bon ? 'OK ' : 'KO ', $nom, $attendu ? 'libre' : 'refus', $obtenu ? 'libre' : 'refus');
};

// 1. Tableau de chevauchement de l'énoncé, sur Ylang (1), avec des séjours posés à la main
$db->exec("DELETE FROM reservation");
$cas = [
    ['10 → 14 / 14 → 16', '2027-01-10', '2027-01-14', '2027-01-14', '2027-01-16', true],   // pas de chevauchement
    ['10 → 14 / 13 → 15', '2027-01-10', '2027-01-14', '2027-01-13', '2027-01-15', false],
    ['10 → 20 / 12 → 13', '2027-01-10', '2027-01-20', '2027-01-12', '2027-01-13', false],
    ['10 → 12 / 10 → 12', '2027-01-10', '2027-01-12', '2027-01-10', '2027-01-12', false],
];
foreach ($cas as [$nom, $a1, $d1, $a2, $d2, $libre]) {
    $db->exec("DELETE FROM reservation");
    $db->exec("INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
               VALUES (1, 'Test', 't@exemple.mg', '$a1', '$d1', 2, 0, 'CONFIRMEE', 1, 0, 0, '2026-12-01')");
    $verifie("Chevauchement $nom", $libre, Disponibilite::estLibre($db, 1, $a2, $d2));
}

// 2. Jeux d'essai du niveau 1 avec les données de démonstration
$db = Base::enMemoire();
$db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
$essais = [
    ['Ylang 14 → 16 janvier (séjour de Rasoa)', 1, '2027-01-14', '2027-01-16', false],
    ['Ylang 13 → 15 janvier (une nuit en commun)', 1, '2027-01-13', '2027-01-15', false],
    ['Ylang 12 → 16 janvier (occupé)', 1, '2027-01-12', '2027-01-16', false],
    ['Ylang 16 → 18 janvier (arrivée le jour d\'un départ)', 1, '2027-01-16', '2027-01-18', true],
    ['Ylang 8 → 10 janvier (départ le jour d\'une arrivée)', 1, '2027-01-08', '2027-01-10', true],
    ['Vanille 2 → 4 mars (fermeture)', 2, '2027-03-02', '2027-03-04', false],
    ['Vanille 27 février → 1er mars (départ le jour de la fermeture)', 2, '2027-02-27', '2027-03-01', true],
    ['Vanille 8 → 10 mars (arrivée le jour de la réouverture)', 2, '2027-03-08', '2027-03-10', true],
    ['Vanille 28 février → 2 mars (à cheval sur le début)', 2, '2027-02-28', '2027-03-02', false],
    ['Vanille 7 → 9 mars (dernière nuit de fermeture)', 2, '2027-03-07', '2027-03-09', false],
    ['Vanille 10 → 13 février (libre)', 2, '2027-02-10', '2027-02-13', true],
    ['Baobab 5 → 7 février (séjour de Faly)', 3, '2027-02-05', '2027-02-07', false],
];
foreach ($essais as [$nom, $b, $a, $d, $libre]) {
    $verifie($nom, $libre, Disponibilite::estLibre($db, $b, $a, $d));
}

// 3. Une réservation annulée ne bloque pas
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE nom_client = 'Rasoa Miora'");
$verifie('Ylang 14 → 16 janvier après annulation de Rasoa', true, Disponibilite::estLibre($db, 1, '2027-01-14', '2027-01-16'));
$db->exec("UPDATE reservation SET statut = 'CONFIRMEE' WHERE nom_client = 'Rasoa Miora'");

// 4. Ignorer une réservation précise (modification d'un séjour existant)
$idRasoa = (int) $db->query("SELECT id FROM reservation WHERE nom_client = 'Rasoa Miora'")->fetchColumn();
$verifie('Ylang 14 → 16 janvier en ignorant la réservation de Rasoa', true, Disponibilite::estLibre($db, 1, '2027-01-14', '2027-01-16', $idRasoa));
$verifie('Ylang 13 → 15 janvier en ignorant Rasoa : Rakoto bloque encore', false, Disponibilite::estLibre($db, 1, '2027-01-13', '2027-01-15', $idRasoa));

// 5. Textes de refus
$verifie('Refus : un texte pour une réservation', true, count(Disponibilite::refus($db, 1, '2027-01-14', '2027-01-16')) === 1);
$verifie('Refus : un texte pour une fermeture', true, count(Disponibilite::refus($db, 2, '2027-03-02', '2027-03-04')) === 1);
$verifie('Refus : aucun texte si libre', true, Disponibilite::refus($db, 1, '2027-01-16', '2027-01-18') === []);

// 6. Les bungalows sont indépendants
$verifie('Vanille 14 → 16 janvier (Ylang occupé, pas Vanille)', true, Disponibilite::estLibre($db, 2, '2027-01-14', '2027-01-16'));

printf("\n%d réussis, %d échecs\n", $ok, $ko);
exit($ko === 0 ? 0 : 1);