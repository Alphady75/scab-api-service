<?php

namespace App\Controller;

use App\DTO\Article\ArticleDTO;
use App\Entity\Article;
use App\Repository\ArticleRepository;
use App\Repository\DeviseRepository;
use App\Repository\FamilleArticleRepository;
use App\Repository\FournisseurRepository;
use App\Repository\ServiceRepository;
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

#[Route('/api/articles', name: 'api_article_')]
#[Security(name: 'BearerAuth')]
final class ArticleController extends AbstractController
{
    public function __construct(
        private ServiceRepository $serviceRepository,
        private EntityManagerInterface $entityManager,
        private SerializerInterface $serializer,
        private FamilleArticleRepository $familleArticleRepository,
        private ArticleRepository $articleRepository,
        private FournisseurRepository $fournisseurRepository,
        private DeviseRepository $deviseRepository,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/articles",
        summary: "Liste des articles",
        description: "Retourne la liste paginée des articles"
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
        description: "Liste des articles"
    )]
    #[OA\Tag(name: "Articles (Référentiel d'articles)")]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;

        $articles = $this->articleRepository->findBy([], null, $limit, $offset);
        $total = $this->articleRepository->count([]);

        return $this->json([
            'data' => $articles,
            'page' => $page,
            'limit' => $limit,
            'total' => $total
        ], Response::HTTP_OK, [], [
            'groups' => 'article:read'
        ]);
    }


    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        summary: "Créer un article",
        description: "Permet de créer un nouveau service en associant un département et un responsable."
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "code", "prix", "uniteVente", "quantite", "famille_id", "fournisseur_id", "devise_id", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Uniforme de sécurité"),
                new OA\Property(property: "code", type: "string", example: "BZ200"),
                new OA\Property(property: "prix", type: "string", example: "Uniforme de sécurité"),
                new OA\Property(property: "uniteVente", type: "string", example: "carton"),
                new OA\Property(property: "quantite", type: "integer", example: 2),
                new OA\Property(property: "famille_id", type: "integer", example: 1),
                new OA\Property(property: "fournisseur_id", type: "integer", example: 5),
                new OA\Property(property: "devise_id", type: "integer", example: 5),
                new OA\Property(property: "description", type: "string", example: "Description uniforme")
            ]
        )
    )]
    #[OA\Response(
        response: 201,
        description: "Article créé avec succès",
    )]
    #[OA\Response(
        response: 400,
        description: "Erreur métier ou requête invalide",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "success", type: "boolean", example: false),
                new OA\Property(property: "error", type: "string", example: "Erreur lors de la création de l'article"),
                new OA\Property(property: "details", type: "string", example: "La famille article est obligatoire")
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
    #[OA\Tag(name: "Articles (Référentiel d'articles)")]
    public function create(Request $request): JsonResponse
    {
        /** @var ArticleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ArticleDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            # Check famille
            $famille = $this->familleArticleRepository->find($dto->famille_id);
            if (!$famille) {
                throw new \DomainException("Le département est obligatoire");
            }

            # Check fournisseur
            $fournisseur = $this->fournisseurRepository->find($dto->fournisseur_id);
            if (!$fournisseur) {
                throw new \DomainException("Le fournisseur de service est obligatoire");
            }

            # Check devise
            $devise = $this->deviseRepository->find($dto->devise_id);

            $article = new Article();
            $article->setName($dto->name);
            $article->setDevise($devise);
            $article->setCode($dto->code);
            $article->setPrix($dto->prix);
            $article->setDescription($dto->description);
            $article->setQuantite($dto->quantite);
            $article->setFamille($famille);
            $article->setFournisseur($fournisseur);
            $this->entityManager->persist($article);
            $this->entityManager->flush();

            return $this->json(
                $article,
                Response::HTTP_CREATED,
                [],
                ['groups' => 'article:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur : erreur lors de la création de l'article",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/articles/read/{id}",
        summary: "Détails d'un article",
        description: "Permet de récupérer les informations complètes d'un article via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'article",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 200,
        description: "Article trouvé",
    )]
    #[OA\Response(
        response: 404,
        description: "Article introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Article introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Articles (Référentiel d'articles)")]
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
        path: "/api/articles/update/{id}",
        summary: "Modifier un article",
        description: "Permet de mettre à jour les informations d'un article existant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'article à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["name", "code", "prix", "uniteVente", "quantite", "famille_id", "fournisseur_id", "devise_id", "description"],
            properties: [
                new OA\Property(property: "name", type: "string", example: "Uniforme de sécurité"),
                new OA\Property(property: "code", type: "string", example: "BZ200"),
                new OA\Property(property: "prix", type: "string", example: "Uniforme de sécurité"),
                new OA\Property(property: "uniteVente", type: "string", example: "carton"),
                new OA\Property(property: "quantite", type: "integer", example: 12),
                new OA\Property(property: "famille_id", type: "integer", example: 1),
                new OA\Property(property: "fournisseur_id", type: "integer", example: 5),
                new OA\Property(property: "devise_id", type: "integer", example: 4),
                new OA\Property(property: "description", type: "string", example: "Description uniforme")
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Article mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Article ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Article introuvable")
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
    #[OA\Tag(name: "Articles (Référentiel d'articles)")]
    public function update(Request $request, Article $article): JsonResponse
    {
        /** @var ArticleDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            ArticleDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        # Check famille
            $famille = $this->familleArticleRepository->find($dto->famille_id);
            if (!$famille) {
                throw new \DomainException("Le département est obligatoire");
            }

            # Check fournisseur
            $fournisseur = $this->fournisseurRepository->find($dto->fournisseur_id);
            if (!$fournisseur) {
                throw new \DomainException("Le fournisseur de service est obligatoire");
            }

            # Check devise
            $devise = $this->deviseRepository->find($dto->devise_id);
            if (!$devise) {
                throw new \DomainException("La devise est obligatoire");
            }

            $article->setName($dto->name);
            $article->setDevise($devise);
            $article->setCode($dto->code ?? '');
            $article->setUniteVente($dto->uniteVente ?? '');
            $article->setPrix($dto->prix ?? '');
            $article->setDescription($dto->description ?? '');
            $article->setQuantite($dto->quantite ?? '');
            $article->setFamille($famille);
            $article->setFournisseur($fournisseur);
            $this->entityManager->flush();

        return $this->json(
            $article,
            Response::HTTP_OK,
            [],
            ['groups' => 'article:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/articles/delete/{id}",
        summary: "Supprimer un article",
        description: "Permet de supprimer un article existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'article à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Article supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Article introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Article introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Articles (Référentiel d'articles)")]
    public function delete(Article $article): JsonResponse
    {
        $this->entityManager->remove($article);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
