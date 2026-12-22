<?php

namespace App\Controller;

use App\DTO\NotificationDTO;
use App\Entity\Notification;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Security;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/notifications', name: 'api_notification_')]
#[Security(name: 'BearerAuth')]
final class NotificationController extends AbstractController
{
    public function __construct(
        private NotificationRepository $notificationRepository,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
        private EntityManagerInterface $entityManager,
    ) {
    }


    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(
        path: "/api/notifications",
        summary: "Liste des notifications non lu de l'utilisateur connecté",
        description: "Retourne la liste de toute les notifications"
    )]
    #[OA\Response(
        response: 200,
        description: "Liste des notifications non lu de l'utilisateur connecté"
    )]
    #[OA\Tag(name: "Systeme de notifications (Utilisateur connecté)")]
    public function list(): JsonResponse
    {
        $notifications = $this->notificationRepository->findBy([
            'user' => $this->getUser(),
            'isRead' => 0
        ]);

        return $this->json([
            'data' => $notifications,
        ], Response::HTTP_OK, [], [
            'groups' => 'notification:read'
        ]);
    }

    #[Route('/read/{id}', name: 'read', methods: ['PUT'])]
    #[OA\Put(
        path: "/api/notifications/read/{id}",
        summary: "Permet de lire une notification à partir de son ID",
        description: "Permet de mettre à jour le statut de lecture d'une notification à partir de son ID."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la notification à modifier",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ["is_read"],
            properties: [
                new OA\Property(property: "is_read", type: "integer", example: 1),
            ]
        )
    )]
    #[OA\Response(
        response: 200,
        description: "Notification mis à jour avec succès",
    )]
    #[OA\Response(
        response: 404,
        description: "Notification ou ressource associée introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Notification introuvable")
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
    #[OA\Tag(name: "Systeme de notifications (Utilisateur connecté)")]
    public function read(Request $request, Notification $notification): JsonResponse
    {
        /** @var NotificationDTO $dto */
        $dto = $this->serializer->deserialize(
            $request->getContent(),
            NotificationDTO::class,
            'json'
        );
        $errors = $this->validator->validate($dto);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (!$notification->isRead()) {
            $notification->setIsRead($dto->is_read);
        }
        $this->entityManager->flush();
        return $this->json(
            $notification,
            Response::HTTP_OK,
            [],
            ['groups' => 'notification:read']
        );
    }

    #[Route('/delete/{id}', name: 'delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: "/api/notifications/delete/{id}",
        summary: "Supprimer un notification",
        description: "Permet de supprimer un notification existant via son identifiant."
    )]
    #[OA\Parameter(
        name: "id",
        in: "path",
        required: true,
        description: "ID de la notification à supprimer",
        schema: new OA\Schema(type: "integer", example: 1)
    )]
    #[OA\Response(
        response: 204,
        description: "Notification supprimé avec succès"
    )]
    #[OA\Response(
        response: 404,
        description: "Notification introuvable",
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: "message", type: "string", example: "Notification introuvable")
            ]
        )
    )]
    #[OA\Tag(name: "Systeme de notifications (Utilisateur connecté)")]
    public function delete(notification $notification): JsonResponse
    {
        $this->entityManager->remove($notification);
        $this->entityManager->flush();
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }
}
