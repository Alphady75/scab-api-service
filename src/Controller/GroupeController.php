<?php

namespace App\Controller;

use App\DTO\CroupeDTO;
use App\Entity\Groupe;
use App\Repository\GroupeRepository;
use App\Service\GenererCodeService;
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

#[Route('/api/groupes', name: 'api_groupe_')]
#[Security(name: 'BearerAuth')]
final class GroupeController extends AbstractController
{
    public function __construct(
        private GroupeRepository $groupeRepository,
        private EntityManagerInterface $entityManager,
        private GenererCodeService $genererCodeService,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/groupes",
        summary: "Liste des groupes",
        description: "Retourne la liste paginée des groupes"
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
        description: "Liste des groupes"
    )]
    #[OA\Tag(name: "Groupes d'utilisateurs")]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $groupes = $this->groupeRepository->findBy([], null, $limit, $offset);
        $total = $this->groupeRepository->count([]);

        return $this->json([
            'data' => $groupes,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'groupe:read'
        ]);
    }


    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/groupes/create",
        summary: "Créer un groupe",
        description: "Permet de créer un nouveau groupe en associant un département et un responsable."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Moyens généraux"),
                new OA\Property(property: "description", type: "string", example: "Description du groupe"),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "groupe créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création du groupe"),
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
    #[OA\Tag(name: "Groupes d'utilisateurs")]
    public function create(Request $request): JsonResponse
    {
        /** @var CroupeDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            CroupeDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $groupe = new Groupe();
            $groupe->setName($dto->name);
            $groupe->setCode($this->genererCodeService->codification(($dto->name)));
            $groupe->setDescription($dto->description);
            $this->entityManager->persist($groupe);
            $this->entityManager->flush();

            return $this->json(
                $groupe,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'groupe:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création du groupe",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/groupes/read/{id}",
        summary: "Détails d'un groupe",
        description: "Permet de récupérer les informations complètes d'un groupe via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du groupe",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "groupe trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "groupe introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "groupe introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Groupes d'utilisateurs")]
    public function read(int $id): JsonResponse
    {
        $groupe = $this->groupeRepository->find($id);

        if (!$groupe) {
            return $this->json(
                ['message' => 'groupe introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $groupe,
            Response::HTTP_OK,
            [],
            ['groups' => 'groupe:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/groupes/update/{id}",
        summary: "Modifier un groupe",
        description: "Permet de mettre à jour les informations d'un groupe existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du groupe à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Moyens généraux"),
                new OA\Property(property: "description", type: "string", example: "Description du groupe"),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "groupe mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "groupe ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "groupe introuvable")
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
    #[OA\Tag(name: "Groupes d'utilisateurs")]
    public function update(Request $request, Groupe $groupe): JsonResponse
    {
        /** @var CroupeDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            CroupeDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $groupe->setName(strtoupper($dto->name));
        $groupe->setCode($this->genererCodeService->codification(($dto->name)));
        $groupe->setDescription($dto->description);
        $this->entityManager->flush();

        return $this->json(
            $groupe,
            Response::HTTP_OK,
            [],
            ['groups' => 'groupe:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/groupes/delete/{id}",
        summary: "Supprimer un groupe",
        description: "Permet de supprimer un groupe existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du groupe à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "groupe supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "groupe introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "groupe introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Groupes d'utilisateurs")]
    public function delete(Groupe $groupe): JsonResponse
    {
        $this->entityManager->remove($groupe);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
