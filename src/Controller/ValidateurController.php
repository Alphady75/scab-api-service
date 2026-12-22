<?php

namespace App\Controller;

use App\DTO\User\ValidateurDTO;
use App\Entity\Validateur;
use App\Repository\ValidateurRepository;
use App\Repository\UserRepository;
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

#[Route('/api/valideurs', name: 'api_valideur_')]
#[Security(name: 'BearerAuth')]
final class ValidateurController extends AbstractController
{
    public function __construct(
        private ValidateurRepository $validateurRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private UserRepository $userRepository,
        private ValidatorInterface $validator
    ) {}

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/valideurs",
        summary: "Liste des valideurs (Engagements & Demandes)",
        description: "Retourne la liste paginée des valideurs"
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
        description: "Liste des valideurs (Engagements & Demandes)"
    )]
    #[OA\Tag(name: 'Gestion des valideurs (Demandes & engagements)')]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $validateurs = $this->validateurRepository->findBy([], null, $limit, $offset);
        $total = $this->validateurRepository->count([]);

        return $this->json([
            'data' => $validateurs,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'validateur:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/valideurs/create",
        summary: "Créer valideur",
        description: "Permet de créer un nouveau validateur en associant un département et un user."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["user_id"],
            properties: [
                new OA\Property(property: "user_id", type: "integer", example: 3, description: "IDENTIFIANT du valideur"),
                new OA\Property(property: "delegate_to_id", type: "integer", example: 5, description: "IDENTIFIANT du délégué"),
                new OA\Property(property: "signature", type: "string", example: "signature.png", description: "Signature du valideur"),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Valideur créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création du valideur"),
                new OA\Property(property: "details", type: "string", example: "Le validateur est obligatoire")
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
    #[OA\Tag(name: 'Gestion des valideurs (Demandes & engagements)')]
    public function create(Request $request): JsonResponse
    {
        //throw new \DomainException("Vous ne pouvez pas céer des valideurs pour l'intant, accès refusé");

        /** @var ValidateurDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ValidateurDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {

            # Check validateur
            $user = $this->userRepository->find((int)$dto->user_id);
            if (!$user) {
                throw new \DomainException("Valideur introuvable");
            }

            # Check delegateTo
            $delegateTo = $this->userRepository->find((int)$dto->delegate_to_id);
            if (!empty($delegateTo) && $user->getService() !== $delegateTo->getService()) {
                throw new \DomainException("Le délégué doit faire partie du même service que le validateur.");
            }

            $validateur = new Validateur();
            $validateur->setCode(str_replace('ROLE_', '', $user->getRole()->getCode()));
            $validateur->setUser($user);
            $validateur->setDelegateTo($delegateTo);
            if (!empty($dto->signature)) {
                $validateur->setSignature($dto->signature);
            }
            $this->entityManager->persist($validateur);
            $this->entityManager->flush();

            return $this->json(
                $validateur,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'validateur:read']
            );
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création du valideur",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/valideurs/read/{id}",
        summary: "Détails d'un valideur",
        description: "Permet de récupérer les informations complètes d'un valideur via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du valideur",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Valideur trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Valideur introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Valideur introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Gestion des valideurs (Demandes & engagements)')]
    public function read(int $id): JsonResponse
    {
        $validateur = $this->validateurRepository->find($id);

        if (!$validateur) {
            return $this->json(
                ['message' => 'validateur introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $validateur,
            Response::HTTP_OK,
            [],
            ['groups' => 'validateur:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/valideurs/update/{id}",
        summary: "Modifier valideur",
        description: "Permet de mettre à jour les informations d'valideur existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du valideur à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["user_id"],
            properties: [
                new OA\Property(property: "user_id", type: "integer", example: 3, description: "IDENTIFIANT du valideur"),
                new OA\Property(property: "delegate_to_id", type: "integer", example: 5, description: "IDENTIFIANT du délégué"),
                new OA\Property(property: "signature", type: "string", example: "signature.png", description: "Signature du valideur"),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Valideur mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Valideur ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Valideur introuvable")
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
    #[OA\Tag(name: 'Gestion des valideurs (Demandes & engagements)')]
    public function update(Request $request, Validateur $validateur): JsonResponse
    {
        /** @var ValidateurDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ValidateurDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        # Check validateur
        $user = $this->userRepository->find((int)$dto->user_id);
        if (!$user) {
            throw new \DomainException("Valideur introuvable");
        }

        # Check delegateTo
        $delegateTo = null;
        if (!empty($dto->delegate_to_id)) {
            $delegateTo = $this->userRepository->find((int)$dto->delegate_to_id);
            if (!$delegateTo) {
                throw new \DomainException("Délégué introuvable");
            }
        }

        $validateur->setCode(str_replace('ROLE_', '', $user->getRole()->getCode()));
        $validateur->setUser($user);
        if (!empty($dto->signature)) {
            $validateur->setSignature($dto->signature);
        }
        
        if ($delegateTo) {
            $validateur->setDelegateTo($delegateTo);
        }
        $this->entityManager->flush();

        return $this->json(
            $validateur,
            Response::HTTP_OK,
            [],
            ['groups' => 'validateur:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/valideurs/delete/{id}",
        summary: "Supprimer valideur",
        description: "Permet de supprimer valideur existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du valideur à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Valideur supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Valideur introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Valideur introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Gestion des valideurs (Demandes & engagements)')]
    public function delete(Validateur $validateur): JsonResponse
    {
        $this->entityManager->remove($validateur);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
