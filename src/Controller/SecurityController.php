<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


#[Route('/api', name: 'api_')]
class SecurityController extends AbstractController
{
    public function __construct() {}

    #[Route('/login', name: 'login', methods: ['POST', 'GET'])]
    #[OA\Post(
        summary: "Connexion utilisateur",
        description: "Authentification via JWT. Retourne les infos utilisateur si succès",
        tags: ["Auth"]
    )]
    #[OA\RequestBody(
        content: new OA\JsonContent(
            required: ['username', 'password'],
            properties: [
                new OA\Property(property: "username", type: "string", example: "John"),
                new OA\Property(property: "password", type: "string", example: "123456"),

            ]
        )
    )]
    public function login(): JsonResponse
    {
        return $this->json([
            "status" => 201,
            'message' => "Log in To SCAB API"
        ]);
    }

    #[Route('/logout', name: 'logout', methods: ['POST'])]
    #[OA\Post(
        summary: "Déconnexion de l'utilisateur",
        description: "Invalide la session ou le token côté client. Le serveur ne gère pas directement l'invalidation du JWT (stateless), mais cette route peut être utilisée pour déclencher la suppression du token côté client.",
        tags: ["Auth"],
        security: [["BearerAuth" => []]]
    )]
    public function logout(): Response
    {
        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
