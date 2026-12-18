<?php
declare(strict_types=1);

namespace Bungalows\models;

use Bungalows\Dates;

/**
 * Niveau 2 : séjour minimal (exigence R7).
 *
 * - 5 nuits si au moins une nuit tombe entre le 24 décembre et le 1er janvier (inclus) ;
 * - sinon 3 nuits si au moins une nuit est de haute saison ;
 * - sinon 1 nuit.
 * L'exigence la plus forte s'applique. Une nuit est désignée par la date du soir :
 * le jour du départ n'est pas une nuit (un séjour du 22 au 24 décembre ne contient pas la nuit du 24).
 */
final class SejourMinimalModel
{
    /** Nombre minimal de nuits exigé pour ce séjour (5, 3 ou 1). Les dates doivent être valides. */
    public static function nuitsMinimales(string $arrivee, string $depart): int
    {
        $nuits = Dates::nuits($arrivee, $depart);

        // 24 décembre - 31 décembre, et 1er janvier : « MM-JJ » >= 12-24, ou égal à 01-01.
        foreach ($nuits as $nuit) {
            $md = substr($nuit, 5, 5);
            if ($md >= '12-24' || $md === '01-01') {
                return 5;
            }
        }
        foreach ($nuits as $nuit) {
            if (TarifModel::saison($nuit) === TarifModel::HAUTE) {
                return 3;
            }
        }
        return 1;
    }

    /**
     * @return string[] liste des refus (vide si le séjour est assez long)
     *                  Si une date est invalide ou si le départ n'est pas après l'arrivée, rien n'est contrôlé ici
     *                  (ces refus relèvent de DateModel).
     */
    public static function verifier(string $arrivee, string $depart): array
    {
        if (Dates::lire($arrivee) === null || Dates::lire($depart) === null || $depart <= $arrivee) {
            return [];
        }

        $minimum = self::nuitsMinimales($arrivee, $depart);
        $nuits = Dates::ecartJours($arrivee, $depart);
        if ($nuits >= $minimum) {
            return [];
        }

        $raison = $minimum === 5
            ? 'au moins une nuit entre le 24 décembre et le 1er janvier'
            : 'au moins une nuit de haute saison';
        return ["Séjour minimal de $minimum nuits ($raison) : $nuits nuit(s) demandée(s)."];
    }
}