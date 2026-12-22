<?php

namespace App\Service;

class TvaService
{
  public function __construct(private UserService $userService)
  {
  }

  public function calculateTVA(float $montant): float
  {
    $tva = 18;
    if ($tva > 0) {
      /** TVA = prix achat * TVA / 100 */
      $montantTva = ($montant * $tva) / 100;
      $nette = $montant + $montantTva;
      return $nette;
    }
    return $montant;
  }
}
