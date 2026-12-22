<?php

namespace App\Repository;

use App\Entity\Demande;
use App\Enum\EngagementStatut;
use App\Service\UserService;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Demande>
 */
class DemandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry, private UserService $userService)
    {
        parent::__construct($registry, Demande::class);
    }

    public function findPaginated(int $limit, int $offset, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.createdBy', 'u')->addSelect('u')
            ->leftJoin('d.validateurs', 'v')->addSelect('v')
            ->leftJoin('d.annee', 'a')->addSelect('a')
            ->leftJoin('d.service', 's')->addSelect('s')
            ->leftJoin('d.serviceConsommateur', 'sc')->addSelect('sc')
            ->leftJoin('d.devise', 'dev')->addSelect('dev')
            ->orderBy('d.id', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $this->applyFilters($qb, $filters);

        return $qb->getQuery()->getResult();
    }

    public function countPaginated(array $filters = []): int
    {
        $qb = $this->createQueryBuilder('d')
            ->select('COUNT(DISTINCT d.id)')
            ->leftJoin('d.createdBy', 'u')
            ->leftJoin('d.validateurs', 'v')
            ->leftJoin('d.annee', 'a')
            ->leftJoin('d.service', 's')
            ->leftJoin('d.serviceConsommateur', 'sc')
            ->leftJoin('d.devise', 'dev');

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
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.createdBy', 'u')
            ->leftJoin('d.validateurs', 'v')
            ->leftJoin('d.annee', 'a')
            ->leftJoin('d.service', 's')
            ->leftJoin('d.serviceConsommateur', 'sc')
            ->andWhere('d.statut = :statut')
            ->setParameter('statut', $statut)
            ->orderBy('d.id', 'DESC');

        $this->applyFilters($qb, $filters);

        return $qb->getQuery()->getResult();
    }

    public function applyFilters(QueryBuilder $qb, array $filters)
    {
        if (!empty($filters['query'])) {
            $qb->andWhere(
                $qb->expr()->orX(
                    'LOWER(d.name) LIKE :query',
                    'LOWER(d.auteur) LIKE :query',
                    'LOWER(d.description) LIKE :query',
                )
            )->setParameter('query', '%' . strtolower($filters['query']) . '%');
        }

        if (!empty($filters['user'])) {
            $qb->andWhere(
                'd.createdBy = :user OR v.user = :user OR v.delegateTo = :user'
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

        if (!empty($filters['serviceID'])) {
            $qb->andWhere('s.id = :serviceID')
                ->setParameter('serviceID', $filters['serviceID']);
        }

        if (!empty($filters['serviceConsommateurID'])) {
            $qb->andWhere('sc.id = :serviceConsommateurID')
                ->setParameter('serviceConsommateurID', $filters['serviceConsommateurID']);
        }

        if (!empty($filters['statut'])) {
            $qb->andWhere('d.statut = :statut')
                ->setParameter('statut', $filters['statut']);
        }

        if (!empty($filters['currenteStep'])) {
            $qb->andWhere('d.currenteStep = :currenteStep')
                ->setParameter('currenteStep', $filters['currenteStep']);
        }

        if (!empty($filters['nextStep'])) {
            $qb->andWhere('d.nextStep = :nextStep')
                ->setParameter('nextStep', $filters['nextStep']);
        }

        if (!empty($filters['categorie'])) {
            $qb->andWhere('d.categorie = :categorie')
                ->setParameter('categorie', $filters['categorie']);
        }
    }

    //    /**
//     * @return Demande[] Returns an array of Demande objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('d.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

    //    public function findOneBySomeField($value): ?Demande
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
