<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

Flight::set('flight.handle_errors', false);
ini_set('display_errors', '1');
error_reporting(E_ALL);

use Bungalows\Base;
use Bungalows\controllers\DevisController;   // remplace "use ...\DateController;"

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

// Étape 1 : validation des dates (R1). Les autres contrôles viendront ensuite.

Flight::route('POST /devis', fn () => (new DevisController())->devis());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          (à compléter : capacité, disponibilité, tarification...)

Flight::route('POST /reserver', function (): void {
    $db = Base::ouvrir();
    $saisie = demande();
    $jour = jourDuFormulaire();

    $erreurs = \Bungalows\models\DevisModel::verifier($db, $saisie, $jour);
    if ($erreurs !== []) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée.'],
        ]);
        return;
    }

    $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
    $requete->execute([':id' => $saisie['id_bungalow']]);
    $prixBase = (int) $requete->fetchColumn();

    $detail = \Bungalows\models\TarifModel::prixDesNuits($prixBase, $saisie['arrivee'], $saisie['depart']);
    $nuits = [];
    foreach ($detail as [$nuit, $prix]) {
        $nuits[] = [
            'nuit' => $nuit,
            'prix' => $prix,
            'haute' => \Bungalows\models\TarifModel::saison($nuit) === \Bungalows\models\TarifModel::HAUTE,
        ];
    }

    $facture = \Bungalows\models\FacturationModel::calculer(
        $db,
        $nuits,
        (int) $saisie['adultes'],
        (string) $saisie['email'],
        (string) $saisie['arrivee'],
        $jour
    );

    $res = \Bungalows\models\ReservationModel::reserver($db, $saisie, $facture, $jour);
    if (!$res['ok']) {
        page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $res['erreurs'], 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => ['type' => 'erreur', 'texte' => 'Réservation refusée.'],
        ]);
        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => "Réservation n°{$res['id']} confirmée. Acompte versé : {$facture['acompte']} Ar."],
    ]);
});

Flight::route('POST /annuler/@id', function ($id): void {
    $id = (int) $id;
    $db = Base::ouvrir();
    $jour = jourDuFormulaire();

    $st = $db->prepare('SELECT * FROM reservation WHERE id = :id');
    $st->execute([':id' => $id]);
    $reservation = $st->fetch();

    if (!$reservation || $reservation['statut'] !== 'CONFIRMEE') {
        page([
            'message' => ['type' => 'erreur', 'texte' => "Réservation n°{$id} introuvable ou déjà annulée."],
        ]);
        return;
    }

    $resultat = \Bungalows\models\AnnulationModel::calculer(
        (int) $reservation['net'],
        (int) $reservation['verse'],
        (string) $reservation['arrivee'],
        $jour
    );

    $maj = $db->prepare(
        "UPDATE reservation
         SET statut = 'ANNULEE', penalite = :penalite, remboursement = :remboursement, annulee_le = :jour
         WHERE id = :id AND statut = 'CONFIRMEE'"
    );
    $maj->execute([
        ':penalite' => $resultat['penalite'],
        ':remboursement' => $resultat['remboursement'],
        ':jour' => $jour,
        ':id' => $id,
    ]);

    page([
        'message' => [
            'type' => 'ok',
            'texte' => "Réservation n°{$id} annulée (pénalité : {$resultat['penalite']} Ar, remboursement : {$resultat['remboursement']} Ar).",
        ],
    ]);
});

Flight::start();