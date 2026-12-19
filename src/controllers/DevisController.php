<?php
declare(strict_types=1);

namespace Bungalows\controllers;

use Bungalows\Base;
use Bungalows\models\DevisModel;
use Bungalows\models\FacturationModel;
use Bungalows\models\TarifModel;

final class DevisController
{
    /** POST /devis : vérifie la demande puis calcule le devis. */
    public function devis(): void
    {
        $db = Base::ouvrir();
        $saisie = \demande();
        $jour = \jourDuFormulaire();

        $erreurs = DevisModel::verifier($db, $saisie, $jour);
        if ($erreurs !== []) {
            \page([
                'saisie' => $saisie,
                'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false],
                'message' => ['type' => 'erreur', 'texte' => 'Demande refusée.'],
            ]);
            return;
        }

        $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $requete->execute([':id' => $saisie['id_bungalow']]);
        $prixBase = (int) $requete->fetchColumn();

        $detail = TarifModel::prixDesNuits($prixBase, $saisie['arrivee'], $saisie['depart']);
        $nuits = [];
        foreach ($detail as [$nuit, $prix]) {
            $nuits[] = ['nuit' => $nuit, 'prix' => $prix, 'haute' => TarifModel::saison($nuit) === TarifModel::HAUTE];
        }

        $facture = FacturationModel::calculer(
            $db,
            $nuits,
            (int) $saisie['adultes'],
            (string) $saisie['email'],
            (string) $saisie['arrivee'],
            $jour
        );

        $lignes = [
            ['Nombre de nuits', $facture['nb_nuits'] . ' nuit(s)'],
            ['Sous-total', $facture['sous_total']],
        ];
        if ($facture['remise_pct'] > 0) {
            $lignes[] = ['Remise ' . $facture['remise_type'] . ' (' . $facture['remise_pct'] . ' %)', -$facture['remise']];
        } else {
            $lignes[] = ['Remise', 0];
        }
        $lignes[] = ['Net (hébergement)', $facture['net']];
        $lignes[] = ['Taxe de séjour', $facture['taxe']];
        $lignes[] = ['Total à payer', $facture['total']];
        $lignes[] = ['Acompte à verser', $facture['acompte']];

        \page([
            'saisie' => $saisie,
            'resultat' => [
                'erreurs' => [],
                'lignes' => $lignes,
                'detail' => $detail,
                'reservable' => true,
            ],
            'message' => ['type' => 'ok', 'texte' => 'Devis calculé.'],
        ]);
    }
}
