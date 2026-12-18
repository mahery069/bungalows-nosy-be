<?php
declare(strict_types=1);

namespace Bungalows;

final class Validation
{
    public static function verifier(array $demande, ?array $bungalow, string $jour): array
    {
        $arrivee = $demande['arrivee'];
        $depart = $demande['depart'];
        $erreurs = [];

        // les deux dates doivent etre AAAA-MM-JJ
        if (Dates::lire($arrivee) === null) {
            $erreurs[] = "La date d'arrivee n'est pas une date valide (format AAAA-MM-JJ).";
        }
        if (Dates::lire($depart) === null) {
            $erreurs[] = "La date de depart n'est pas une date valide (format AAAA-MM-JJ).";
        }
        if ($erreurs !== []) {
            return $erreurs; 
        }

        //  l'arrivee n'est pas dans le passe 
        if ($arrivee < $jour) {
            $erreurs[] = "L'arrivee ne peut pas etre dans le passe.";
        }

        // R1 : le depart est strictement apres l'arrivee
        if ($depart <= $arrivee) {
            $erreurs[] = "Le depart doit etre strictement apres l'arrivee.";
        }

        return $erreurs;
    }
}