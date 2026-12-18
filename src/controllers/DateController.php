<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\models\DateModel;

final class DateController
{
    /** POST /devis : étape 1, validation des dates seulement. */
    public function valider(): void
    {
        $saisie = \demande();
        $erreurs = DateModel::verifier($saisie['arrivee'], $saisie['depart'], \jourDuFormulaire());

        \page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => $erreurs
                ? ['type' => 'erreur', 'texte' => 'Demande refusée.']
                : ['type' => 'ok', 'texte' => 'Dates valides.'],
        ]);
    }
}