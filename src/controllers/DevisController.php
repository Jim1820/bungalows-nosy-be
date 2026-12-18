<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\models\CapaciteModel;
use Bungalows\models\DateModel;

/** POST /devis : enchaîne les contrôles, du plus général au plus précis, puis renvoie la vue. */
final class DevisController
{
    public function devis(): void
    {
        $saisie = \demande();

        // 1. Dates : si elles sont refusées, seuls ces refus s'affichent.
        $erreurs = DateModel::verifier($saisie['arrivee'], $saisie['depart'], \jourDuFormulaire());

        // 2. Durée, adulte et capacité : les refus se cumulent.
        if ($erreurs === []) {
            $erreurs = array_merge(
                DateModel::verifierDuree($saisie['arrivee'], $saisie['depart']),
                CapaciteModel::verifier(Base::ouvrir(), $saisie['id_bungalow'], $saisie['adultes'], $saisie['enfants'])
            );
        }

        \page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => $erreurs
                ? ['type' => 'erreur', 'texte' => 'Demande refusée.']
                : ['type' => 'ok', 'texte' => 'Demande acceptable (dates, durée, adulte et capacité contrôlés).'],
        ]);
    }
}