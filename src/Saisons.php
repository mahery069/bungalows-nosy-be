<?php
declare(strict_types=1);

namespace Bungalows;


final class Saisons
{
    public const HAUTE = 150;
    public const MOYENNE = 120;
    public const BASSE = 100;
        public const SANS_MAJORATION = 100;
    public const MAJORATION_WEEKEND = 120;
        public const MIN_NOEL = 5;
    public const MIN_HAUTE = 3;
    public const MIN_STANDARD = 1;

  
    public static function coefficient(string $nuit): int
    {
        $md = substr($nuit, 5); // 'MM-JJ' 

        // Haute  15 juillet au 15 septembre 15 decembre au 5 janvier (autour du 31 decembre)
        if (($md >= '07-15' && $md <= '09-15') || $md >= '12-15' || $md <= '01-05') {
            return self::HAUTE;
        }

        // Moyenne  1er mai au 14 juillet 16 septembre au 30 novembre
        if (($md >= '05-01' && $md <= '07-14') || ($md >= '09-16' && $md <= '11-30')) {
            return self::MOYENNE;
        }

        // Basse  le reste 6 janvier au 30 avril, 1er au 14 decembre
        return self::BASSE;
    }

    // Vrai si la nuit est de haute saison
    public static function estHaute(string $nuit): bool
    {
        return self::coefficient($nuit) === self::HAUTE;
    }




    public static function estWeekend(string $nuit): bool
    {
        $jour = (int) Dates::lire($nuit)->format('N'); 
        return $jour === 5 || $jour === 6;
    }

    // Prixnuit = base x saison% x week-end% / 10 000,
    public static function prixNuit(int $prixBase, string $nuit): int
    {
        $weekend = self::estWeekend($nuit) ? self::MAJORATION_WEEKEND : self::SANS_MAJORATION;
        return intdiv($prixBase * self::coefficient($nuit) * $weekend + 5000, 10000);
    }



        // Detail liste de paires [nuit, prix]
    public static function detailNuits(int $prixBase, string $arrivee, string $depart): array
    {
        $detail = [];
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $detail[] = [$nuit, self::prixNuit($prixBase, $nuit)];
        }
        return $detail;
    }


//VERFIER NOEL
    public static function estPeriodeNoel(string $nuit): bool
    {
        $md = substr($nuit, 5); // 'MM-JJ'
        return $md >= '12-24' || $md <= '01-01';
    }

//VERIFIER si dans une saison 
    public static function contientHauteSaison(string $arrivee, string $depart): bool
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::estHaute($nuit)) {
                return true;
            }
        }
        return false;
    }


     public static function sejourMinimal(string $arrivee, string $depart): int
    {
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            if (self::estPeriodeNoel($nuit)) {
                return self::MIN_NOEL;
            }
        }
        return self::contientHauteSaison($arrivee, $depart) ? self::MIN_HAUTE : self::MIN_STANDARD;
    }

}


