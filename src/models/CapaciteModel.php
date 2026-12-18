<?php
declare(strict_types=1);

namespace Bungalows\models;

use PDO;

final class CapaciteModel
{
    /** Places occupées : intdiv($enfants + 1, 2) est « enfants / 2 » arrondi au supérieur. */
    public static function placesOccupees(int $adultes, int $enfants): int
    {
        return $adultes + intdiv($enfants + 1, 2);
    }

    /** @return string[] liste des refus (vide si adulte et capacité sont acceptables) */
    public static function verifier(PDO $db, int $idBungalow, int $adultes, int $enfants): array
    {
        $erreurs = [];

        if ($adultes < 1) {
            $erreurs[] = 'Il faut au moins un adulte.';
        }
        if ($enfants < 0) {
            $erreurs[] = "Le nombre d'enfants ne peut pas être négatif.";
            return $erreurs;
        }

        $requete = $db->prepare('SELECT nom, capacite FROM bungalow WHERE id = :id');
        $requete->execute([':id' => $idBungalow]);
        $bungalow = $requete->fetch();
        if ($bungalow === false) {
            $erreurs[] = "Le bungalow n° $idBungalow n'existe pas.";
            return $erreurs;
        }

        $places = self::placesOccupees($adultes, $enfants);
        $capacite = (int) $bungalow['capacite'];
        if ($places > $capacite) {
            $erreurs[] = "Capacité dépassée : $adultes adulte(s) et $enfants enfant(s) occupent $places place(s), "
                . "le bungalow {$bungalow['nom']} en offre $capacite.";
        }
        return $erreurs;
    }
}