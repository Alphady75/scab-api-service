<?php

namespace App\Service;

use JsonException;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class UploadService
{
   private string $targetDirectory;

   public function __construct(
      ParameterBagInterface $params,
      private SluggerInterface $slugger
   ) {
      $this->targetDirectory = $params->get('uploads_directory');
   }

   public function uploadFile(UploadedFile $uploadedFile)
   {
      if (!$uploadedFile->isValid()) {
         throw new JsonException(
            'Erreur lors de l\'upload : ' . $uploadedFile->getErrorMessage(),
            400
         );
      }

      $defaultAllowedTypes = [
         'image/jpeg',
         'image/png',
         'image/webp',
         'image/gif',
         'application/pdf',
      ];

      $mimeType = $uploadedFile->getMimeType();

      if (!$mimeType || !in_array($mimeType, $defaultAllowedTypes, true)) {
         throw new JsonException('Type de fichier non autorisé.', 400);
      }

      $originalFilename = pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);

      // sécurité supplémentaire : éviter les noms vides
      if (!$originalFilename) {
         $originalFilename = 'file';
      }

      $safeFilename = $this->slugger->slug($originalFilename)->lower();

      $extension = $uploadedFile->guessExtension();

      // fallback si extension inconnue
      if (!$extension) {
         $extension = match ($mimeType) {
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'bin',
         };
      }

      $fileName = $safeFilename . '-' . uniqid('', true) . '.' . $extension;

      try {
         $uploadedFile->move($this->targetDirectory, $fileName);
      } catch (\Exception $e) {
         throw new JsonException(
            'Échec de l\'enregistrement du fichier : ' . $e->getMessage(),
            500
         );
      }

      // ⚠️ correction importante : retourner le vrai fichier
      return $fileName;
   }
}