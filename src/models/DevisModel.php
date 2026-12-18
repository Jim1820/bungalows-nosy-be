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

        // 3. Disponibilité : contrôlée seulement si la demande est valide.
        return DisponibiliteModel::verifier($db, $saisie['id_bungalow'], $saisie['arrivee'], $saisie['depart']);
    }
}