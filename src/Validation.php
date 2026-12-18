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
   // R3 capacite 2 ENFANTS
        if ($bungalow === null) {
            $erreurs[] = "Ce bungalow n'existe pas.";
        } else {
            $places = $demande['adultes'] + intdiv($demande['enfants'] + 1, 2);
            if ($places > $bungalow['capacite']) {
                $erreurs[] = sprintf(
                    "Capacite depassee : %d place(s) necessaire(s), %d disponible(s) dans %s.",
                    $places,
                    $bungalow['capacite'],
                    $bungalow['nom']
                );
            }
        }


                // R4 : 30 nuits au plus
        if (Dates::ecartJours($arrivee, $depart) > 30) {
            $erreurs[] = "Le sejour ne peut pas depasser 30 nuits.";
        }

        // R4 : au moins un adulte
        if ($demande['adultes'] < 1) {
            $erreurs[] = "Il faut au moins un adulte.";
        }

        return $erreurs;
    }
}