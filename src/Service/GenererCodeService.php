<?php

namespace App\Service;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\RequestStack;

class GenererCodeService
{
   private $request;

   private array $ignoredWords = [
      'de',
      'des',
      'du',
      'la',
      'le',
      'les',
      'et',
      "d'",
      'à',
      'd'
   ];

   public function __construct(private EntityManagerInterface $manager, RequestStack $requestStack)
   {
      $this->request = $requestStack->getCurrentRequest();
   }

   public function generateRandomCode(int $limit = 20): string
   {
      // Créer un tableau de caractères (lettres et chiffres)
      $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
      // Mélanger les caractères et sélectionner 20 caractères aléatoires
      $randomCode = '';
      for ($i = 0; $i < $limit; $i++) {
         $randomCode .= $characters[random_int(0, strlen($characters) - 1)];
      }
      return $randomCode;
   }

   /**
    * Permet de stocker le code de réinitialisation du mot de passe en session
    *
    * @param string $code
    * @return void
    */
   public function setCodeInSession(string $code)
   {
      if ($code) {
         // Enregistrement de la valeur en session
         $this->request->getSession()->set('code', $code);

         // Autre façon d'accéder à la session
         return $this->request->getSession()->get('code');
      }
   }

   /**
    * Permet de recuperer le code de réinitialisation du mot de passe en session
    *
    * @return void
    */
   public function getCodeInSession()
   {
      return $this->request->getSession()->get('code');
   }

   /**
    * Summary of generate
    * @param string $name
    * @return string
    */
   public function codification(string $name): string
   {
      $words = preg_split('/\s+/', strtolower(trim($name)));

      $code = '';

      foreach ($words as $word) {
         // Ignorer mots courts ou mots inutiles
         if (strlen($word) <= 3 || in_array($word, $this->ignoredWords)) {
            continue;
         }

         $code .= strtoupper($word[0]);
      }

      return strtoupper($code);
   }
}
