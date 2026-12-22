<?php

namespace App\Controller;

use App\DTO\AnneeDTO;
use App\DTO\AnneeEditDTO;
use App\Entity\Annee;
use App\Enum\AnneeStatut;
use App\Repository\AnneeRepository;
use App\Service\AnneeService;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use OpenApi\Attributes as OA;

#[Route('/api/annees', name: 'api_annee_')]
#[Security(name: 'BearerAuth')]
final class AnneeController extends AbstractController
{
    public function __construct(
        private AnneeRepository $anneeRepository,
        private EntityManagerInterface $entityManager,
        private AnneeService $anneeService,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/annees",
        summary: "Liste des années d'exercices",
        description: "Retourne la liste paginée des années"
    )]
    #[OA\Parameter(
        name: "page",
        in: "query",
        required: false,
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Parameter(
        name: "limit",
        in: "query",
        required: false,
        schema: new OA\Schema(type: "integer", example: 10)
    )]
    #[OA\Response(
        response: 200,
        description: "Liste des années d'exercices"
    )]
    #[OA\Tag(name: "Années d'exercices (Harchivage et structuration des données par période)")]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $annees = $this->anneeRepository->findBy([], null, $limit, $offset);
        $total = $this->anneeRepository->count([]);

        return $this->json([
            'data' => $annees,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'annee:read'
        ]);
    }


    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/annees/create",
        summary: "Créer une année",
        description: "Permet de créer une nouvelle année. Lors de la création, on met à jour les autres années en cours (sauf celle qui vient d'être crée)"
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "2026, 2027"),
                new OA\Property(property: "start_at", type: "date", example: "2026-04-20"),
                new OA\Property(property: "objectif", type: "string", example: "Objectif pour cette année"),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Annee créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création de l'année"),
            ]
        )
    )]
    #[OA\Response(
        response: 422,
        description: "Erreur de validation",
        content: new OA\JsonContent(
            type: "array",
            items: new OA\Items(
                properties: [
                    new OA\Property(property: "propertyPath", type: "string"),
                    new OA\Property(property: "message", type: "string")
                ]
            )
        )
    )]
    #[OA\Tag(name: "Années d'exercices (Harchivage et structuration des données par période)")]
    public function create(Request $request): JsonResponse
    {
        /** @var AnneeDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            AnneeDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {

            $annee = new Annee();
            $startAt = \DateTime::createFromFormat('Y-m-d', $dto->start_at);
            $endAt = $this->anneeService->calculateDateEnd($startAt);

            // 1. Mettre à jour les autres années en cours (sauf celle qu'on vient de créer)
            $currentAnnees = $this->anneeRepository->findBy([
                'statut' => AnneeStatut::EN_COURS,
            ]);

            foreach ($currentAnnees as $currentAnnee) {
                $currentAnnee->setStatut(AnneeStatut::TERMINER);
            }
            $this->entityManager->flush();

            $annee->setName($dto->name);
            $annee->setObjectif($dto->objectif);
            $annee->setStartAt($startAt);
            $annee->setEndAt($endAt);
            $annee->setStatut(AnneeStatut::EN_COURS);
            $this->entityManager->persist($annee);
            $this->entityManager->flush();

            return $this->json(
                $annee,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'annee:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création de l'année",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/annees/read/{id}",
        summary: "Détails d'une année",
        description: "Permet de récupérer les informations complètes d'une année via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'année",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Annee trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Annee introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Annee introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Années d'exercices (Harchivage et structuration des données par période)")]
    public function read(int $id): JsonResponse
    {
        $annee = $this->anneeRepository->find($id);

        if (!$annee) {
            return $this->json(
                ['message' => 'Année introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $annee,
            Response::HTTP_OK,
            [],
            ['groups' => 'annee:read']
        );
    }

    #[Route('/currente', name: 'currente', methods: ['GET'])]
    #[OA\Get(
        path: "/api/annees/currente",
        summary: "Détails de l'année en cours",
        description: "Permet de récupérer l'année en cours."
    )]
    #[OA\Response(
        response: 200,
        description: "Annee trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Annee introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Annee introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Années d'exercices (Harchivage et structuration des données par période)")]
    public function currente(): JsonResponse
    {
        $annee = $this->anneeRepository->findOneBy(['statut' => AnneeStatut::EN_COURS]);

        if (!$annee) {
            return $this->json(
                ['message' => 'Année introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $annee,
            Response::HTTP_OK,
            [],
            ['groups' => 'annee:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/annees/update/{id}",
        summary: "Modifier une année",
        description: "Permet de mettre à jour les informations d'une année existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'année à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "2026, 2027"),
                new OA\Property(property: "objectif", type: "string", example: "Objectif pour cette année"),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Annee mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Annee ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Annee introuvable")
            ]
        )
    )]
    #[OA\Response(
        response: 422,
        description: "Erreur de validation",
        content: new OA\JsonContent(
            type: "array",
            items: new OA\Items(
                properties: [
                    new OA\Property(property: "propertyPath", type: "string"),
                    new OA\Property(property: "message", type: "string")
                ]
            )
        )
    )]
    #[OA\Tag(name: "Années d'exercices (Harchivage et structuration des données par période)")]
    public function update(Request $request, Annee $annee): JsonResponse
    {
        /** @var AnneeEditDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            AnneeEditDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $annee->setName(strtoupper($dto->name));
        $annee->setObjectif($dto->objectif);
        $this->entityManager->flush();

        return $this->json(
            $annee,
            Response::HTTP_OK,
            [],
            ['groups' => 'annee:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/annees/delete/{id}",
        summary: "Supprimer une année",
        description: "Permet de supprimer une année existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'année à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Annee supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Annee introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Annee introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Années d'exercices (Harchivage et structuration des données par période)")]
    public function delete(annee $annee): JsonResponse
    {
        $this->entityManager->remove($annee);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
