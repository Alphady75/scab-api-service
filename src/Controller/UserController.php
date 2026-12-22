<?php

namespace App\Controller;

use App\DTO\User\PasswordDTO;
use App\DTO\User\UserDTO;
use App\Entity\Permission;
use App\Entity\User;
use App\Enum\UserStatut;
use App\Repository\GroupeRepository;
use App\Repository\ModuleRepository;
use App\Repository\RoleRepository;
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
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[Route('/api/users', name: 'api_user_')]
#[Security(name: 'BearerAuth')]
final class UserController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private ServiceRepository $serviceRepository,
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $userPasswordHasher,
        private ModuleRepository $moduleRepository,
        private RoleRepository $roleRepository,
        private GroupeRepository $groupeRepository,
        private SerializerInterface $serializer,
        private GenererCodeService $genererCodeService,
        private ValidatorInterface $validator
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/users",
        summary: "Liste des utilisateurs",
        description: "Retourne la liste paginée des utilisateurs"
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
    #[OA\Parameter(name: "statut", in: "query", schema: new OA\Schema(type: "string"), description: "Statut du compte")]
    #[OA\Parameter(name: "nom", in: "query", schema: new OA\Schema(type: "string"), description: "Nom utilisateur")]
    #[OA\Parameter(name: "prenom", in: "query", schema: new OA\Schema(type: "string"), description: "Prénom utilisateur")]
    #[OA\Parameter(name: "email", in: "query", schema: new OA\Schema(type: "string"), description: "Email utilisateur")]
    #[OA\Parameter(name: "telephone", in: "query", schema: new OA\Schema(type: "string"), description: "Téléphone utilisateur")]
    #[OA\Parameter(name: "username", in: "query", schema: new OA\Schema(type: "string"), description: "Username")]
    #[OA\Response(
        response: 200,
        description: "Liste des utilisateurs"
    )]
    #[OA\Tag(name: 'Utilisateurs (membres de la SCAB)')]
    public function liste(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);
        $offset = ($page - 1) * $limit;
        $filters = [
            "query" => $request->query->get('query'),
            "statut" => $request->query->get('statut'),
            "nom" => $request->query->get('nom'),
            "prenom" => $request->query->get('prenom'),
            "email" => $request->query->get('email'),
            "telephone" => $request->query->get('telephone'),
            "username" => $request->query->get('username'),
        ];
        $users = $this->userRepository->findPaginated($limit, $offset, $filters);
        $actif = count($this->userRepository->findByStatut(UserStatut::ACTIF));
        $inactif = count($this->userRepository->findByStatut(UserStatut::INACTIF));
        $total = $this->userRepository->countPaginated($filters);

        return $this->json([
            'data' => $users,
            'page' => $page,
            'limit' => $limit,
            'actif' => $actif,
            'inactif' => $inactif,
            'total' => $total,
        ], Response::HTTP_OK, [], [
            'groups' => 'user:read'
        ]);
    }

    #[Route('/create', name: 'create', methods: ['POST'])]
    #[OA\Post(
        path: "/api/users/create",
        summary: "Création utilisateur",
        description: "Permet de créer un utilisateur avec ses rôles et ses permissions par module.",
    )]
    #[OA\RequestBody(
        required: true,
        description: "Données nécessaires à la création d’un utilisateur",
        content: new OA\JsonContent(
            required: ["nom", "prenom", "username", "role_id", "groupe_id", "service_id", "permissions"],
            properties: [
                new OA\Property(property: "nom", type: "string", example: "Doe"),
                new OA\Property(property: "prenom", type: "string", example: "John"),
                new OA\Property(property: "username", type: "string", example: "jdoe"),
                new OA\Property(property: "email", type: "string", example: "email@domaine.com"),
                new OA\Property(property: "telephone", type: "string", example: "069000000"),
                new OA\Property(property: "statut", type: "string", example: "Actif ou Inactif"),
                new OA\Property(property: "role_id", type: "integer", example: 1),
                new OA\Property(property: "groupe_id", type: "integer", example: 3),
                new OA\Property(property: "service_id", type: "integer", example: 1, description: "ID du service auquel appartient l'utilisateur"
                ),
                new OA\Property(property: "departement_id", type: "integer", example: 1, description: "ID du departement auquel appartient l'utilisateur"
                ),
                new OA\Property(
                    property: "permissions",
                    type: "array",
                    description: "Liste des permissions par module",
                    items: new OA\Items(
                        type: "object",
                        properties: [
                            new OA\Property(property: "module_id", type: "integer", example: 1),
                            new OA\Property(property: "can_show", type: "boolean", example: true),
                            new OA\Property(property: "can_add", type: "boolean", example: true),
                            new OA\Property(property: "can_edit", type: "boolean", example: false),
                            new OA\Property(property: "can_delete", type: "boolean", example: false),
                            new OA\Property(property: "is_actif", type: "boolean", example: true),
                            new OA\Property(property: "is_home", type: "boolean", example: true),
                        ]
                    )
                )
            ]
        ))]
    #[OA\Response(response: 201, description: "Utilisateur créé avec succès")]
    #[OA\Response(response: 404, description: "Erreur lors de la création (validation ou données invalides)")]
    #[OA\Tag(name: 'Utilisateurs (membres de la SCAB)')]
    public function create(Request $request): JsonResponse
    {
        /** @var UserDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            UserDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $username = $dto->username;
            $existingUser = $this->userRepository->findOneBy([
                'username' => $username
            ]);

            $service = $this->serviceRepository->find($dto->service_id);
            $role = $this->roleRepository->find($dto->role_id);
            $groupe = $this->groupeRepository->find($dto->groupe_id);

            if (!$service) {
                throw new \DomainException("Le service est obligatoire!");
            }

            if ($existingUser) {
                throw new \DomainException("L'utilisateur : $username, existe déjà");
            }

            # Generate password
            $password = $this->genererCodeService->generateRandomCode(10);
            $statut = UserStatut::from($dto->statut);

            $user = new User();
            $user->setNom($dto->nom);
            $user->setPrenom($dto->prenom);
            $user->setEmail($dto->email);
            $user->setTelephone($dto->telephone);
            $user->setRole($role);
            $user->setGroupe($groupe);
            $user->setRoles([$role ? $role->getCode() : '']);
            $user->setUsername($username);
            $user->setService($service);
            $user->setStatut($statut);
            $user->setDepartement($service->getDepartement());
            $user->setPassword($this->userPasswordHasher->hashPassword($user, $password));
            $this->entityManager->persist($user);

            # Gestion des permissions
            foreach ($dto->permissions as $permDto) {
                $moduleId = $permDto['module_id'] ?? null;

                if (!$moduleId) {
                    return $this->json(['error' => 'module_id requis'], 400);
                }
                $module = $this->moduleRepository->find($moduleId);
                $permission = new Permission();
                $permission->setModule($module);
                $permission->setCanShow($permDto['can_show'] ?? false);
                $permission->setCanAdd($permDto['can_add'] ?? false);
                $permission->setCanEdit($permDto['can_edit'] ?? false);
                $permission->setCanDelete($permDto['can_delete'] ?? false);
                $permission->setIsActif($permDto['is_actif'] ?? false);
                $permission->setIsHome($permDto['is_home'] ?? false);
                $user->addPermission($permission);
                $this->entityManager->persist($permission);
            }

            $this->entityManager->flush();

            return $this->json(
                [
                    'status' => 200,
                    'success' => true,
                    'message' => "Le compte a bien été créé voici les accès : Nom utilisateur: $username et le mot de passe de l'utilisateur : $password",
                    'user' => $user
                ],
                Response::HTTP_CREATED,
                [],
                ['groups' => 'user:read']
            );
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur lors de la soummission des données le compte utilisateur n'a pas été cré",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/read/{id}', name: 'show', methods: ['GET'])]
    #[OA\Get(
        path: "/api/users/read/{id}",
        summary: "Profil utilisateur",
        description: "les informations d'un utilisateur"
    )]
    #[OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 201, description: "Utilisateur trouvé")]
    #[OA\Response(response: 404, description: "Erreur lors de la recherche (ou données invalides)")]
    #[OA\Tag(name: 'Utilisateurs (membres de la SCAB)')]
    public function show(int $id): JsonResponse
    {
        $user = $this->userRepository->find($id);

        if (!$user) {
            return $this->json(
                ['message' => 'Utilisateur introuvable'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $user,
            Response::HTTP_OK,
            [],
            ['groups' => 'user:read']
        );
    }

    #[Route('/update/{id}', name: 'update', methods: ['PUT'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, description: "ID de l'utilisateur", schema: new OA\Schema(type: 'integer'))]
    #[OA\Put(
        path: "/api/users/update/{id}",
        summary: "Mettre à jour un utilisateur",
        description: "Permet de modifier les informations d'un utilisateur ainsi que ses permissions par module.",
    )]
    #[OA\RequestBody(
        required: true,
        description: "Données de mise à jour utilisateur + permissions",
        content: new OA\JsonContent(
            required: ["nom", "prenom", "service_id", "role_id", "groupe_id", "departement_d", "permissions"],
            properties: [
                new OA\Property(property: "nom", type: "string", example: "Doe"),
                new OA\Property(property: "prenom", type: "string", example: "John"),
                new OA\Property(property: "username", type: "string", example: "jdoe"),
                new OA\Property(property: "email", type: "string", example: "email@domaine.com"),
                new OA\Property(property: "telephone", type: "string", example: "069000000"),
                new OA\Property(property: "statut", type: "string", example: "Actif ou Inactif"),
                new OA\Property(property: "role_id", type: "integer", example: 1),
                new OA\Property(property: "groupe_id", type: "integer", example: 3),
                new OA\Property(property: "service_id", type: "integer", example: 1, description: "ID du service auquel appartient l'utilisateur"
                ),
                new OA\Property(property: "departement_id", type: "integer", example: 1, description: "ID du departement auquel appartient l'utilisateur"
                ),
                new OA\Property(
                    property: "permissions",
                    type: "array",
                    description: "Liste des permissions par module",
                    items: new OA\Items(
                        type: "object",
                        properties: [
                            new OA\Property(property: "module_id", type: "integer", example: 1),
                            new OA\Property(property: "can_show", type: "boolean", example: true),
                            new OA\Property(property: "can_add", type: "boolean", example: true),
                            new OA\Property(property: "can_edit", type: "boolean", example: false),
                            new OA\Property(property: "can_delete", type: "boolean", example: false),
                            new OA\Property(property: "is_actif", type: "boolean", example: true),
                            new OA\Property(property: "is_home", type: "boolean", example: true),
                        ]
                    )
                )
            ]
        )
    )]
    #[OA\Response(response: 200, description: "Utilisateur mis à jour avec succès")]
    #[OA\Response(response: 404, description: "Erreur de validation ou données invalides")]
    #[OA\Tag(name: 'Utilisateurs (membres de la SCAB)')]
    public function update(Request $request, User $user): JsonResponse
    {
        /** @var UserDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            UserDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {

            $username = $dto->username;
            $service = $this->serviceRepository->find($dto->service_id);
            $role = $this->roleRepository->find($dto->role_id);
            $groupe = $this->groupeRepository->find($dto->groupe_id);

            if (!$service) {
                throw new \DomainException("Le service est obligatoire!");
            }

            if (!$role) {
                throw new \DomainException("Le rôle est obligatoire!");
            }

            if (!$groupe) {
                throw new \DomainException("Le groupe est obligatoire!");
            }

            // 🔹 Mise à jour des infos utilisateur
            $statut = UserStatut::from($dto->statut);

            $user->setNom($dto->nom);
            $user->setPrenom($dto->prenom);
            $user->setRole($role);
            $user->setEmail($dto->email);
            $user->setTelephone($dto->telephone);
            $user->setGroupe($groupe);
            $user->setRoles([$role ? $role->getCode() : '']);
            $user->setUsername($username);
            $user->setStatut($statut);
            $user->setService($service);
            $user->setDepartement($service->getDepartement());

            // SYNCHRONISATION PERMISSIONS

            // 1. Récupérer les modules envoyés
            $submittedModuleIds = array_map(
                fn($p) => $p['module_id'] ?? null,
                $dto->permissions
            );

            // 2. Supprimer les permissions non envoyées
            foreach ($user->getPermissions() as $existingPermission) {
                if ($existingPermission->getModule() && !in_array($existingPermission->getModule()->getId(), $submittedModuleIds)) {
                    $user->removePermission($existingPermission);
                    $this->entityManager->remove($existingPermission);
                }
            }

            // 3. Ajouter ou mettre à jour
            foreach ($dto->permissions as $permDto) {

                $moduleId = $permDto['module_id'] ?? null;

                if (!$moduleId) {
                    return $this->json(['error' => 'module_id requis'], 400);
                }

                $module = $this->moduleRepository->find($moduleId);

                if (!$module) {
                    return $this->json(['error' => 'Module introuvable'], 400);
                }

                // 🔍 Chercher permission existante
                $permission = null;

                foreach ($user->getPermissions() as $existingPermission) {
                    if ($existingPermission->getModule() and $existingPermission->getModule()->getId() === $moduleId) {
                        $permission = $existingPermission;
                        break;
                    }
                }

                // ➕ Création si inexistant
                if (!$permission) {
                    $permission = new Permission();
                    $permission->setModule($module);
                    $user->addPermission($permission);
                    $this->entityManager->persist($permission);
                }

                // Mise à jour
                $permission->setCanShow($permDto['can_show'] ?? false);
                $permission->setCanAdd($permDto['can_add'] ?? false);
                $permission->setCanEdit($permDto['can_edit'] ?? false);
                $permission->setCanDelete($permDto['can_delete'] ?? false);
                $permission->setIsActif($permDto['is_actif'] ?? false);
                $permission->setIsHome($permDto['is_home'] ?? false);
            }

            $this->entityManager->flush();

            // 🔹 Réponse
            return $this->json(
                [
                    'status' => 200,
                    'success' => true,
                    'message' => "Le compte a bien été mise à jour",
                    'user' => $user
                ],
                Response::HTTP_OK,
                [],
                ['groups' => 'user:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur lors de la soummission des données le compte utilisateur n'a pas été mis à jour",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/change-access/{id}', name: 'access', methods: ['PUT'])]
    #[OA\Parameter(name: 'id', in: 'path', required: true, description: "ID de l'utilisateur", schema: new OA\Schema(type: 'integer'))]
    #[OA\Put(
        path: "/api/users/change-access/{id}",
        summary: "Mettre à jour les accès utilisateur",
        description: "Permet de modifier les informations d'un utilisateur ainsi que ses permissions par module.",
    )]
    #[OA\RequestBody(
        required: true,
        description: "Données de mise à jour utilisateur + permissions",
        content: new OA\JsonContent(
            required: ["nom", "prenom", "service_id", "role_id", "groupe_id", "departement_d", "permissions"],
            properties: [
                new OA\Property(property: "password", type: "string", example: "Ex: 276YTGGF090"),
            ]
        )
    )]
    #[OA\Response(response: 200, description: "Utilisateur mis à jour avec succès")]
    #[OA\Response(response: 404, description: "Erreur de validation ou données invalides")]
    #[OA\Tag(name: 'Utilisateurs (membres de la SCAB)')]
    public function access(Request $request, User $user): JsonResponse
    {
        /** @var PasswordDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            PasswordDTO::class,
            'json'
        );

        $errors = $this->validator->validate($dto);

        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $password = $dto->password;
            $user->setPassword($this->userPasswordHasher->hashPassword($user, $password));
            $this->entityManager->flush();
            // Réponse
            return $this->json(
                [
                    'status' => 200,
                    'success' => true,
                    'message' => "Les accès utilisateurs ont bien été mis à jour, voici le nouveau mot de passe : $password",
                    'user' => $user
                ],
                Response::HTTP_OK,
                [],
                ['groups' => 'user:read']
            );

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => "Erreur lors de la mise a jour du mot de passe.",
                'details' => $e->getMessage(),
            ], Response::HTTP_BAD_REQUEST);
        }
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/users/delete/{id}",
        summary: "Supprimer un utilisateur",
        description: "Permet de supprime un utilisateur"
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de l'utilisateur à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Utilisateur supprimé avec succès (aucun contenu retourné)"
    )]
    #[OA\Response(
        response: 404,
        description: "Utilisateur introuvable"
    )]
    #[OA\Tag(name: 'Utilisateurs (membres de la SCAB)')]
    public function delete(User $user): JsonResponse
    {
        $this->entityManager->remove($user);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
