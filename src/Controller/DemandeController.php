<?php

namespace App\Controller;

use App\DTO\Demande\DemandeDTO;
use App\DTO\Demande\ValidationDTO;
use App\Entity\Demande;
use App\Enum\CategorieEnum;
use App\Enum\EngagementStatut;
use App\Enum\NextStepEnum;
use App\Enum\StepEnum;
use App\Repository\AnneeRepository;
use App\Repository\DemandeRepository;
use App\Repository\DeviseRepository;
use App\Repository\ServiceRepository;
use App\Repository\StepRepository;
use App\Service\StepService;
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
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[Route('/api/demandes', name: 'api_demande_')]
#[Security(name: 'BearerAuth')]
final class DemandeController extends AbstractController
{
    public function __construct(
        private DemandeRepository $demandeRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private StepRepository $stepRepository,
        private AnneeRepository $anneeRepository,
        private DeviseRepository $deviseRepository,
        private ServiceRepository $serviceRepository,
        private UploadService $uploadService,
        private StepService $stepService,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/demandes",
        summary: "Liste des demandes",
        description: "Retourne la liste paginée des services"
    )]
    #[OA\Parameter(name: "page", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 1))]
    #[OA\Parameter(name: "limit", in: "query", required: false, schema: new OA\Schema(type: "integer", example: 10))]
    #[OA\Parameter(name: "query", in: "query", schema: new OA\Schema(type: "string"), description: "Mot clé de la recherche")]
    #[OA\Parameter(name: "anneeID", in: "query", schema: new OA\Schema(type: "string"), description: "ID de l'année d'excercice")]
    #[OA\Parameter(name: "deviseID", in: "query", schema: new OA\Schema(type: "string"), description: "ID de la devise")]
    #[OA\Parameter(name: "serviceID", in: "query", schema: new OA\Schema(type: "string"), description: "ID du service")]
    #[OA\Parameter(name: "serviceConsommateurID", in: "query", schema: new OA\Schema(type: "string"), description: "ID du service consommateur")]
    #[OA\Parameter(name: "statut", in: "query", schema: new OA\Schema(type: "string"), description: "Statut de la demande")]
    #[OA\Parameter(name: "currenteStep", in: "query", schema: new OA\Schema(type: "string"), description: "L'étape en cours")]
    #[OA\Parameter(name: "nextStep", in: "query", schema: new OA\Schema(type: "string"), description: "L'étape suivante")]
    #[OA\Parameter(name: "categorie", in: "query", schema: new OA\Schema(type: "string"), description: "Ctégorie comptable")]
    #[OA\Response(
        response: 200,
        description: "Liste des demandes"
    )]
    #[OA\Tag(name: 'Demandes (Sorties de caisse SCAB)')]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $user = $this->getUser();
        $offset = ($page - 1) * $limit;
        $filters = [
            "user" => $user,
            "query" => $request->query->get('query'),
            "anneeID" => $request->query->get('anneeID'),
            "deviseID" => $request->query->get('deviseID'),
            "serviceID" => $request->query->get('serviceID'),
            "serviceConsommateurID" => $request->query->get('serviceConsommateurID'),
            "statut" => $request->query->get('statut'),
            "currenteStep" => $request->query->get('currenteStep'),
            "nextStep" => $request->query->get('nextStep'),
            "categorie" => $request->query->get('categorie')
        ];

        $demandes = $this->demandeRepository->findPaginated($limit, $offset, $filters);
        $entatente = count($this->demandeRepository->findByStatut(EngagementStatut::EN_ATTENTE, $filters));
        $encours = count($this->demandeRepository->findByStatut(EngagementStatut::EN_COURS, $filters));
        $valider = count($this->demandeRepository->findByStatut(EngagementStatut::VALIDER, $filters));
        $rejeter = count($this->demandeRepository->findByStatut(EngagementStatut::REJETER, $filters));
        $brouillon = count($this->demandeRepository->findByStatut(EngagementStatut::BROUILLON, $filters));
        $total = $this->demandeRepository->countPaginated($filters);

        return $this->json([
            'data' => $demandes,
            'page' => $page,
            'limit' => $limit,
            'En attente de validation' => $entatente,
            'En cours de validation' => $encours,
            'Validé(e)' => $valider,
            'Rejeté(e)' => $rejeter,
            'Bouillon' => $brouillon,
            'total' => $total,
        ], Response::HTTP_OK, [], [
            'groups' => 'demande:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/demandes/create",
        summary: "Créer une demande",
        description: "Permet de créer une nouvelle Demande."
    )]
    #[OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ["categorie", "annee_id", "name", "service_id", "montant", "devise_id", "auteur", "description"],
                    properties: [
                        new OA\Property(property: "categorie", type: "string", example: "Sortie de caisse"),
                        new OA\Property(property: "annee_id", type: "integer", example: 1),
                        new OA\Property(property: "name", type: "string", example: "Approvisionnement caisse"),
                        new OA\Property(property: "service_id", type: "integer", example: 5),
                        new OA\Property(property: "montant", type: "integer", example: 100000),
                        new OA\Property(property: "devise_id", type: "integer", example: 5),
                        new OA\Property(property: "auteur", type: "string", example: "Jean MAVOUNGOU"),
                        new OA\Property(property: "description", type: "string"),
                        new OA\Property(property: "service_consommateur_id", type: "integer", example: 5),
                        new OA\Property(property: "change", type: "integer", example: 1.00000),
                        new OA\Property(property: "piece", type: 'string', format: 'binary', description: 'Piece jointe (jpg, png, etc.)')
                    ]
                )
            )
        ]
    )]
    #[OA\Response(
        response: 201,
        description: "Demande créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création du service"),
                new OA\Property(property: "details", type: "string", example: "Le service est obligatoire")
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
    #[OA\Tag(name: 'Demandes (Sorties de caisse SCAB)')]
    public function create(Request $request): JsonResponse
    {
        /** @var DemandeDTO $dto */
        $dto = new DemandeDTO();
        $dto->categorie = $request->request->get('categorie');
        $dto->annee_id = $request->request->get('annee_id');
        $dto->name = $request->request->get('name');
        $dto->service_id = $request->request->get('service_id');
        $dto->montant = $request->request->get('montant');
        $dto->devise_id = $request->request->get('devise_id');
        $dto->auteur = $request->request->get('auteur');
        $dto->description = $request->request->get('description');
        $dto->service_consommateur_id = $request->request->get('service_consommateur_id');
        $dto->change = $request->request->get('change');
        $dto->piece = $request->files->get('piece');
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            # Check service
            $service = $this->serviceRepository->find($dto->service_id);
            if (!$service) {
                throw new \DomainException("Le service est obligatoire");
            }

            # Check annee
            $annee = $this->anneeRepository->find($dto->annee_id);
            if (!$annee) {
                throw new \DomainException("L'année est obligatoire");
            }
            # Check devise
            $devise = $this->deviseRepository->find($dto->devise_id);
            if (!$devise) {
                throw new \DomainException("La dévise est obligatoire");
            }
            $categorie = CategorieEnum::from($dto->categorie);

            $demande = new Demande();
            /** @var UploadedFile|null $uploadedFile */
            $uploadedFile = $request->files->get('piece');
            $baseUrl = $request->getSchemeAndHttpHost();

            # Check service sonsommateur
            $serviceConsommateur = $this->serviceRepository->find($dto->service_consommateur_id);
            if (!$service) {
                throw new \DomainException("Le service est obligatoire");
            }

            if ($uploadedFile) {
                # Upload du fichier
                $fileName = $this->uploadService->uploadFile($uploadedFile);
                $url = $baseUrl . '/uploads/' . $fileName;
                $demande->setPiece($url ?? '');
            }
            $demande->setCategorie($categorie);
            $demande->setAnnee($annee);
            $demande->setName($dto->name ?? '');
            $demande->setServiceConsommateur($serviceConsommateur);
            $demande->setDemChange($dto->change ?? '');
            $demande->setService($service);
            $demande->setAuteur($dto->auteur ?? '');
            $demande->setDescription($dto->description ?? '');
            $demande->setStatut(EngagementStatut::EN_ATTENTE);
            $demande->setMontant($dto->montant ?? '');
            $demande->setDevise($devise);
            $demande->setCurrenteStep(StepEnum::DFC);
            $demande->setNextStep(NextStepEnum::CC);
            $demande->setCreatedBy($this->getUser());
            $this->entityManager->persist($demande);
            $this->entityManager->flush();

            # Create demande Steps
            $this->stepService->createSteps($demande, null);

            return $this->json(
                $demande,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'demande:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création de la demande",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/demandes/read/{id}",
        summary: "Détails d'une demande",
        description: "Permet de récupérer les informations complètes d'une demande via son identifiant."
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
        description: "Demande trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Demande introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Demande introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Demandes (Sorties de caisse SCAB)')]
    public function read(int $id): JsonResponse
    {
        $demande = $this->demandeRepository->find($id);
        if (!$demande) {
            return $this->json(
                ['message' => 'Demande introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }
        return $this->json(
            $demande,
            Response::HTTP_OK,
            [],
            ['groups' => 'demande:read']
        );
    }

    #[Route('/validation', name: 'validation', methods: ['POST'])]
    #[OA\Post(
        path: "/api/demandes/validation",
        summary: "Cycle de validation d'une demandes",
        description: "Permet de traiter les validations d'une demande à partir de l'ID de l'étape."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["step_id", "statut"],
            properties: [
                new OA\Property(property: "step_id", type: "integer", example: 1, description: "ID de l'étape"),
                new OA\Property(property: "description", type: "string", example: "Manque d'informations supplémentaires"),
                new OA\Property(property: "statut", type: "string", example: "Validé(e), Rejeté(e)"),
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Validation enregistrer avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création du service"),
                new OA\Property(property: "details", type: "string", example: "L'ID demande est obligatoire")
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
    #[OA\Tag(name: 'Demandes (Sorties de caisse SCAB)')]
    public function cycleValidation(Request $request): JsonResponse
    {
        /** @var ValidationDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ValidationDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            # 1 - Check step
            $step = $this->stepRepository->find($dto->step_id);
            if (!$step) {
                throw new \DomainException("L'étape est obligatoire");
            }

            # 2 - Check demande
            $demande = $step->getDemande();
            $demande->setStatut(EngagementStatut::EN_COURS);
            if (!$demande) {
                throw new \DomainException("La demande est obligatoire");
            }

            if (in_array($demande->getStatut(), [EngagementStatut::REJETER, EngagementStatut::ANNULER])) {
                throw new \DomainException("Cette demande ne peut plus être traitée, statut actuel : " . $demande->getStatut());
            }

            # Check auteur
            $auteur = $this->getUser();
            if (!$auteur) {
                throw new \DomainException("L'auteur est obligatoire");
            }

            $validation = $this->stepService->cycleValidations(
                $demande,
                $dto->statut,
                $auteur,
                $step,
                $dto->description
            );

            return $this->json(
                $validation,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'validation:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la validation de l'étape",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/demandes/update/{id}",
        summary: "Modifier une demande",
        description: "Permet de mettre à jour les informations d'une demande existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du Demande à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: [
            new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ["categorie", "annee_id", "name", "service_id", "montant", "devise_id", "auteur", "description"],
                    properties: [
                        new OA\Property(property: "categorie", type: "string", example: "Sortie de caisse"),
                        new OA\Property(property: "annee_id", type: "integer", example: 1),
                        new OA\Property(property: "name", type: "string", example: "Approvisionnement caisse"),
                        new OA\Property(property: "service_id", type: "integer", example: 5),
                        new OA\Property(property: "montant", type: "integer", example: 100000),
                        new OA\Property(property: "devise_id", type: "integer", example: 5),
                        new OA\Property(property: "auteur", type: "string", example: "Jean MAVOUNGOU"),
                        new OA\Property(property: "description", type: "string"),
                        new OA\Property(property: "service_consommateur_id", type: "integer", example: 5),
                        new OA\Property(property: "change", type: "integer", example: 1.00000),
                        new OA\Property(property: "piece", type: 'string', format: 'binary', description: 'Piece jointe (jpg, png, etc.)')
                    ]
                )
            )
        ]
    )]
    #[OA\Response(
        response: 200,
        description: "Demande mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Demande ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Demande introuvable")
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
    #[OA\Tag(name: 'Demandes (Sorties de caisse SCAB)')]
    public function update(Request $request, Demande $demande): JsonResponse
    {
        /** @var DemandeDTO $dto */
        $dto = new DemandeDTO();
        $dto->categorie = $request->request->get('categorie');
        $dto->annee_id = $request->request->get('annee_id');
        $dto->name = $request->request->get('name');
        $dto->service_id = $request->request->get('service_id');
        $dto->montant = $request->request->get('montant');
        $dto->devise_id = $request->request->get('devise_id');
        $dto->auteur = $request->request->get('auteur');
        $dto->description = $request->request->get('description');
        $dto->service_consommateur_id = $request->request->get('service_consommateur_id');
        $dto->change = $request->request->get('change');
        $dto->piece = $request->files->get('piece');
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        # Check service
        $service = $this->serviceRepository->find($dto->service_id);
        if (!$service) {
            throw new \DomainException("Le service est obligatoire");
        }

        # Check annee
        $annee = $this->anneeRepository->find($dto->annee_id);
        if (!$annee) {
            throw new \DomainException("L'année est obligatoire");
        }
        # Check devise
        $devise = $this->deviseRepository->find($dto->devise_id);
        if (!$devise) {
            throw new \DomainException("La dévise est obligatoire");
        }
        $categorie = CategorieEnum::from($dto->categorie);

        /** @var UploadedFile|null $uploadedFile */
        $uploadedFile = $request->files->get('piece');
        $baseUrl = $request->getSchemeAndHttpHost();

        # Check service sonsommateur
        $serviceConsommateur = $this->serviceRepository->find($dto->service_consommateur_id);
        if (!$service) {
            throw new \DomainException("Le service est obligatoire");
        }

        if ($uploadedFile) {
            # Upload du fichier
            $fileName = $this->uploadService->uploadFile($uploadedFile);
            $url = $baseUrl . '/uploads/' . $fileName;
            $demande->setPiece($url ?? '');
        }

        $demande->setCategorie($categorie);
        $demande->setAnnee($annee);
        $demande->setName($dto->name ?? '');
        $demande->setServiceConsommateur($serviceConsommateur);
        $demande->setDemChange($dto->change ?? '');
        $demande->setService($service);
        $demande->setAuteur($dto->auteur ?? '');
        $demande->setDescription($dto->description ?? '');
        $demande->setStatut(EngagementStatut::EN_ATTENTE);
        $demande->setMontant($dto->montant ?? '');
        $demande->setDevise($devise);
        $demande->setCurrenteStep(StepEnum::DFC);
        $demande->setNextStep(NextStepEnum::CC);
        $demande->setCreatedBy($this->getUser());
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
        path: "/api/demandes/delete/{id}",
        summary: "Supprimer une demande",
        description: "Permet de supprimer une demande existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID du Demande à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Demande supprimée avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Demande introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Demande introuvable")
            ]
        )
    )]
    #[OA\Tag(name: 'Demandes (Sorties de caisse SCAB)')]
    public function delete(Demande $demande): JsonResponse
    {
        $this->entityManager->remove($demande);
        $this->entityManager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
