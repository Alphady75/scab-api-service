<?php

namespace App\Controller;

use App\DTO\RoleDTO;
use App\Entity\Role;
use App\Repository\RoleRepository;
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

#[Route('/api/roles', name: 'api_role_')]
#[Security(name: 'BearerAuth')]
final class RoleController extends AbstractController
{
    public function __construct(
        private RoleRepository $roleRepository,
        private EntityManagerInterface $entityManager,
        private GenererCodeService $genererCodeService,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {
    }


    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/roles",
        summary: "Liste des roles",
        description: "Retourne la liste paginée des roles"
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
        description: "Liste des roles"
    )]
    #[OA\Tag(name: 'Roles (Les fonction des utilisateur)')]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $roles = $this->roleRepository->findBy([], null, $limit, $offset);
        $total = $this->roleRepository->count([]);

        return $this->json([
            'data' => $roles,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'role:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/roles/create",
        summary: "Créer un role",
        description: "Permet de créer un nouveau role en associant un département et un responsable."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "DGA"),
                new OA\Property(property: "description", type: "string", example: "Girecteur(trice) Générale Ajoint(e)"),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "role créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création du role"),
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
    #[OA\Tag(name: 'Roles (Les fonction des utilisateur)')]
    public function create(Request $request): JsonResponse
    {
        /** @var RoleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            RoleDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $role = new Role();
            $role->setName(strtoupper($dto->name));
            $role->setCode('ROLE_' . $this->genererCodeService->codification(($dto->name)));
            $role->setDescription($dto->description);
            $this->entityManager->persist($role);
            $this->entityManager->flush();

            return $this->json(
                $role,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'role:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création du role",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/roles/read/{id}",
        summary: "Détails d'un role",
        description: "Permet de récupérer les informations complètes d'un role via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du role",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Role trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Role introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "role introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Roles (Les fonction des utilisateur)')]
    public function read(int $id): JsonResponse
    {
        $role = $this->roleRepository->find($id);

        if (!$role) {
            return $this->json(
                ['message' => 'role introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $role,
            Response::HTTP_OK,
            [],
            ['groups' => 'role:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/roles/update/{id}",
        summary: "Modifier un role",
        description: "Permet de mettre à jour les informations d'un role existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du role à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "DGA"),
                new OA\Property(property: "description", type: "string", example: "Girecteur(trice) Générale Ajoint(e)"),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Role mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Role ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "role introuvable")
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
    #[OA\Tag(name: 'Roles (Les fonction des utilisateur)')]
    public function update(Request $request, Role $role): JsonResponse
    {
        /** @var RoleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            RoleDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $role->setName(strtoupper($dto->name));
        $role->setDescription($dto->description);
        $role->setCode('ROLE_' . $this->genererCodeService->codification(($dto->name)));
        $this->entityManager->flush();

        return $this->json(
            $role,
            Response::HTTP_OK,
            [],
            ['groups' => 'role:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/roles/delete/{id}",
        summary: "Supprimer un role",
        description: "Permet de supprimer un role existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du role à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Role supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "role introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "role introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Roles (Les fonction des utilisateur)')]
    public function delete(Role $role): JsonResponse
    {
        $this->entityManager->remove($role);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
