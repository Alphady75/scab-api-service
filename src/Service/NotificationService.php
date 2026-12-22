<?php

namespace App\Service;

use App\Entity\Demande;
use App\Entity\Engagement;
use App\Entity\Notification;
use App\Entity\Step;
use App\Entity\User;
use App\Enum\NotificationType;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
	public function __construct(
		private EntityManagerInterface $em
	) {
	}

	public function notify(
		User $user,
		string $name,
		string $message,
		Step $step,
		?NotificationType $type = NotificationType::DEMANDE,
		?Demande $demande = null,
		?Engagement $engagement = null,
	): void {

		$notification = new Notification();
		$notification->setUser($user);
		$notification->setName($name);
		$notification->setMessage($message);
		$notification->setType($type);
		$notification->setIsRead(false);
		$notification->setDemande($demande);
		$notification->setEngagement($engagement);
		$notification->setStep($step);
		$this->em->persist($notification);
		$this->em->flush();
	}
}
