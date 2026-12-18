<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\models\DevisModel;

/** POST /devis : fait contrôler la demande par DevisModel, la chiffre si elle est acceptée, puis renvoie la vue. */
final class DevisController
{
    public function devis(): void
    {
        $db = Base::ouvrir();
        $saisie = \demande();
        $erreurs = DevisModel::verifier($db, $saisie, \jourDuFormulaire());

        $resultat = ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false];
        if ($erreurs === []) {
            $devis = DevisModel::calculer($db, $saisie);
            $resultat['lignes'] = $devis['lignes'];
            $resultat['detail'] = $devis['detail'];
        }

        \page([
            'saisie' => $saisie,
            'resultat' => $resultat,
            'message' => $erreurs
                ? ['type' => 'erreur', 'texte' => 'Demande refusée.']
                : ['type' => 'ok', 'texte' => 'Demande acceptable : voici le prix des nuits.'],
        ]);
    }
}