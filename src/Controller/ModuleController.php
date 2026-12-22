<?php

namespace App\Controller;

use App\DTO\ModuleDTO;
use App\Entity\Module;
use App\Enum\ModuleStatut;
use App\Repository\ModuleRepository;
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

#[Route('/api/modules', name: 'api_module_')]
#[Security(name: 'BearerAuth')]
final class ModuleController extends AbstractController
{
    public function __construct(
        private ModuleRepository $moduleRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private GenererCodeService $genererCodeService,
        private ValidatorInterface $validator
    ) {
    }

    /**
     * LIST
     * GET /api/modules
     */
    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        summary: "Liste des modules",
        description: "Permet de recuperer tout les modules.",
        responses: [
            new OA\Response(
                response: 200,
                description: "Liste des modules"
            )
        ]
    )]
    #[OA\Tag(name: "Modules (Gestion des menus de l'Application front-end)")]
    public function list(): JsonResponse
    {
        $modules = $this->moduleRepository->findAll();

        return $this->json(
            $modules,
            Response::HTTP_OK,
            [],
            ['groups' => 'module:read']
        );
    }

    /**
     * CREATE
     * POST /api/modules
     */
    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        summary: "Création module",
        description: "Permet de créer un module. Retourne les infos module si succès",
    )]
    #[OA\RequestBody(
        content: new OA\JsonContent(
            required: ['name', 'description', 'departement_id'],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Ex: gestion des utilisateurs"),
                new OA\Property(property: "description", type: "string", example: "module gestion des utilisateurs"),
                new OA\Property(property: "departement_id", type: "integer", example: "1, 2, 3"),
            ]
        )
    )]
    #[OA\Tag(name: "Modules (Gestion des menus de l'Application front-end)")]
    public function create(Request $request): JsonResponse
    {
        /** @var ModuleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ModuleDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $statut = ModuleStatut::from($dto->statut);
            $module = new Module();
            $module->setName($dto->name);
            $module->setCode($this->genererCodeService->codification($dto->name));
            $module->setStatut($statut);
            $module->setDescription($dto->description);
            $this->entityManager->persist($module);
            $this->entityManager->flush();

            return $this->json(
                $module,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'module:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : aucun module ne correspond à votre resultat de recherche",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/dead/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/modules/read/{id}",
        summary: "Détails module",
        description: "Permet de recupérer les informations d'un module via son ID",
    )]
    #[OA\Tag(name: "Modules (Gestion des menus de l'Application front-end)")]
    public function show(int $id): JsonResponse
    {
        $module = $this->moduleRepository->find($id);

        if (!$module) {
            return $this->json(
                ['message' => 'Module introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $module,
            Response::HTTP_OK,
            [],
            ['groups' => 'module:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/modules/update.{id}",
        summary: "Edition d'un module",
        description: "Permet de modifier les modules de l'application Front-end via son ID",
    )]
    #[OA\Tag(name: "Modules (Gestion des menus de l'Application front-end)")]
    public function update(Request $request, module $module): JsonResponse
    {
        /** @var ModuleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ModuleDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $module->setName($dto->name);
        $module->setCode($this->genererCodeService->codification($dto->name));
        $module->setDescription($dto->description);

        $this->entityManager->flush();

        return $this->json(
            $module,
            Response::HTTP_OK,
            [],
            ['groups' => 'module:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/modules/delete/{id}",
        summary: "Supprimer un module",
        description: "Permet de supprimer un module existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la module à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Module supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Module introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "module introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Modules (Gestion des menus de l'Application front-end)")]
    public function delete(Module $module): JsonResponse
    {
        $this->entityManager->remove($module);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
