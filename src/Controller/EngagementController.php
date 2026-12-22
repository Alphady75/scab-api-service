<?php

namespace App\Controller;

use App\DTO\Demande\ValidationDTO;
use App\DTO\Engagement\EngagementDTO;
use App\Entity\Details;
use App\Entity\Engagement;
use App\Entity\User;
use App\Enum\EngagementNature;
use App\Enum\EngagementStatut;
use App\Repository\AnneeRepository;
use App\Repository\ArticleRepository;
use App\Repository\ContratRepository;
use App\Repository\DeviseRepository;
use App\Repository\EngagementRepository;
use App\Repository\FournisseurRepository;
use App\Repository\ServiceRepository;
use App\Repository\StepRepository;
use App\Service\CalculatorService;
use App\Service\StepService;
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

#[Route('/api/engagements', name: 'api_engagement_')]
#[Security(name: 'BearerAuth')]
final class EngagementController extends AbstractController
{
    public function __construct(
        private EngagementRepository $engagementRepository,
        private ServiceRepository $serviceRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private AnneeRepository $anneeRepository,
        private DeviseRepository $deviseRepository,
        private FournisseurRepository $fournisseurRepository,
        private ContratRepository $contratRepository,
        private StepService $stepService,
        private StepRepository $stepRepository,
        private ArticleRepository $articleRepository,
        private CalculatorService $calculator,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/engagements",
        summary: "Liste des engagements",
        description: "Retourne la liste paginée des engagements"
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
        description: "Liste des engagements"
    )]
    #[OA\Tag(name: 'Engagements (Devis - intention de commandes)')]
    public function liste(Request $request): JsonResponse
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

        $engagements = $this->engagementRepository->findPaginated($limit, $offset, $filters);
        $entatente = count($this->engagementRepository->findByStatut(EngagementStatut::EN_ATTENTE, $filters));
        $encours = count($this->engagementRepository->findByStatut(EngagementStatut::EN_COURS, $filters));
        $valider = count($this->engagementRepository->findByStatut(EngagementStatut::VALIDER, $filters));
        $rejeter = count($this->engagementRepository->findByStatut(EngagementStatut::REJETER, $filters));
        $brouillon = count($this->engagementRepository->findByStatut(EngagementStatut::BROUILLON, $filters));
        $total = $this->engagementRepository->countPaginated($filters);

        return $this->json([
            'data' => $engagements,
            'page' => $page,
            'limit' => $limit,
            'En attente de validation' => $entatente,
            'En cours de validation' => $encours,
            'Validé(e)' => $valider,
            'Rejeté(e)' => $rejeter,
            'Bouillon' => $brouillon,
            'total' => $total,
        ], Response::HTTP_OK, [], [
            'groups' => 'engagement:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/engagements/create",
        summary: "Création d'un engagement",
        description: "Permet de créer un engagement avec ses rôles et ses details par module.",
    )]
    #[OA\RequestBody(
        required: true,
        description: "Données nécessaires à la création d’un engagement",
        content: new OA\JsonContent(
            required: ["date", "annee_id", "name", "service_id", "fournisseur_id", "contrat_id", "nature_depense", "nature", "afb_debut", "afb_fin", "devise_id", "description", "details"],
            properties: [
                new OA\Property(property: "date", type: "date", example: "2026-05-05"),
                new OA\Property(property: "annee_id", type: "integer", example: 2),
                new OA\Property(property: "name", type: "string", example: "Approvisionnement service comptabilité"),
                new OA\Property(property: "service_id", type: "integer", example: 3),
                new OA\Property(property: "service_consommateur_id", type: "integer", example: 3),
                new OA\Property(property: "fournisseur_id", type: "integer", example: 4),
                new OA\Property(property: "contrat_id", type: "integer", example: 2),
                new OA\Property(property: "nature_depense", type: "string", example: "Enummération: A déterminer"),
                new OA\Property(property: "nature", type: "string", example: "Enummération: Charge ou Produit"),
                new OA\Property(property: "afb_debut", type: "date", example: "2026-04-20", description: "Affectation Bugdetaire début"),
                new OA\Property(property: "afb_fin", type: "date", example: "2027-04-20", description: "Affectation Bugdetaire fin"),
                new OA\Property(property: "devise_id", type: "integer", example: 1, description: "Identifiant de la dévise"),
                new OA\Property(property: "description", type: "string"),
                new OA\Property(property: "dossier", type: "string"),
                new OA\Property(property: "change", type: "integer", example: 1.00000000),
                new OA\Property(property: "categorie_comptable", type: "string"),
                new OA\Property(
                    property: "details",
                    type: "array",
                    description: "Liste des détails de l'engagement par article",
                    items: new OA\Items(
                        type: "object",
                        properties: [
                            new OA\Property(property: "article_id", type: "integer", example: 1),
                            new OA\Property(property: "quantite", type: "integer", example: 2),
                            new OA\Property(property: "remise", type: "integer", example: 10, description: "Remise accordée (%)"),
                            new OA\Property(property: "tva", type: "integer", example: 10, description: "TVA applicable (%)"),
                            new OA\Property(property: "htCommande", type: "integer", example: 10, description: "H.T commandé (devise)"),
                        ]
                    )
                )
            ]
        ))]
    #[OA\Response(response: 201, description: "Engagement créé avec succès")]
    #[OA\Response(response: 404, description: "Erreur lors de la création (validation ou données invalides)")]
    #[OA\Tag(name: 'Engagements (Devis - intention de commandes)')]
    public function create(Request $request): JsonResponse
    {
        /** @var EngagementDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            EngagementDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $annee = $this->anneeRepository->find($dto->annee_id);
            if (!$annee) {
                throw new \DomainException("L'année d'exercice est obligatoire!");
            }
            $service = $this->serviceRepository->find($dto->service_id);
            if (!$service) {
                throw new \DomainException("Le service est obligatoire!");
            }
            $serviceConsommateur = $dto->service_consommateur_id ? $this->serviceRepository->find($dto->service_consommateur_id) : null;

            $fournisseur = $this->fournisseurRepository->find($dto->fournisseur_id);
            if (!$fournisseur) {
                throw new \DomainException("Le fournisseur est obligatoire!");
            }
            $contrat = null;
            if ($dto->contrat_id != null) {
                $contrat = $this->contratRepository->find($dto->contrat_id);
                if (!$contrat) {
                    throw new \DomainException("Le contrat est obligatoire!");
                }
            }

            $devise = $this->deviseRepository->find($dto->devise_id);
            if (!$devise) {
                throw new \DomainException("La devise est obligatoire!");
            }

            $engagement = new Engagement();
            $nature = EngagementNature::from($dto->nature);
            $date = \DateTime::createFromFormat('Y-m-d', $dto->date);
            $afb_debut = \DateTime::createFromFormat('Y-m-d', $dto->afb_debut);
            $afb_fin = \DateTime::createFromFormat('Y-m-d', $dto->afb_fin);

            $engagement->setDate($date);
            $engagement->setAnnee($annee);
            $engagement->setService($service);
            $engagement->setServiceConsommateur($serviceConsommateur);
            $engagement->setFournisseur($fournisseur);
            $engagement->setContrat($contrat);
            $engagement->setEngChange($dto->change);
            $engagement->setDossier($dto->dossier);
            $engagement->setCategorieComptable($dto->categorie_comptable);
            $engagement->setStatut(EngagementStatut::EN_ATTENTE);
            $engagement->setNatureDepense($dto->nature_depense);
            $engagement->setAfbDebut($afb_debut);
            $engagement->setAfbFin($afb_fin);
            $engagement->setName($dto->name);
            $engagement->setNature($nature);
            $engagement->setDescription($dto->description);
            $engagement->setDevise($devise);
            $engagement->setCreatedBy($this->getUser());
            $this->entityManager->persist($engagement);

            # Gestion des détails de l'engagements
            foreach ($dto->details as $detail) {
                $articleId = $detail['article_id'] ?? null;
                if (!$articleId) {
                    return $this->json(['error' => 'article_id requis'], 400);
                }
                $article = $this->articleRepository->find($articleId);
                if (!$article) {
                    throw new \DomainException("L'article $articleId n'existe pas.");
                }
                $quantite = $detail['quantite'] ?? 1;
                $details = new Details();
                $details->setArticle($article);
                $details->setQuantite($quantite);
                $details->setPrixUnitaire($article->getPrix());
                $details->setMontant($article->getPrix() * $quantite);
                $details->setRemise($detail['remise'] ?? null);
                $details->setTva($detail['tva'] ?? null);
                $details->setHtCommande($detail['htCommande'] ?? 1);
                $engagement->addDetail($details);
                $this->entityManager->persist($details);
            }
            $total = $this->calculator->estimateEngagementsTotal($engagement->getDetails());
            $engagement->setTotal($total);
            $this->entityManager->flush();

            # Create demande Steps
            $this->stepService->createSteps(null, $engagement);

            return $this->json(
                [
                    'status' => 200,
                    'success' => true,
                    'message' => "L'engagement a bien été créé.",
                    'engagement' => $engagement
                ],
                Response::HTTP_CREATED,
                [],
                ['groups' => 'engagement:read']
            );
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur lors de la soummission des données l'engagement n'a pas été cré",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/validation', name: 'validation', methods: ['POST'])]
    #[OA\Post(
        path: "/api/engagements/validation",
        summary: "Cycle de validation d'un engagement",
        description: "Permet de traiter les validations d'un engagement à partir de l'ID de l'étape."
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
    #[OA\Tag(name: 'Engagements (Devis - intention de commandes)')]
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

            # 2 - Check engagement
            $engagement = $step->getEngagement();
            $engagement->setStatut(EngagementStatut::EN_COURS);
            if (!$engagement) {
                throw new \DomainException("L'engagement est obligatoire");
            }

            if (in_array($engagement->getStatut(), [EngagementStatut::REJETER, EngagementStatut::ANNULER])) {
                throw new \DomainException("Cette engagement ne peut plus être traitée, statut actuel : " . $engagement->getStatut());
            }

            # Check auteur
            $auteur = $this->getUser();
            if (!$auteur) {
                throw new \DomainException("L'auteur est obligatoire");
            }

            $validation = $this->stepService->engCycleValidations(
                $engagement,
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

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/engagements/{id}",
        summary: "Détails d'un engagement",
        description: "les informations d'un engagement"
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 201, description: "Engagement trouvé")]
    #[OA\Response(response: 404, description: "Erreur lors de la recherche (ou données invalides)")]
    #[OA\Tag(name: 'Engagements (Devis - intention de commandes)')]
    public function details(int $id): JsonResponse
    {
        $engagement = $this->engagementRepository->find($id);

        if (!$engagement) {
            return $this->json(
                ['message' => 'engagement introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $engagement,
            Response::HTTP_OK,
            [],
            ['groups' => 'engagement:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, description: "ID de l'engagement", schema: new OA\Schema(type: 'integer'))]
    #[OA\Put(
        path: "/api/engagements/update/{id}",
        summary: "Mettre à jour un engagement",
        description: "Permet de modifier les informations d'un engagement ainsi que ses details par module.",
    )]
    #[OA\RequestBody(
        required: true,
        description: "Données nécessaires à la création d’un engagement",
        content: new OA\JsonContent(
            required: ["date", "annee_id", "name", "service_id", "fournisseur_id", "contrat_id", "nature_depense", "nature", "afb_debut", "afb_fin", "devise_id", "description", "details"],
            properties: [
                new OA\Property(property: "date", type: "date", example: "2026-05-05"),
                new OA\Property(property: "annee_id", type: "integer", example: 2),
                new OA\Property(property: "name", type: "string", example: "Approvisionnement service comptabilité"),
                new OA\Property(property: "service_id", type: "integer", example: 3),
                new OA\Property(property: "service_consommateur_id", type: "integer", example: 3),
                new OA\Property(property: "fournisseur_id", type: "integer", example: 4),
                new OA\Property(property: "contrat_id", type: "integer", example: 2),
                new OA\Property(property: "nature_depense", type: "string", example: "Enummération: A déterminer"),
                new OA\Property(property: "nature", type: "string", example: "Enummération: Charge ou Produit"),
                new OA\Property(property: "afb_debut", type: "date", example: "2026-04-20", description: "Affectation Bugdetaire début"),
                new OA\Property(property: "afb_fin", type: "date", example: "2027-04-20", description: "Affectation Bugdetaire fin"),
                new OA\Property(property: "devise_id", type: "integer", example: 1, description: "Identifiant de la dévise"),
                new OA\Property(property: "description", type: "string"),
                new OA\Property(property: "dossier", type: "string"),
                new OA\Property(property: "change", type: "integer", example: 1.00000000),
                new OA\Property(property: "categorie_comptable", type: "string"),
                new OA\Property(
                    property: "details",
                    type: "array",
                    description: "Liste des détails de l'engagement par article",
                    items: new OA\Items(
                        type: "object",
                        properties: [
                            new OA\Property(property: "article_id", type: "integer", example: 1),
                            new OA\Property(property: "quantite", type: "integer", example: 2),
                            new OA\Property(property: "remise", type: "integer", example: 10, description: "Remise accordée (%)"),
                            new OA\Property(property: "tva", type: "integer", example: 10, description: "TVA applicable (%)"),
                            new OA\Property(property: "htCommande", type: "integer", example: 10, description: "H.T commandé (devise)"),
                        ]
                    )
                )
            ]
        ))]
    #[OA\Response(response: 201, description: "Engagement créé avec succès")]
    #[OA\Response(response: 404, description: "Erreur lors de la création (validation ou données invalides)")]
    #[OA\Tag(name: 'Engagements (Devis - intention de commandes)')]
    public function update(Request $request, Engagement $engagement): JsonResponse
    {
        /** @var EngagementDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            EngagementDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $annee = $this->anneeRepository->find($dto->annee_id);
            if (!$annee) {
                throw new \DomainException("L'année d'exercice est obligatoire!");
            }
            $service = $this->serviceRepository->find($dto->service_id);
            if (!$service) {
                throw new \DomainException("Le service est obligatoire!");
            }

            $serviceConsommateur = $dto->service_consommateur_id ? $this->serviceRepository->find($dto->service_consommateur_id) : null;

            $fournisseur = $this->fournisseurRepository->find($dto->fournisseur_id);
            if (!$fournisseur) {
                throw new \DomainException("Le fournisseur est obligatoire!");
            }
            $contrat = null;
            if ($dto->contrat_id != null) {
                $contrat = $this->contratRepository->find($dto->contrat_id);
                if (!$contrat) {
                    throw new \DomainException("Le contrat est obligatoire!");
                }
            }

            $devise = $this->deviseRepository->find($dto->devise_id);
            if (!$devise) {
                throw new \DomainException("La devise est obligatoire!");
            }

            $nature = EngagementNature::from($dto->nature);
            $date = \DateTime::createFromFormat('Y-m-d', $dto->date);
            $afb_debut = \DateTime::createFromFormat('Y-m-d', $dto->afb_debut);
            $afb_fin = \DateTime::createFromFormat('Y-m-d', $dto->afb_fin);

            $engagement->setDate($date);
            $engagement->setAnnee($annee);
            $engagement->setService($service);
            $engagement->setServiceConsommateur($serviceConsommateur);
            $engagement->setFournisseur($fournisseur);
            $engagement->setContrat($contrat);
            $engagement->setEngChange($dto->change);
            $engagement->setDossier($dto->dossier);
            $engagement->setCategorieComptable($dto->categorie_comptable);
            $engagement->setNatureDepense($dto->nature_depense);
            $engagement->setAfbDebut($afb_debut);
            $engagement->setAfbFin($afb_fin);
            $engagement->setName($dto->name);
            $engagement->setDescription($dto->description);
            $engagement->setNature($nature);
            $engagement->setDevise($devise);
            $this->entityManager->persist($engagement);

            // SYNCHRONISATION DETAILS

            // 1. Récupérer les articles envoyés
            $submittedArticleIds = array_map(
                fn($p) => $p['article_id'] ?? null,
                $dto->details
            );

            // 2. Supprimer les details non envoyées
            foreach ($engagement->getDetails() as $existingDetail) {
                if ($existingDetail->getArticle() && !in_array($existingDetail->getArticle()->getId(), $submittedArticleIds)) {
                    $engagement->removeDetail($existingDetail);
                    $this->entityManager->remove($existingDetail);
                }
            }

            // 3. Ajouter ou mettre à jour
            foreach ($dto->details as $permDto) {

                $articleId = $permDto['article_id'] ?? null;

                if (!$articleId) {
                    return $this->json(['error' => 'article_id requis'], 400);
                }

                $article = $this->articleRepository->find($articleId);

                if (!$article) {
                    return $this->json(['error' => 'article introuvable'], 400);
                }

                // Chercher detail existante
                $details = null;

                foreach ($engagement->getDetails() as $existingDetail) {
                    if ($existingDetail->getArticle() and $existingDetail->getArticle()->getId() === $articleId) {
                        $details = $existingDetail;
                        break;
                    }
                }

                // Création si inexistant
                if (!$details) {
                    $details = new Details();
                    $engagement->addDetail($details);
                    $this->entityManager->persist($details);
                }

                // Mise à jour
                $quantite = $detail['quantite'] ?? 1;
                $details->setArticle($article);
                $details->setPrixUnitaire($article->getPrix());
                $details->setQuantite($quantite);
                $details->setMontant($article->getPrix() * $quantite);
                $details->setRemise($detail['remise'] ?? 1);
                $details->setTva($detail['tva'] ?? 0);
                $details->setHtCommande($detail['htCommande'] ?? 1);
            }

            $total = $this->calculator->estimateEngagementsTotal($engagement->getDetails());
            $engagement->setTotal($total);
            $this->entityManager->flush();

            return $this->json(
                [
                    'status' => 200,
                    'success' => true,
                    'message' => "L'engagement a bien été mis à jour.",
                    'engagement' => $engagement
                ],
                Response::HTTP_CREATED,
                [],
                ['groups' => 'engagement:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur lors de la soummission des données l'engagement n'a pas été mis à jour",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/engagements/delete/{id}",
        summary: "Supprimer un engagement",
        description: "Permet de supprime un engagement"
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'engagement à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Engagement supprimé avec succès (aucun contenu retourné)"
    )]
    #[OA\Response(
        response: 404,
        description: "Engagement introuvable"
    )]
    #[OA\Tag(name: 'Engagements (Devis - intention de commandes)')]
    public function delete(User $user): JsonResponse
    {
        $this->entityManager->remove($user);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
