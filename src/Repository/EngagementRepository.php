<?php

namespace App\Repository;

use App\Entity\Engagement;
use App\Enum\EngagementStatut;
use App\Service\UserService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Engagement>
 */
class EngagementRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private UserService $userService)
    {
        parent::__construct($registry, Engagement::class);
    }

    public function findPaginated(int $limit, int $offset, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.createdBy', 'u')->addSelect('u')
            ->leftJoin('e.validateurs', 'v')->addSelect('v')
            ->leftJoin('e.annee', 'a')->addSelect('a')
            ->leftJoin('e.service', 's')->addSelect('s')
            ->leftJoin('e.serviceConsommateur', 'sc')->addSelect('sc')
            ->leftJoin('e.devise', 'dev')->addSelect('dev')
            ->orderBy('e.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $this->applyFilters($qb, $filters);

        return $qb->getQuery()->getResult();
    }

    public function countPaginated(array $filters = []): int
    {
        $qb = $this->createQueryBuilder('e')
            ->select('COUNT(DISTINCT e.id)')
            ->leftJoin('e.createdBy', 'u')
            ->leftJoin('e.validateurs', 'v')
            ->leftJoin('e.annee', 'a')
            ->leftJoin('e.service', 's')
            ->leftJoin('e.serviceConsommateur', 'sc')
            ->leftJoin('e.devise', 'dev');

        $this->applyFilters($qb, $filters);

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Summary of findByStatut
     * @param EngagementStatut $statut
     * @return array
     */
    public function findByStatut(EngagementStatut $statut, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.createdBy', 'u')
            ->leftJoin('e.validateurs', 'v')
            ->leftJoin('e.annee', 'a')
            ->leftJoin('e.service', 's')
            ->leftJoin('e.serviceConsommateur', 'sc')
            ->andWhere('e.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('e.id', 'DESC');

        $this->applyFilters($qb, $filters);

        return $qb->getQuery()->getResult();
    }

    private function applyFilters(QueryBuilder $qb, array $filters): void
    {
        if (!empty($filters['query'])) {
            $qb->andWhere(
                $qb->expr()->orX(
                    'LOWER(e.name) LIKE :query',
                    'LOWER(s.name) LIKE :query',
                    'LOWER(e.description) LIKE :query',
                )
            )->setParameter('query', '%' . strtolower($filters['query']) . '%');
        }

        if (!empty($filters['user'])) {
            $qb->andWhere(
                'e.createdBy = :user OR v.user = :user OR v.delegateTo = :user'
            )->setParameter('user', $filters['user']);
        }

        if (!empty($filters['anneeID'])) {
            $qb->andWhere('a.id = :anneeID')
                ->setParameter('anneeID', $filters['anneeID']);
        }

        if (!empty($filters['deviseID'])) {
            $qb->andWhere('dev.id = :deviseID')
                ->setParameter('deviseID', $filters['deviseID']);
        }

        if (!empty($filters['nature'])) {
            $qb->andWhere('e.nature = :nature')
                ->setParameter('nature', $filters['nature']);
        }

        if (!empty($filters['serviceID'])) {
            $qb->andWhere('s.id = :serviceID')
                ->setParameter('serviceID', $filters['serviceID']);
        }

        if (!empty($filters['serviceConsommateurID'])) {
            $qb->andWhere('sc.id = :serviceConsommateurID')
                ->setParameter('serviceConsommateurID', $filters['serviceConsommateurID']);
        }

        if (!empty($filters['statut'])) {
            $qb->andWhere('e.statut = :statut')
                ->setParameter('statut', $filters['statut']);
        }

        if (!empty($filters['currenteStep'])) {
            $qb->andWhere('e.currenteStep = :currenteStep')
                ->setParameter('currenteStep', $filters['currenteStep']);
        }

        if (!empty($filters['nextStep'])) {
            $qb->andWhere('e.nextStep = :nextStep')
                ->setParameter('nextStep', $filters['nextStep']);
        }

        if (!empty($filters['categorie'])) {
            $qb->andWhere('e.categorieComptable = :categorie')
                ->setParameter('categorie', $filters['categorie']);
        }
    }

    //    /**
//     * @return Engagement[] Returns an array of Engagement objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('e.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

    //    public function findOneBySomeField($value): ?Engagement
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
