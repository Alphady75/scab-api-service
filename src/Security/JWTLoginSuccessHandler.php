<?php

namespace App\Security;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class JWTLoginSuccessHandler implements EventSubscriberInterface
{


    public static function getSubscribedEvents(): array
    {
        return [
            'lexik_jwt_authentication.on_authentication_success' => 'onAuthenticationSuccess',
        ];
    }

    public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
    {

        $data = $event->getData();
        /** @var User */
        $user = $event->getUser();

        if (!$user instanceof UserInterface) {
            return;
        }

        // Transformation des permissions
        $permissions = array_map(function ($permission) {
            return [
                'module' => $permission->getModule()?->getName(), // ou ->getId() selon ton besoin
                'module_code' => $permission->getModule()?->getCode(), // ou ->getId() selon ton besoin
                'canShow' => $permission->isCanShow(),
                'canAdd' => $permission->isCanAdd(),
                'canEdit' => $permission->isCanEdit(),
                'canDelete' => $permission->isCanDelete(),
                'isActif' => $permission->isActif()
            ];
        }, $user->getPermissions()->toArray());

        $data['user'] = [
            'id' => $user->getId(),
            'nom' => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'username' => $user->getUsername(),
            'email' => $user->getEmail(),
            'telephone' => $user->getTelephone(),
            'statut' => $user->getStatut(),
            'role_id' => $user->getRole()?->getId(),
            'role_code' => $user->getRole() ? str_replace('ROLE_', '', $user->getRole()->getCode()) : null,
            'groupe_id' => $user->getGroupe()?->getId(),
            'service_id' => method_exists($user, 'getService') ? $user->getService()?->getId() : null,
            'departement_id' => method_exists($user, 'getDepartement') ? $user->getDepartement()?->getId() : null,
            'permissions' => $permissions,
            'is_admin_system' => $user->isAdminSystem()
        ];

        $event->setData($data);
    }
}
