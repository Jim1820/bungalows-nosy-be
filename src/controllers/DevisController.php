<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

/**
 * Enchaîne les contrôles d'une demande de séjour, dans l'ordre imposé par le TP (§2.4).
 * Le contrôleur n'a plus qu'à appeler verifier() puis à afficher le résultat.
 */
final class DevisModel
{
    /**
     * @param array $saisie ['id_bungalow', 'arrivee', 'depart', 'adultes', 'enfants', ...] (voir demande() dans index.php)
     * @param string $jour  date du jour (paramètre, jamais lue ici)
     * @return string[] liste des refus (vide si la demande est acceptable)
     */
    public static function verifier(PDO $db, array $saisie, string $jour): array
    {
        // 1. Dates : si elles sont refusées, seuls ces refus s'affichent.
        $erreurs = DateModel::verifier($saisie['arrivee'], $saisie['depart'], $jour);
        if ($erreurs !== []) {
            return $erreurs;
        }

        // 2. Durée, adulte et capacité : les refus se cumulent.
        $erreurs = array_merge(
            DateModel::verifierDuree($saisie['arrivee'], $saisie['depart']),
            CapaciteModel::verifier($db, $saisie['id_bungalow'], $saisie['adultes'], $saisie['enfants'])
        );
        if ($erreurs !== []) {
            return $erreurs;
        }

        // 3. Séjour minimal et disponibilité : contrôlés seulement si la demande est valide.
        //    Les deux refus peuvent alors s'afficher ensemble.
        return array_merge(
            SejourMinimalModel::verifier($saisie['arrivee'], $saisie['depart']),
            DisponibiliteModel::verifier($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart'])
        );
    }

    /**
     * Calcule le devis d'une demande déjà acceptée par verifier().
     * Étape actuelle : nombre de nuits, prix de chaque nuit (saison, week-end) et sous-total.
     * Les remises, la taxe et l'acompte s'ajouteront ici.
     *
     * @return array ['lignes' => [[libellé, valeur], ...], 'detail' => [[nuit, prix], ...]] (formes attendues par la vue)
     */
    public static function calculer(PDO $db, array $saisie): array
    {
        $requete = $db->prepare('SELECT prix_base FROM bungalow WHERE id = :id');
        $requete->execute([':id' => $saisie['id_bungalow']]);
        $prixBase = (int) $requete->fetchColumn();

        $detail = TarifModel::prixDesNuits($prixBase, $saisie['arrivee'], $saisie['depart']);

        return [
            'lignes' => [
                ['Nombre de nuits', count($detail) . ' nuit(s)'],
                ['Sous-total', TarifModel::sousTotal($detail)],
            ],
            'detail' => $detail,
        ];
    }
}