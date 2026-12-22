<?php

namespace App\DataFixtures;

use App\DataFixtures\Provider\DataProvider;
use App\Entity\Annee;
use App\Entity\Article;
use App\Entity\Contrat;
use App\Entity\Departement;
use App\Entity\Devise;
use App\Entity\FamilleArticle;
use App\Entity\Fournisseur;
use App\Entity\Groupe;
use App\Entity\Module;
use App\Entity\Permission;
use App\Entity\Role;
use App\Entity\Service;
use App\Entity\User;
use App\Entity\Validateur;
use App\Enum\AnneeStatut;
use App\Enum\ContratStatut;
use App\Enum\FournisseurStatut;
use App\Enum\FournisseurType;
use App\Enum\ModuleStatut;
use App\Enum\UserStatut;
use App\Repository\UserRepository;
use App\Service\AnneeService;
use App\Service\GenererCodeService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Faker;

class AppFixtures extends Fixture
{
    public function __construct(
        private UserPasswordHasherInterface $userPasswordHasher,
        private AnneeService $anneeService,
        private UserRepository $userRepository,
        private DataProvider $dataProvider,
        private GenererCodeService $genererCodeService
    ) {
        $this->userPasswordHasher = $userPasswordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Faker\Factory::create('fr_FR');

        $this->createAnnees($manager);
        $this->createDevises($manager);

        $roles = $this->createRoles($manager);
        $groupes = $this->createGroupes($manager);
        $modules = $this->createModules($manager);

        $departements = $this->createOrganisationUsers($manager, $roles, $groupes, $modules, $faker);
        $usersByRole = $this->createSystemUsers($manager, $roles, $modules, $groupes, $departements, $faker);
        $usersScabRole = $this->createScabUsers($manager, $roles, $modules, $groupes, $departements, $faker);
        $devises = $this->createDevises($manager);
        $fournisseurs = $this->createFournisseurs($manager);
        $contrats = $this->createContrats($manager);

        $this->createArticles($manager, $devises, $fournisseurs, $faker);

        $manager->flush();
    }

    private function createAnnees(ObjectManager $manager): void
    {
        foreach ($this->dataProvider->getAnnees() as $item) {

            $startAt = new \DateTime($item['start_at']);

            $annee = new Annee();
            $annee->setName($item['name']);
            $annee->setStartAt($startAt);
            $annee->setEndAt($this->anneeService->calculateDateEnd($startAt));
            $annee->setObjectif($item['objectif']);
            $annee->setStatut(
                $item['name'] === '2026'
                ? AnneeStatut::EN_COURS
                : AnneeStatut::TERMINER
            );

            $manager->persist($annee);
        }
    }

    private function createDevises(ObjectManager $manager): array
    {
        $devises = [];
        foreach (['Fcfa', '$', '€'] as $name) {
            $devise = new Devise();
            $devise->setName($name);

            $manager->persist($devise);
            $devises[] = $devise;
        }

        return $devises;
    }

    private function createRoles(ObjectManager $manager): array
    {
        $roles = [];

        foreach ([
            'Directeur(trice) des finances et comptable',
            'Contrôleur de Gestion',
            'Directeur(trice) Générale Ajoint(e)',
            'Chef Comptable'
        ] as $name) {

            $role = new Role();
            $role->setName($name);
            $role->setCode('ROLE_' . $this->genererCodeService->codification($name));

            $manager->persist($role);

            $roles[] = $role;
        }

        return $roles;
    }

    private function createGroupes(ObjectManager $manager): array
    {
        $groupes = [];

        foreach ([
            'Contrôle gestion',
            'Moyens généraux',
            'Direction comptable',
            'Direction générale'
        ] as $name) {

            $g = new Groupe();
            $g->setName($name);
            $g->setCode(strtoupper($this->genererCodeService->codification($name)));

            $manager->persist($g);

            $groupes[] = $g;
        }

        return $groupes;
    }

    private function createModules(ObjectManager $manager): array
    {
        $modules = [];

        foreach ([
            'Gestion utilisateurs',
            'Gestion demandes',
            'Gestion services',
            'Gestion engagements',
            'Gestion rôles'
        ] as $name) {

            $module = new Module();
            $module->setName($name);
            $module->setCode($this->genererCodeService->generateRandomCode(2));
            $module->setStatut(ModuleStatut::ACTIF);

            $manager->persist($module);

            $modules[] = $module;
        }

        return $modules;
    }

    private function createArticles(
        ObjectManager $manager,
        array $devises,
        array $fournisseurs,
        $faker
    ): void {
        $data = $this->dataProvider->getArticles();

        foreach ($data as $familleData) {

            $famille = new FamilleArticle();
            $famille->setName($familleData['name']);
            $famille->setDescription($familleData['description']);

            $manager->persist($famille);

            foreach ($familleData['articles'] as $articleData) {

                $article = new Article();
                $article->setName($articleData['name']);
                $article->setDescription($articleData['description']);
                $article->setCode('ART-' . strtoupper(bin2hex(random_bytes(3))));
                $article->setPrix($faker->numberBetween(10000, 500000));
                $article->setDevise($faker->randomElement($devises));
                $article->setFournisseur($faker->randomElement($fournisseurs));
                $article->setUniteVente(
                    $faker->randomElement([
                        'unité',
                        'lot',
                        'pièce',
                        'kg',
                        'boîte'
                    ])
                );
                $article->setFamille($famille);

                $manager->persist($article);
            }
        }
    }

    private function createSystemUsers(
        ObjectManager $manager,
        array $roles,
        array $modules,
        array $groupes,
        array $departements,
        $faker
    ): array {

        $systemUsers = $this->dataProvider->getSystemUsers();

        $usersByRole = [];

        foreach ($systemUsers as $code => $data) {

            $user = $this->userRepository->findOneBy([
                'username' => $data['username']
            ]);

            /**
             * Recherche du rôle correspondant
             */
            $role = null;

            foreach ($roles as $r) {

                $roleCode = str_replace('ROLE_', '', $r->getCode());

                if ($roleCode === $code) {
                    $role = $r;
                    break;
                }
            }

            if (!$role) {
                continue;
            }

            if (!$user) {

                $departement = $faker->randomElement($departements);
                $user = new User();

                $user->setUsername($data['username']);
                $user->setEmail($data['email']);
                $user->setTelephone($data['telephone']);
                $user->setNom($data['nom']);
                $user->setPrenom($data['prenom']);
                $user->setGroupe($faker->randomElement($groupes));
                $user->setDepartement($departement);
                $user->setService($departement->getServices()[0]);

                /**
                 * ROLE
                 */
                $user->setRole($role);
                $user->setStatut(UserStatut::ACTIF);
                $user->setIsAdminSystem(false);

                $user->setPassword(
                    $this->userPasswordHasher->hashPassword(
                        $user,
                        'azerty'
                    )
                );

                foreach ($modules as $module) {
                    $perm = new Permission();
                    $perm->setModule($module);
                    $perm->setCanAdd($faker->boolean());
                    $perm->setCanEdit($faker->boolean());
                    $perm->setCanShow($faker->boolean());
                    $perm->setCanDelete($faker->boolean());
                    $user->addPermission($perm);
                    $manager->persist($perm);
                }

                $manager->persist($user);

                $validateur = new Validateur();
                $validateur->setUser($user);
                $validateur->setCode($this->genererCodeService->codification($role));
                $validateur->setDelegateTo(null);

                $manager->persist($validateur);
            }

            /**
             * Stockage pour validateurs
             */
            $usersByRole[$code][] = $user;
        }

        return $usersByRole;
    }

    private function createScabUsers(
        ObjectManager $manager,
        array $roles,
        array $modules,
        array $groupes,
        array $departements,
        $faker
    ): array {

        $systemUsers = $this->dataProvider->getScabUsers();

        $usersByRole = [];

        foreach ($systemUsers as $code => $data) {

            $user = $this->userRepository->findOneBy([
                'username' => $data['username']
            ]);

            /**
             * Recherche du rôle correspondant
             */
            $role = null;

            foreach ($roles as $r) {

                $roleCode = str_replace('ROLE_', '', $r->getCode());

                if ($roleCode === $code) {
                    $role = $r;
                    break;
                }
            }

            if (!$role) {
                continue;
            }

            if (!$user) {

                $departement = $faker->randomElement($departements);
                $user = new User();

                $user->setUsername($data['username']);
                $user->setEmail($data['email']);
                $user->setTelephone($data['telephone']);
                $user->setNom($data['nom']);
                $user->setPrenom($data['prenom']);
                $user->setGroupe($faker->randomElement($groupes));
                $user->setDepartement($departement);
                $user->setService($departement->getServices()[0]);

                /**
                 * ROLE
                 */
                $user->setRole($role);
                $user->setStatut(UserStatut::ACTIF);
                $user->setIsAdminSystem(false);

                $user->setPassword(
                    $this->userPasswordHasher->hashPassword(
                        $user,
                        'azerty'
                    )
                );

                foreach ($modules as $module) {
                    $perm = new Permission();
                    $perm->setModule($module);
                    $perm->setCanAdd($faker->boolean());
                    $perm->setCanEdit($faker->boolean());
                    $perm->setCanShow($faker->boolean());
                    $perm->setCanDelete($faker->boolean());
                    $user->addPermission($perm);
                    $manager->persist($perm);
                }

                $manager->persist($user);

                $validateur = new Validateur();
                $validateur->setUser($user);
                $validateur->setCode($this->genererCodeService->codification($role));
                $validateur->setDelegateTo(null);

                $manager->persist($validateur);
            }

            /**
             * Stockage pour validateurs
             */
            $usersByRole[$code][] = $user;
        }

        return $usersByRole;
    }

    private function createOrganisationUsers(
        ObjectManager $manager,
        array $roles,
        array $groupes,
        array $modules,
        $faker
    ): array {

        $departements = [];
        foreach ($this->dataProvider->getDepartements() as $dep) {

            $departement = new Departement();
            $departement->setCode($dep['code']);
            $departement->setName($dep['name']);
            $departement->setDescription($dep['description']);

            $manager->persist($departement);

            foreach ($dep['services'] as $srv) {

                $service = new Service();
                $service->setCode($srv['code']);
                $service->setName($srv['name']);
                $service->setDescription($srv['description']);
                $service->setDepartement($departement);

                $manager->persist($service);

                for ($i = 1; $i < 2; $i++) {

                    $user = new User();
                    $role = $faker->randomElement($roles);
                    $username = 'user' . $faker->unique()->numberBetween(1, 36);
                    if ($username == 'user4') {
                        $user->setIsAdminSystem(true);
                    }
                    $user->setUsername($username);
                    $user->setEmail($faker->unique()->safeEmail());
                    $user->setNom($faker->lastName());
                    $user->setPrenom($faker->firstName());
                    $user->setRole($role);

                    $user->setService($service);
                    $user->setDepartement($departement);
                    $user->setGroupe($faker->randomElement($groupes));

                    $user->setPassword(
                        $this->userPasswordHasher->hashPassword($user, 'azerty')
                    );

                    $manager->persist($user);

                    $code = str_replace('ROLE_', '', $role->getCode());
                    $usersByRole[$code][] = $user;

                    foreach ($modules as $module) {
                        $perm = new Permission();
                        $perm->setModule($module);
                        $perm->setCanAdd($faker->boolean());
                        $perm->setCanEdit($faker->boolean());
                        $perm->setCanShow($faker->boolean());
                        $perm->setCanDelete($faker->boolean());

                        $user->addPermission($perm);
                        $manager->persist($perm);
                    }
                }
            }
            $departements[] = $departement;
        }

        return $departements;
    }

    public function createFournisseurs(ObjectManager $manager): array
    {
        $forunisseurs = [];
        $file = __DIR__ . '/../../public/data/FOURNISSEUR.csv';
        if (!file_exists($file)) {
            throw new \Exception('Fichier fournisseur introuvable');
        }

        $handle = fopen($file, 'r');

        // Ignorer l'entête
        fgetcsv($handle, 0, ';');
        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $fournisseur = new Fournisseur();
            $fournisseur->setCompte(trim($row[0]));
            $fournisseur->setRaisonSociale(trim($row[1]));
            $fournisseur->setStatut(FournisseurStatut::ACTIF);
            $fournisseur->setType(FournisseurType::LOCAL);
            $manager->persist($fournisseur);
            $forunisseurs[] = $fournisseur;
        }

        fclose($handle);

        //$manager->flush();
        return $forunisseurs;
    }

    public function createContrats(ObjectManager $manager): array
    {
        $users = [];
        $file = __DIR__ . '/../../public/data/Contrats.csv';
        if (!file_exists($file)) {
            throw new \Exception('Fichier contrats introuvable');
        }

        $handle = fopen($file, 'r');

        // Ignorer l'entête
        fgetcsv($handle, 0, ';');
        while (($row = fgetcsv($handle, 0, ';')) !== false) {
            if (count($row) < 2) {
                continue;
            }
            $contrat = new Contrat();
            $contrat->setObjet(trim($row[0]));
            $contrat->setReference(trim($row[1]));
            $contrat->setStatut(ContratStatut::ACTIF);
            $manager->persist($contrat);
            $contrats[] = $contrat;
        }

        fclose($handle);

        //$manager->flush();
        return $contrats;
    }
}