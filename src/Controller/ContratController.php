<?php

namespace App\Controller;

use App\DTO\Fournisseur\ContratDTO;
use App\Entity\Contrat;
use App\Entity\Fournisseur;
use App\Enum\ContratStatut;
use App\Repository\ContratRepository;
use App\Repository\FournisseurRepository;
use App\Service\UploadService;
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
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/api/contrats', name: 'api_contrat_')]
#[Security(name: 'BearerAuth')]
final class ContratController extends AbstractController
{
    private string $targetDirectory;

    public function __construct(
        private FournisseurRepository $fournisseurRepository,
        private ContratRepository $contratRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
        private UploadService $uploadService,
        ParameterBagInterface $params,
    ) {
        $this->targetDirectory = $params->get('uploads_directory');
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/contrats",
        summary: "Liste des contrats",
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
        description: "Liste des contrats"
    )]
    #[OA\Tag(name: 'Contrats (Gestion des contrats avec les fournisseurs)')]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $contrats = $this->contratRepository->findBy([], null, $limit, $offset);
        $total = $this->contratRepository->count([]);

        return $this->json([
            'data' => $contrats,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'contrat:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/contrats/create",
        summary: "Créer un contrat avec document uploadé",
        description: "Permet de créer un nouveau contrat avec document uploadé. Utilise multipart/form-data."
    )]
    #[OA\RequestBody(
        content: [
            new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ["reference", "objet", "montant", "date_debut", "date_fin", "statut", "fournisseur_id"],
                    properties: [
                        new OA\Property(property: "reference", type: "string", example: "HGTYT-9890"),
                        new OA\Property(property: "objet", type: "string", example: "Accord de livraison de matériel"),
                        new OA\Property(property: "montant", type: "integer", example: "Republique du Congo"),
                        new OA\Property(property: "date_debut", type: "date", example: "2026-04-20"),
                        new OA\Property(property: "date_fin", type: "date", example: "2026-05-10"),
                        new OA\Property(property: "statut", type: "string", example: "Enumération : Brouillon, Actif, Expiré ou Résilié"),
                        new OA\Property(property: "fournisseur_id", type: "integer", example: 2),
                        new OA\Property(property: "document", type: 'string', format: 'binary', description: 'Fichier image (jpg, png, etc.)')
                    ]
                )
            )
        ]
    )]
    #[OA\Response(
        response: 201,
        description: "Contrat cré avec succès",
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
    #[OA\Tag(name: 'Contrats (Gestion des contrats avec les fournisseurs)')]
    public function create(Request $request): JsonResponse
    {
        /** @var ContratDTO $dto */
        $dto = new ContratDTO();
        $dto->reference = $request->request->get('reference');
        $dto->objet = $request->request->get('objet');
        $dto->montant = $request->request->get('montant');
        $dto->date_debut = $request->request->get('date_debut');
        $dto->date_fin = $request->request->get('date_fin');
        $dto->statut = $request->request->get('statut');
        $dto->fournisseur_id = $request->request->get('fournisseur_id');
        $dto->document = $request->files->get('document');
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /** @var UploadedFile|null $uploadedFile */
            $uploadedFile = $request->files->get('document');
            $baseUrl = $request->getSchemeAndHttpHost();

            if ($uploadedFile) {
                # Upload du fichier
                $fileName = $this->uploadService->uploadFile($uploadedFile);
                $url = $baseUrl . '/uploads/' . $fileName;
            }

            $contrat = new Contrat();
            $statut = ContratStatut::from($dto->statut);
            $startAt = \DateTime::createFromFormat('Y-m-d', $dto->date_debut);
            $endAt = \DateTime::createFromFormat('Y-m-d', $dto->date_fin);

            $fournisseur = $this->fournisseurRepository->find($dto->fournisseur_id);
            if (!$fournisseur) {
                throw new \DomainException("Le fournisseur est introuvable !");
            }

            $contrat->setReference($dto->reference ?? '');
            $contrat->setStatut($statut);
            $contrat->setObjet($dto->objet ?? '');
            $contrat->setMontant($dto->montant ?? '');
            $contrat->setDateDebut($startAt);
            $contrat->setDateFin($endAt);
            $contrat->setStatut($statut);
            $contrat->setFournisseur($fournisseur);
            $contrat->setDocument($url ?? '');
            $this->entityManager->persist($contrat);
            $this->entityManager->flush();

            return $this->json(
                $contrat,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'contrat:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création du contrat",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/contrats/read/{id}",
        summary: "Détails d'un contrat",
        description: "Permet de récupérer les informations complètes d'un contrat via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du contrat",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Contrat trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Contrat introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Contrat introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Contrats (Gestion des contrats avec les fournisseurs)')]
    public function read(int $id): JsonResponse
    {
        $contrat = $this->contratRepository->find($id);

        if (!$contrat) {
            return $this->json(
                ['message' => 'contrat introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $contrat,
            Response::HTTP_OK,
            [],
            ['groups' => 'contrat:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/contrats/update/{id}",
        summary: "Modifier un contrat",
        description: "Permet de mettre à jour les informations d'un contrat existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du fournisseur à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        content: [
            new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ["reference", "objet", "montant", "date_debut", "date_fin", "statut", "fournisseur_id"],
                    properties: [
                        new OA\Property(property: "reference", type: "string", example: "HGTYT-9890"),
                        new OA\Property(property: "objet", type: "string", example: "Accord de livraison de matériel"),
                        new OA\Property(property: "montant", type: "integer", example: "Republique du Congo"),
                        new OA\Property(property: "date_debut", type: "date", example: "2026-04-20"),
                        new OA\Property(property: "date_fin", type: "date", example: "2026-05-10"),
                        new OA\Property(property: "statut", type: "string", example: "Enumération : Brouillon, Actif, Expiré ou Résilié"),
                        new OA\Property(property: "fournisseur_id", type: "integer", example: 2),
                        new OA\Property(property: "document", type: 'string', format: 'binary', description: 'Fichier image (jpg, png, etc.)')
                    ]
                )
            )
        ]
    )]
    #[OA\Response(
        response: 200,
        description: "Contrat mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Contrat ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Contrat introuvable")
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
    #[OA\Tag(name: 'Contrats (Gestion des contrats avec les fournisseurs)')]
    public function update(Request $request, Contrat $contrat): JsonResponse
    {
        /** @var ContratDTO $dto */
        $dto = new ContratDTO();
        $dto->reference = $request->request->get('reference');
        $dto->objet = $request->request->get('objet');
        $dto->montant = $request->request->get('montant');
        $dto->date_debut = $request->request->get('date_debut');
        $dto->date_fin = $request->request->get('date_fin');
        $dto->statut = $request->request->get('statut');
        $dto->fournisseur_id = $request->request->get('fournisseur_id');
        $dto->document = $request->files->get('document');
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $statut = ContratStatut::from($dto->statut);
        $startAt = \DateTime::createFromFormat('Y-m-d', $dto->date_debut);
        $endAt = \DateTime::createFromFormat('Y-m-d', $dto->date_fin);

        $fournisseur = $this->fournisseurRepository->find($dto->fournisseur_id);
        if (!$fournisseur) {
            throw new \DomainException("Le fournisseur est introuvable !");
        }

        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $request->files->get('document');
        $baseUrl = $request->getSchemeAndHttpHost();

        if ($uploadedFile) {
            // Supprimer l’ancien fichier
            $oldFilename = $contrat->getDocument();
            if ($oldFilename && file_exists($this->targetDirectory . '/' . $oldFilename)) {
                unlink($this->targetDirectory . '/' . $oldFilename);
            }

            # Upload du fichier
            $fileName = $this->uploadService->uploadFile($uploadedFile);
            $url = $baseUrl . '/uploads/' . $fileName;
        }

        $contrat->setReference($dto->reference ?? '');
        $contrat->setStatut($statut);
        $contrat->setObjet($dto->objet ?? '');
        $contrat->setMontant($dto->montant ?? '');
        $contrat->setDateDebut($startAt);
        $contrat->setDateFin($endAt);
        $contrat->setFournisseur($fournisseur);
        if ($uploadedFile) {
            $contrat->setDocument($url);
        }
        $this->entityManager->flush();

        return $this->json(
            $contrat,
            Response::HTTP_OK,
            [],
            ['groups' => 'contrat:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/contrats/delete/{id}",
        summary: "Supprimer un contrat",
        description: "Permet de supprimer un contrat existant via son identifiant."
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
        description: "Contrat supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Contrat introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Contrat introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Contrats (Gestion des contrats avec les fournisseurs)')]
    public function delete(Fournisseur $fournisseur): JsonResponse
    {
        $this->entityManager->remove($fournisseur);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
