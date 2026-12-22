<?php

namespace App\Controller;

use App\DTO\Article\DeviseDTO;
use App\Entity\Devise;
use App\Repository\DeviseRepository;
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

#[Route('/api/devises', name: 'api_devise_')]
#[Security(name: 'BearerAuth')]
final class DeviseController extends AbstractController
{
    public function __construct(
        private DeviseRepository $deviseRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/devises",
        summary: "Liste des devises",
        description: "Retourne la liste paginée des devises"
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
        description: "Liste des devises"
    )]
    #[OA\Tag(name: "Devises (Monnaies utilisés sur : articles, demandes et engagements")]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $devises = $this->deviseRepository->findBy([], null, $limit, $offset);
        $total = $this->deviseRepository->count([]);

        return $this->json([
            'data' => $devises,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'devise:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/devises/create",
        summary: "Créer une devise",
        description: "Permet de créer une nouvelle devise en associant un département et un responsable."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Devise Informatique"),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Devise créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création de la devise"),
                new OA\Property(property: "details", type: "string", example: "Le nom est obligatoire")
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
    #[OA\Tag(name: "Devises (Monnaies utilisés sur : articles, demandes et engagements")]
    public function create(Request $request): JsonResponse
    {
        /** @var DeviseDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            DeviseDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $devise = new Devise();
            $devise->setName($dto->name);
            $this->entityManager->persist($devise);
            $this->entityManager->flush();

            return $this->json(
                $devise,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'devise:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création de la devise",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/devises/read/{id}",
        summary: "Détails d'une devise",
        description: "Permet de récupérer les informations complètes d'une devise via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la devise",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Devise trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Devise introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Devise introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Devises (Monnaies utilisés sur : articles, demandes et engagements")]
    public function read(int $id): JsonResponse
    {
        $devise = $this->deviseRepository->find($id);
        if (!$devise) {
            return $this->json(
                ['message' => 'devise introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }
        return $this->json(
            $devise,
            Response::HTTP_OK,
            [],
            ['groups' => 'devise:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/devises/update/{id}",
        summary: "Modifier une devise",
        description: "Permet de mettre à jour les informations d'une devise existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la devise à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Fcfa"),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Devise mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Devise ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Devise introuvable")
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
    #[OA\Tag(name: "Devises (Monnaies utilisés sur : articles, demandes et engagements")]
    public function update(Request $request, Devise $devise): JsonResponse
    {
        /** @var DeviseDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            DeviseDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $devise->setName($dto->name);
        $this->entityManager->flush();

        return $this->json(
            $devise,
            Response::HTTP_OK,
            [],
            ['groups' => 'devise:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/devises/delete/{id}",
        summary: "Supprimer une devise",
        description: "Permet de supprimer une devise existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la devise à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Devise supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Devise introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Devise introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Devises (Monnaies utilisés sur : articles, demandes et engagements")]
    public function delete(Devise $devise): JsonResponse
    {
        if (!$devise) {
            return new JsonResponse([
                'message' => 'Devise introuvable'
            ], Response::HTTP_NOT_FOUND);
        }
        $this->entityManager->remove($devise);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
