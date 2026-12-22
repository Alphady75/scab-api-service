<?php

namespace App\Controller;

use App\Repository\StepRepository;
use Nelmio\ApiDocBundle\Attribute\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

#[Route('/api/steps', name: 'api_step_')]
#[Security(name: 'BearerAuth')]
final class StepsController extends AbstractController
{
    public function __construct(
        private StepRepository $stepRepository,
    ) {
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/steps/read/{id}",
        summary: "Détails d'une étape",
        description: "Permet de récupérer les informations complètes d'une étape via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'étape",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Etape trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Etape introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Etape introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Etapes (workflow des étapes de validation)')]
    public function read(int $id): JsonResponse
    {
        $step = $this->stepRepository->find($id);

        if (!$step) {
            return $this->json(
                ['message' => 'Etape introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $step,
            Response::HTTP_OK,
            [],
            ['groups' => 'step:read']
        );
    }
}
