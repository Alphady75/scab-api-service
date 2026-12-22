<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'home', methods: ['GET'])]
    #[OA\Get(
        summary: "La page d'accueil",
        description: "Permet d'acceder à la page d'accueil."
    )]
    #[OA\Tag(name: 'Accueil')]
    public function home(): JsonResponse
    {
        return $this->json([
            'message' => "Welcome to SCAB Congo API, I'm an awesome Web Service for your SCAB Congo APP 😇",
        ], Response::HTTP_OK);
    }
}
