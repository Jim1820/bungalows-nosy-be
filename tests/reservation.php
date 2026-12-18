<?php
declare(strict_types=1);

// Jeux d'essai de la réservation, enregistrement et transaction (R9, R15). Lancer : php tests/reservation.php
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\models\FacturationModel;
use Bungalows\models\ReservationModel;

/** Base neuve avec les données de démonstration. */
function neuve(): PDO
{
    $db = Base::enMemoire();
    $db->exec(file_get_contents(__DIR__ . '/../seed.sql'));
    return $db;
}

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

/** Demande de séjour et devis correspondant, comme le ferait le contrôleur. */
function demandeEtDevis(PDO $db, int $idBungalow, int $base, string $email, string $a, string $d, int $adultes, int $enfants, string $jour): array
{
    $saisie = ['id_bungalow' => $idBungalow, 'nom_client' => 'Client Test', 'email' => $email,
               'arrivee' => $a, 'depart' => $d, 'adultes' => $adultes, 'enfants' => $enfants];
    $devis = FacturationModel::calculer($db, nuitsDeTest($base, $a, $d), $adultes, $email, $a, $jour);
    return [$saisie, $devis];
}

function nombre(PDO $db): int
{
    return (int) $db->query('SELECT COUNT(*) FROM reservation')->fetchColumn();
}

/** Vrai si une transaction est restée ouverte sur la connexion (un BEGIN échoue alors). */
function transactionOuverte(PDO $db): bool
{
    try {
        $db->exec('BEGIN');
        $db->exec('ROLLBACK');
        return false;
    } catch (PDOException $e) {
        return true;
    }
}

$ok = 0;
$ko = 0;
$egal = function (string $nom, mixed $attendu, mixed $obtenu) use (&$ok, &$ko): void {
    $bon = $attendu === $obtenu;
    $bon ? $ok++ : $ko++;
    printf("%s  %s (attendu %s, obtenu %s)\n", $bon ? 'OK ' : 'KO ', $nom, json_encode($attendu), json_encode($obtenu));
};
$jour = '2026-12-18';

// ---- R9 : enregistrement avec remise de fidélité, acompte versé ----

// Exemple D : Faly (5 séjours terminés), 3 adultes + 1 enfant, Vanille 8 → 13 février 2027
$db = neuve();
[$saisie, $devis] = demandeEtDevis($db, 2, 180000, 'faly@exemple.mg', '2027-02-08', '2027-02-13', 3, 1, $jour);
$avant = nombre($db);
$id = ReservationModel::enregistrer($db, $saisie, $devis, $jour);
$ligne = $db->query("SELECT * FROM reservation WHERE id = $id")->fetch();
$egal('Une ligne ajoutée', $avant + 1, nombre($db));
$egal('Statut CONFIRMEE', 'CONFIRMEE', $ligne['statut']);
$egal('Net enregistré (fidélité 8 %)', 861120, (int) $ligne['net']);
$egal('Taxe enregistrée (3 adultes, 5 nuits)', 30000, (int) $ligne['taxe']);
$egal('Acompte enregistré comme versé', 259000, (int) $ligne['verse']);
$egal('Date de création = date du jour', $jour, $ligne['cree_le']);
$egal('Pénalité vide à la création', null, $ligne['penalite']);
$egal('Remboursement vide à la création', null, $ligne['remboursement']);
$egal('Date d\'annulation vide à la création', null, $ligne['annulee_le']);
$egal('Adultes et enfants enregistrés', [3, 1], [(int) $ligne['adultes'], (int) $ligne['enfants']]);

// Séjours terminés après l'enregistrement (R9)
$egal('Séjour futur : Faly garde 5 séjours terminés au 2026-12-18', 5, FacturationModel::sejoursTermines($db, 'faly@exemple.mg', $jour));
$egal('Départ atteint : le séjour compte (jour 2027-02-13, avec le séjour Baobab terminé le 9 février)', 7, FacturationModel::sejoursTermines($db, 'faly@exemple.mg', '2027-02-13'));
$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE id = $id");
$egal('Séjour annulé : ne compte pas (jour 2027-02-14, seul le séjour Baobab reste)', 6, FacturationModel::sejoursTermines($db, 'faly@exemple.mg', '2027-02-14'));

// Exemple D2 : Rakoto (2 séjours terminés), fidélité 5 %
$db = neuve();
[$saisie, $devis] = demandeEtDevis($db, 2, 180000, 'rakoto@exemple.mg', '2027-02-08', '2027-02-13', 2, 0, $jour);
$id = ReservationModel::enregistrer($db, $saisie, $devis, $jour);
$ligne = $db->query("SELECT net, verse FROM reservation WHERE id = $id")->fetch();
$egal('Exemple D2 : net et versé enregistrés', [889200, 267000], [(int) $ligne['net'], (int) $ligne['verse']]);

// Exemple E : haute saison, pas de fidélité
$db = neuve();
[$saisie, $devis] = demandeEtDevis($db, 2, 180000, 'faly@exemple.mg', '2027-07-13', '2027-07-18', 2, 0, $jour);
$id = ReservationModel::enregistrer($db, $saisie, $devis, $jour);
$ligne = $db->query("SELECT net, verse FROM reservation WHERE id = $id")->fetch();
$egal('Exemple E : net et versé enregistrés (pas de fidélité)', [1350000, 405000], [(int) $ligne['net'], (int) $ligne['verse']]);

// Courriel saisi avec majuscules et espaces : le séjour est quand même rattaché au client
$db = neuve();
[$saisie, $devis] = demandeEtDevis($db, 2, 180000, '  FALY@Exemple.MG ', '2027-02-08', '2027-02-13', 2, 0, $jour);
$egal('Courriel en majuscules : fidélité 8 % reconnue', 8, $devis['remise_pct']);
$id = ReservationModel::enregistrer($db, $saisie, $devis, $jour);
$egal('Courriel enregistré sans espaces autour', 'FALY@Exemple.MG', $db->query("SELECT email FROM reservation WHERE id = $id")->fetchColumn());

// ---- R15 : réservation dans une transaction verrouillée ----

$db = neuve();
[$saisie, $devis] = demandeEtDevis($db, 2, 180000, 'inconnu@exemple.mg', '2027-02-10', '2027-02-13', 2, 0, $jour);
$avant = nombre($db);
$r1 = ReservationModel::reserver($db, $saisie, $devis, $jour);
$egal('Première réservation acceptée', true, $r1['ok']);
$egal('Elle retourne un numéro', true, is_int($r1['id']));
$egal('Une ligne ajoutée', $avant + 1, nombre($db));
$egal('Aucune transaction laissée ouverte après un succès', false, transactionOuverte($db));

$r2 = ReservationModel::reserver($db, $saisie, $devis, $jour);
$egal('Même séjour une seconde fois : refusé', false, $r2['ok']);
$egal('Refus : texte « occupé »', true, $r2['erreurs'] !== [] && str_contains($r2['erreurs'][0], 'occupé'));
$egal('Refus : aucune ligne ajoutée', $avant + 1, nombre($db));
$egal('Aucune transaction laissée ouverte après un refus', false, transactionOuverte($db));

[$chevauche, $devisChev] = demandeEtDevis($db, 2, 180000, 'autre@exemple.mg', '2027-02-12', '2027-02-15', 2, 0, $jour);
$egal('Chevauchement d\'une nuit : refusé', false, ReservationModel::reserver($db, $chevauche, $devisChev, $jour)['ok']);

[$suivant, $devisSuiv] = demandeEtDevis($db, 2, 180000, 'autre@exemple.mg', '2027-02-13', '2027-02-15', 2, 0, $jour);
$egal('Arrivée le jour d\'un départ : acceptée', true, ReservationModel::reserver($db, $suivant, $devisSuiv, $jour)['ok']);

$db->exec("UPDATE reservation SET statut = 'ANNULEE' WHERE id = " . (int) $r1['id']);
$egal('Après annulation, le même séjour est de nouveau accepté', true, ReservationModel::reserver($db, $saisie, $devis, $jour)['ok']);

// Fermeture et séjour d'un autre bungalow
$db = neuve();
[$s, $dv] = demandeEtDevis($db, 2, 180000, 'inconnu@exemple.mg', '2027-03-02', '2027-03-04', 2, 0, $jour);
$r = ReservationModel::reserver($db, $s, $dv, $jour);
$egal('Fermeture de la toiture : refusé', false, $r['ok']);
$egal('Refus : texte « fermé »', true, $r['erreurs'] !== [] && str_contains($r['erreurs'][0], 'fermé'));
[$s, $dv] = demandeEtDevis($db, 2, 180000, 'inconnu@exemple.mg', '2027-01-14', '2027-01-16', 2, 0, $jour);
$egal('Ylang occupé mais Vanille libre : accepté', true, ReservationModel::reserver($db, $s, $dv, $jour)['ok']);
[$s, $dv] = demandeEtDevis($db, 1, 120000, 'inconnu@exemple.mg', '2027-01-14', '2027-01-16', 2, 0, $jour);
$egal('Ylang 14 → 16 janvier (séjour de Rasoa) : refusé', false, ReservationModel::reserver($db, $s, $dv, $jour)['ok']);

// Exception pendant l'insertion : la transaction est fermée et l'exception relancée
$db = neuve();
[$s, $dv] = demandeEtDevis($db, 2, 180000, 'inconnu@exemple.mg', '2027-02-10', '2027-02-13', 2, 0, $jour);
$s['adultes'] = 0; // viole CHECK (adultes >= 1) : l'INSERT lève une exception
$avant = nombre($db);
$exception = false;
try {
    ReservationModel::reserver($db, $s, $dv, $jour);
} catch (PDOException $e) {
    $exception = true;
}
$egal('Exception relancée', true, $exception);
$egal('Après exception : transaction fermée', false, transactionOuverte($db));
$egal('Après exception : aucune ligne ajoutée', $avant, nombre($db));
[$s, $dv] = demandeEtDevis($db, 2, 180000, 'inconnu@exemple.mg', '2027-02-10', '2027-02-13', 2, 0, $jour);
$egal('Après exception : une réservation normale passe (pas de verrou oublié)', true, ReservationModel::reserver($db, $s, $dv, $jour)['ok']);

printf("\n%d réussis, %d échecs\n", $ok, $ko);
exit($ko === 0 ? 0 : 1);