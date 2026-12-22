<?php

namespace App\Controller;

use App\DTO\Fournisseur\FournisseurDTO;
use App\Entity\Fournisseur;
use App\Enum\FournisseurStatut;
use App\Enum\FournisseurType;
use App\Repository\FournisseurRepository;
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

#[Route('/api/fournisseurs', name: 'api_fournisseur_')]
#[Security(name: 'BearerAuth')]
final class FournisseurController extends AbstractController
{
    public function __construct(
        private FournisseurRepository $fournisseurRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/fournisseurs",
        summary: "Liste des fournisseurs",
        description: "Retourne la liste paginée des fournisseurs"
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
        description: "Liste des fournisseurs"
    )]
    #[OA\Tag(name: 'Fournisseurs (Des articles)')]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $fournisseurs = $this->fournisseurRepository->findBy([], null, $limit, $offset);
        $total = $this->fournisseurRepository->count([]);

        return $this->json([
            'data' => $fournisseurs,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'fournisseur:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/fournisseurs/create",
        summary: "Créer un fournisseur",
        description: "Permet de créer un nouveau fournisseur."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "type", "statut"],
            properties: [
                new OA\Property(property: "raison_sociale", type: "string", example: "Société OGMO"),
                new OA\Property(property: "type", type: "string", example: "Enumération : Local ou International"),
                new OA\Property(property: "pays", type: "string", example: "Republique du Congo"),
                new OA\Property(property: "ville", type: "string", example: "Brazzaville"),
                new OA\Property(property: "email", type: "string", example: "Adresse e-mail"),
                new OA\Property(property: "telephone", type: "string", example: "Téléphone"),
                new OA\Property(property: "fax", type: "string"),
                new OA\Property(property: "statut", type: "string", example: "Enumération : Actif ou Suspendu"),
                new OA\Property(property: "adresse1", type: "string", example: "N° Ruelle/Avenue..."),
                new OA\Property(property: "adresse2", type: "string", example: "N° Ruelle/Avenue..."),
                new OA\Property(property: "adresse3", type: "string", example: "N° Ruelle/Avenue..."),
                new OA\Property(property: "description", type: "string", example: "Entreprise de vente d'équippement")
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Fournisseur créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création du fournisseur"),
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
    #[OA\Tag(name: 'Fournisseurs (Des articles)')]
    public function create(Request $request): JsonResponse
    {
        /** @var FournisseurDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            FournisseurDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $fournisseur = new Fournisseur();

            $type = FournisseurType::from($dto->type);
            $statut = FournisseurStatut::from($dto->statut);
            $fournisseur->setRaisonSociale($dto->raison_sociale ?? '');
            $fournisseur->setPays($dto->pays ?? '');
            $fournisseur->setVille($dto->ville ?? '');
            $fournisseur->setEmail($dto->email ?? '');
            $fournisseur->setTelephone($dto->telephone ?? '');
            $fournisseur->setFax($dto->fax ?? '');
            $fournisseur->setAdresse1($dto->adresse1 ?? '');
            $fournisseur->setAdresse3($dto->adresse3 ?? '');
            $fournisseur->setAdresse1($dto->adresse1 ?? '');
            $fournisseur->setStatut($statut);
            $fournisseur->setType($type);
            $fournisseur->setDescription($dto->description ?? '');
            $this->entityManager->persist($fournisseur);
            $this->entityManager->flush();

            return $this->json(
                $fournisseur,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'fournisseur:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création du fournisseur",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/fournisseurs/read/{id}",
        summary: "Détails d'un fournisseur",
        description: "Permet de récupérer les informations complètes d'un fournisseur via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du fournisseur",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Fournisseur trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Fournisseur introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Fournisseur introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Fournisseurs (Des articles)')]
    public function read(int $id): JsonResponse
    {
        $fournisseur = $this->fournisseurRepository->find($id);

        if (!$fournisseur) {
            return $this->json(
                ['message' => 'fournisseur introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $fournisseur,
            Response::HTTP_OK,
            [],
            ['groups' => 'fournisseur:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/fournisseurs/update/{id}",
        summary: "Modifier un fournisseur",
        description: "Permet de mettre à jour les informations d'un fournisseur existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du fournisseur à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "type", "statut"],
            properties: [
                new OA\Property(property: "raison_sociale", type: "string", example: "Société OGMO"),
                new OA\Property(property: "type", type: "string", example: "Enumération : Local ou International"),
                new OA\Property(property: "pays", type: "string", example: "Republique du Congo"),
                new OA\Property(property: "ville", type: "string", example: "Brazzaville"),
                new OA\Property(property: "email", type: "string", example: "Adresse e-mail"),
                new OA\Property(property: "telephone", type: "string", example: "Téléphone"),
                new OA\Property(property: "fax", type: "string"),
                new OA\Property(property: "statut", type: "string", example: "Enumération : Actif ou Suspendu"),
                new OA\Property(property: "adresse1", type: "string", example: "N° Ruelle/Avenue..."),
                new OA\Property(property: "adresse2", type: "string", example: "N° Ruelle/Avenue..."),
                new OA\Property(property: "adresse3", type: "string", example: "N° Ruelle/Avenue..."),
                new OA\Property(property: "description", type: "string", example: "Entreprise de vente d'équippement")
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Fournisseur mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Fournisseur ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Fournisseur introuvable")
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
    #[OA\Tag(name: 'Fournisseurs (Des articles)')]
    public function update(Request $request, Fournisseur $fournisseur): JsonResponse
    {
        /** @var FournisseurDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            FournisseurDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $type = FournisseurType::from($dto->type);
        $statut = FournisseurStatut::from($dto->statut);
        $fournisseur->setRaisonSociale($dto->raison_sociale ?? '');
        $fournisseur->setPays($dto->pays ?? '');
        $fournisseur->setVille($dto->ville ?? '');
        $fournisseur->setEmail($dto->email ?? '');
        $fournisseur->setTelephone($dto->telephone ?? '');
        $fournisseur->setFax($dto->fax ?? '');
        $fournisseur->setAdresse1($dto->adresse1 ?? '');
        $fournisseur->setAdresse3($dto->adresse3 ?? '');
        $fournisseur->setAdresse1($dto->adresse1 ?? '');
        $fournisseur->setStatut($statut);
        $fournisseur->setType($type);
        $fournisseur->setDescription($dto->description ?? '');
        $this->entityManager->flush();

        return $this->json(
            $fournisseur,
            Response::HTTP_OK,
            [],
            ['groups' => 'fournisseur:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/fournisseurs/delete/{id}",
        summary: "Supprimer un fournisseur",
        description: "Permet de supprimer un fournisseur existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du fournisseur à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Fournisseur supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Fournisseur introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Fournisseur introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Fournisseurs (Des articles)')]
    public function delete(Fournisseur $fournisseur): JsonResponse
    {
        $this->entityManager->remove($fournisseur);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
