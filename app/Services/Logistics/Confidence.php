<?php

namespace App\Services\Logistics;

/**
 * Niveau de confiance attaché à un résultat de calcul logistique.
 *
 * label() reprend aujourd'hui simplement la valeur de l'enum sous une forme
 * lisible côté affichage ; la méthode existe dès maintenant pour permettre
 * une formulation différente (ou une traduction) plus tard sans toucher aux
 * appelants qui utilisent déjà label().
 */
enum Confidence: string
{
    case Faible = 'faible';
    case Moyenne = 'moyenne';
    case Elevee = 'elevee';

    public function label(): string
    {
        return match ($this) {
            self::Faible => 'Faible',
            self::Moyenne => 'Moyenne',
            self::Elevee => 'Élevée',
        };
    }

    private function rang(): int
    {
        return match ($this) {
            self::Faible => 0,
            self::Moyenne => 1,
            self::Elevee => 2,
        };
    }

    /**
     * Renvoie la plus faible des confidences données. Utilisé quand un
     * résultat est composé à partir de plusieurs entrées et ne doit jamais
     * afficher plus de confiance que son entrée la moins fiable.
     */
    public static function laPlusFaible(self ...$confidences): self
    {
        $plusFaible = self::Elevee;

        foreach ($confidences as $confidence) {
            if ($confidence->rang() < $plusFaible->rang()) {
                $plusFaible = $confidence;
            }
        }

        return $plusFaible;
    }
}
