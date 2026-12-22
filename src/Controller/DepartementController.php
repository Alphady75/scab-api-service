<?php

namespace App\Controller;

use App\DTO\Departement\DepartementDTO;
use App\Entity\Departement;
use App\Entity\Service;
use App\Repository\DepartementRepository;
use App\Repository\UserRepository;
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

#[Route('/api/departements', name: 'api_departement_')]
#[Security(name: 'BearerAuth')]
final class DepartementController extends AbstractController
{
    public function __construct(
        private DepartementRepository $departementRepository,
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private SerializerInterface $serializer,
        private GenererCodeService $genererCodeService,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/departements",
        summary: "Liste des départements",
        description: "Retourne la liste paginée des départements"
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
        description: "Liste des départements"
    )]
    #[OA\Tag(name: 'Departements (Gestion des Départements de la SCAB)')]
    public function liste(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $departements = $this->departementRepository->findBy([], null, $limit, $offset);
        $total = $this->departementRepository->count([]);

        return $this->json([
            'data' => $departements,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'departement:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/departements/create",
        summary: "Création département",
        description: "Permet de créer un département avec ses services associés et leurs responsables"
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description", "responsable_id", "services"],
            properties: [

                new OA\Property(
                    property: "name",
                    type: "string",
                    example: "Département informatique"
                ),

                new OA\Property(
                    property: "description",
                    type: "string",
                    example: "Département en charge des outils numériques"
                ),

                new OA\Property(
                    property: "responsable_id",
                    type: "integer",
                    example: 1,
                    description: "ID du responsable du département"
                ),

                new OA\Property(
                    property: "services",
                    type: "array",
                    description: "Liste des services à créer dans le département",
                    items: new OA\Items(
                        type: "object",
                        properties: [
                            new OA\Property(
                                property: "name",
                                type: "string",
                                example: "Service développement"
                            ),
                            new OA\Property(
                                property: "description",
                                type: "string",
                                example: "Service en charge du développement"
                            ),
                            new OA\Property(
                                property: "responsable_id",
                                type: "integer",
                                example: 2
                            )
                        ]
                    )
                )
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Département créé avec succès"
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur de validation ou données invalides"
    )]
    #[OA\Tag(name: 'Departements (Gestion des Départements de la SCAB)')]
    public function create(Request $request): JsonResponse
    {
        /** @var DepartementDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            DepartementDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        # Check responsable
        $responsable = $this->userRepository->find($dto->responsable_id);
        if (!$responsable) {
            throw new \DomainException("Le responsable de département est obligatoire");
        }

        $departement = new Departement();
        $departement->setCode($this->genererCodeService->codification($dto->name));
        $departement->setName($dto->name);
        $departement->setResponsable($responsable);
        $departement->setDescription($dto->description);
        $this->entityManager->persist($departement);

        # Gestion des permissions
        foreach ($dto->services as $serDto) {
            $responsable_id = $serDto['responsable_id'] ?? null;

            if (!$responsable_id) {
                return $this->json(['error' => 'responsable_id du service requis'], 400);
            }
            $responsable = $this->userRepository->find($responsable_id);
            $service = new Service();
            $service->setResponsable($responsable);
            $service->setCode($departement->getCode() . $this->genererCodeService->codification($serDto['name'] ?? false));
            $service->setName($serDto['name'] ?? false);
            $service->setDescription($serDto['description'] ?? false);
            $departement->addService($service);
            $this->entityManager->persist($service);
        }

        $this->entityManager->flush();

        return $this->json(
            $departement,
            Response::HTTP_CREATED,
            [],
            ['groups' => 'departement:read']
        );
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/departements/read/{id}",
        summary: "Détail d’un département",
        description: "Permet de récupérer les informations d’un département ainsi que ses services associés"
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du département",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Département trouvé"
    )]
    #[OA\Response(
        response: 404,
        description: "Département introuvable"
    )]
    #[OA\Tag(name: 'Departements (Gestion des Départements de la SCAB)')]
    public function show(int $id): JsonResponse
    {
        $departement = $this->departementRepository->find($id);

        if (!$departement) {
            return $this->json(
                ['message' => 'departement introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $departement,
            Response::HTTP_OK,
            [],
            ['groups' => 'departement:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/departements/update/{id}",
        summary: "Mettre à jour un département",
        description: "Permet de modifier un département ainsi que ses services. Les services existants sont mis à jour, sinon créés."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du département",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description", "services"],
            properties: [
                new OA\Property(
                    property: "name",
                    type: "string",
                    example: "Département informatique"
                ),
                new OA\Property(
                    property: "description",
                    type: "string",
                    example: "Département en charge des outils numériques"
                ),
                new OA\Property(
                    property: "services",
                    type: "array",
                    description: "Liste des services à mettre à jour ou créer",
                    items: new OA\Items(
                        type: "object",
                        properties: [
                            new OA\Property(
                                property: "service_id",
                                type: "integer",
                                nullable: true,
                                example: 1,
                                description: "ID du service (si existant)"
                            ),
                            new OA\Property(
                                property: "name",
                                type: "string",
                                example: "Service développement"
                            ),
                            new OA\Property(
                                property: "description",
                                type: "string",
                                example: "Développement des applications"
                            ),
                            new OA\Property(
                                property: "responsable_id",
                                type: "integer",
                                example: 2
                            )
                        ]
                    )
                )
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Département mis à jour avec succès"
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur de validation ou données invalides"
    )]
    #[OA\Response(
        response: 404,
        description: "Département introuvable"
    )]
    #[OA\Tag(name: 'Departements (Gestion des Départements de la SCAB)')]
    public function update(Request $request, Departement $departement): JsonResponse
    {
        /** @var DepartementDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            DepartementDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $departement->setName($dto->name);
        $departement->setCode($this->genererCodeService->codification($dto->name));
        $departement->setDescription($dto->description);

        // 3. Ajouter ou mettre à jour
        foreach ($dto->services as $serDto) {

            $responsable_id = $serDto['responsable_id'] ?? null;

            if (!$responsable_id) {
                return $this->json(['error' => 'responsable_id requis'], 400);
            }

            $responsable = $this->userRepository->find($responsable_id);

            if (!$responsable) {
                return $this->json(['error' => 'Responsable introuvable'], 400);
            }

            // Chercher service existante
            $service = null;
            foreach ($departement->getServices() as $existingService) {
                if ($existingService->getId() === $serDto['service_id']) {
                    $service = $existingService;
                    break;
                }
            }
            // Création si inexistant
            if (!$service) {
                $service = new Service();
                $departement->addService($service);
                $this->entityManager->persist($service);
            }

            // Mise à jour
            $service->setName($serDto['name'] ?? false);
            $service->setResponsable($responsable);
            $service->setCode($departement->getCode() . $this->genererCodeService->codification($serDto['name'] ?? false));
            $service->setDescription($serDto['description'] ?? false);
        }

        $this->entityManager->flush();

        return $this->json(
            $departement,
            Response::HTTP_OK,
            [],
            ['groups' => 'departement:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/departements/delete/{id}",
        summary: "Supprimer un département",
        description: "Supprime un département ainsi que ses services associés"
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du département à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Département supprimé avec succès (aucun contenu retourné)"
    )]
    #[OA\Response(
        response: 404,
        description: "Département introuvable"
    )]
    #[OA\Tag(name: 'Departements (Gestion des Départements de la SCAB)')]
    public function delete(Departement $departement): JsonResponse
    {
        $this->entityManager->remove($departement);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
