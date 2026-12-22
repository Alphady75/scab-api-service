<?php

namespace App\Controller;

use App\DTO\ServiceDTO;
use App\Entity\Service;
use App\Repository\DepartementRepository;
use App\Repository\ServiceRepository;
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

#[Route('/api/services', name: 'api_service_')]
#[Security(name: 'BearerAuth')]
final class ServiceController extends AbstractController
{
    public function __construct(
        private ServiceRepository $serviceRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private DepartementRepository $departementRepository,
        private GenererCodeService $genererCodeService,
        private UserRepository $userRepository,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/services",
        summary: "Liste des services",
        description: "Retourne la liste paginée des services"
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
        description: "Liste des services"
    )]
    #[OA\Tag(name: 'Services (Rattacher aux différentes direction de la SCAB)')]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $services = $this->serviceRepository->findBy([], null, $limit, $offset);
        $total = $this->serviceRepository->count([]);

        return $this->json([
            'data' => $services,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'service:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/services/create",
        summary: "Créer un service",
        description: "Permet de créer un nouveau service en associant un département et un responsable."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description", "departement_id", "responsable_id"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Service Informatique"),
                new OA\Property(property: "description", type: "string", example: "Gestion des systèmes informatiques"),
                new OA\Property(property: "departement_id", type: "integer", example: 1),
                new OA\Property(property: "responsable_id", type: "integer", example: 5)
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Service créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création du service"),
                new OA\Property(property: "details", type: "string", example: "Le département est obligatoire")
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
    #[OA\Tag(name: 'Services (Rattacher aux différentes direction de la SCAB)')]
    public function create(Request $request): JsonResponse
    {
        /** @var ServiceDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ServiceDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            # Check departement
            $departement = $this->departementRepository->find($dto->departement_id);
            if (!$departement) {
                throw new \DomainException("Le département est obligatoire");
            }

            # Check responsable
            $responsable = $this->userRepository->find($dto->responsable_id);
            if (!$responsable) {
                throw new \DomainException("Le responsable de service est obligatoire");
            }

            $service = new Service();
            
            $service->setCode($departement->getCode() . $this->genererCodeService->codification($dto->name));
            $service->setName($dto->name);
            $service->setDescription($dto->description);
            $service->setDepartement($departement);
            $service->setResponsable($responsable);
            $this->entityManager->persist($service);
            $this->entityManager->flush();

            return $this->json(
                $service,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'service:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création du service",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/services/read/{id}",
        summary: "Détails d'un service",
        description: "Permet de récupérer les informations complètes d'un service via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du service",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Service trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Service introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Service introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Services (Rattacher aux différentes direction de la SCAB)')]
    public function read(int $id): JsonResponse
    {
        $service = $this->serviceRepository->find($id);

        if (!$service) {
            return $this->json(
                ['message' => 'Service introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $service,
            Response::HTTP_OK,
            [],
            ['groups' => 'service:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/services/update/{id}",
        summary: "Modifier un service",
        description: "Permet de mettre à jour les informations d'un service existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du service à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "description", "departement_id", "responsable_id"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Service Marketing"),
                new OA\Property(property: "description", type: "string", example: "Gestion des campagnes marketing"),
                new OA\Property(property: "departement_id", type: "integer", example: 2),
                new OA\Property(property: "responsable_id", type: "integer", example: 7)
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Service mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Service ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Service introuvable")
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
    #[OA\Tag(name: 'Services (Rattacher aux différentes direction de la SCAB)')]
    public function update(Request $request, Service $service): JsonResponse
    {
        /** @var ServiceDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ServiceDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        # Check departement
        $departement = $this->departementRepository->find($dto->departement_id);
        if (!$departement) {
            throw new \DomainException("Le département est obligatoire");
        }

        # Check responsable
        $responsable = $this->userRepository->find($dto->responsable_id);
        if (!$responsable) {
            throw new \DomainException("Le responsable de service est obligatoire");
        }

        $service->setName($dto->name);
        $service->setCode($departement->getCode() . $this->genererCodeService->codification($dto->name));
        $service->setDescription($dto->description);
        $service->setDepartement($departement);
        $service->setResponsable($responsable);
        $this->entityManager->flush();

        return $this->json(
            $service,
            Response::HTTP_OK,
            [],
            ['groups' => 'service:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/services/delete/{id}",
        summary: "Supprimer un service",
        description: "Permet de supprimer un service existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du service à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Service supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Service introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Service introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Services (Rattacher aux différentes direction de la SCAB)')]
    public function delete(Service $service): JsonResponse
    {
        $this->entityManager->remove($service);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
