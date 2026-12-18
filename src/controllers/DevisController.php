<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\models\DevisModel;

/** POST /devis : fait contrôler la demande par DevisModel, puis renvoie la vue. */
final class DevisController
{
    public function devis(): void
    {
        $saisie = \demande();
        $erreurs = DevisModel::verifier(Base::ouvrir(), $saisie, \jourDuFormulaire());

        \page([
            'saisie' => $saisie,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
            'message' => $erreurs
                ? ['type' => 'erreur', 'texte' => 'Demande refusée.']
                : ['type' => 'ok', 'texte' => 'Demande acceptable : dates, durée, adulte, capacité et disponibilité contrôlées.'],
        ]);
    }
}