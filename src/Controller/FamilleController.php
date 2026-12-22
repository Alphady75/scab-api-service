<?php

namespace App\Controller;

use App\DTO\Article\FamilleDTO;
use App\Entity\FamilleArticle;
use App\Repository\FamilleArticleRepository;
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

#[Route('/api/familles-articles', name: 'api_famille_')]
#[Security(name: 'BearerAuth')]
final class FamilleController extends AbstractController
{
    public function __construct(
        private FamilleArticleRepository $familleArticleRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/familles-articles",
        summary: "Liste des familles d'articles",
        description: "Retourne la liste paginée des familles d'articles"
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
        description: "Liste des familles d'article"
    )]
    #[OA\Tag(name: "Familles d'articles (Regroupement des articles par famille)")]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $familles = $this->familleArticleRepository->findBy([], null, $limit, $offset);
        $total = $this->familleArticleRepository->count([]);

        return $this->json([
            'data' => $familles,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'famille:read'
        ]);
    }


    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/familles-articles/create",
        summary: "Créer une famille d'aarticle",
        description: "Permet de créer une nouvelle famille d'aarticle. Lors de la création, on met à jour les autres famille d'aarticles en cours (sauf celle qui vient d'être crée)"
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Équipements des agents"),
                new OA\Property(property: "description", type: "string", example: "Articles utilisés par les agents de sécurité pour leurs missions quotidiennes."),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Famille d'article d'article créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création de la famille d'article"),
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
    #[OA\Tag(name: "Familles d'articles (Regroupement des articles par famille)")]
    public function create(Request $request): JsonResponse
    {
        /** @var FamilleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            FamilleDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {

            $famille = new FamilleArticle();
            $famille->setName($dto->name);
            $famille->setDescription($dto->description);
            $this->entityManager->persist($famille);
            $this->entityManager->flush();

            return $this->json(
                $famille,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'famille:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création de la famille d'article",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/familles-articles/read/{id}",
        summary: "Détails d'une famille d'aarticle",
        description: "Permet de récupérer les informations complètes d'une famille d'aarticle via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la famille d'article",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Famille d'article trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Famille d'article introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Famille d'article introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Familles d'articles (Regroupement des articles par famille)")]
    public function read(int $id): JsonResponse
    {
        $famille = $this->familleArticleRepository->find($id);

        if (!$famille) {
            return $this->json(
                ['message' => 'famille introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $famille,
            Response::HTTP_OK,
            [],
            ['groups' => 'famille:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/familles-articles/update/{id}",
        summary: "Modifier une famille d'aarticle",
        description: "Permet de mettre à jour les informations d'une famille d'aarticle existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la famille d'article à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Équipements des agents"),
                new OA\Property(property: "objectif", type: "string", example: "Objectif pour cette famille d'aarticle"),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Famille d'article mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Famille d'article ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Famille d'article introuvable")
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
    #[OA\Tag(name: "Familles d'articles (Regroupement des articles par famille)")]
    public function update(Request $request, FamilleArticle $famille): JsonResponse
    {
        /** @var FamilleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            FamilleDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $famille->setName(strtoupper($dto->name));
        $famille->setDescription($dto->description);
        $this->entityManager->flush();

        return $this->json(
            $famille,
            Response::HTTP_OK,
            [],
            ['groups' => 'famille:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/familles-articles/delete/{id}",
        summary: "Supprimer une famille d'aarticle",
        description: "Permet de supprimer une famille d'aarticle existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la famille d'article à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Famille d'article supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Famille d'article introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Famille d'article introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Familles d'articles (Regroupement des articles par famille)")]
    public function delete(FamilleArticle $famille): JsonResponse
    {
        $this->entityManager->remove($famille);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
