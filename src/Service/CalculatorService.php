<?php

namespace App\Service;

use App\Entity\Article;

class CalculatorService
{
  public function __construct(
    private TvaService $tvaService
  ) {
  }

  /**
   * Calculate montant
   * @param mixed $data
   * @return int
   */
  public function calculate($data = []): float
  {
    $total = 0;

    foreach ($data as $item) {
      $totalItem = 0;
      if ($item->getMontant()) {
        $totalItem = $item->getMontant();
      }
      $total += $totalItem;
    }

    return $total;
  }

  /**
   * Caluculate montant
   * @param mixed $data
   * @return int
   */
  public function estimateMontant($data): float
  {
    $total = 0;
    foreach ($data as $item) {
      $totalItem = 0;
      $totalItem = $item->getMontant();
      $total += $totalItem;
    }
    return $total;
  }

  /**
   * Summary of venteTotal
   * @param mixed $data
   * @return float|int
   */
  public function estimateEngagementsTotal($data): float
  {
    $total = 0;
    foreach ($data as $item) {
      /** @var Article $article */
      $article = $item->getArticle();
      if ($article) {
        $totalItem = 0;
        $totalItem = $article->getPrix() * $item->getQuantite();
        $total += $totalItem;
      }
    }
    return $total;
  }

  /**
   * Get total by quantité
   *
   * @param mixed $data
   * @return float
   */
  public function estimateTotalQuantities($data = []): float
  {
    $totalQuantite = 0;
    foreach ($data as $item) {
      $totalItem = 0;
      $totalItem = $item->getQuantite();
      $totalQuantite += $totalItem;
    }
    return $totalQuantite;
  }
}
