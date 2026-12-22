<?php

namespace App\Service;

use App\Entity\Demande;
use App\Entity\Engagement;
use App\Entity\Step;
use App\Entity\User;
use App\Entity\Validation;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;

class MailerService
{

	private string $appEmail;
	private string $appName;

	public function __construct(private MailerInterface $mailer)
	{
		$this->appEmail = $_ENV['APP_EMAIL'];
		$this->appName = $_ENV['APP_NAME'];
	}

	public function sendMail(
		?string $objet,
		User $user,
		?string $sujet,
		?string $message
	) {

		$template = 'mails/_message.html.twig';
		$email = (new TemplatedEmail())
			->from(new Address($this->appEmail, $this->appName))
			->to($this->appEmail)
			->subject($objet . $this->appName)
			->htmlTemplate($template)
			->context([
				'user' => $user,
				'sujet' => $sujet,
				'message' => $message
			]);
		return $this->mailer->send($email);
	}

	public function sendSuiviDemandeStatut(
		?string $objet,
		Demande $demande,
		Step $step,
		Validation $validation,
		?string $destinataire
	) {

		$template = 'mails/demandes/_suivi_statut.html.twig';
		$email = (new TemplatedEmail())
			->from(new Address($this->appEmail, $this->appName))
			->to($destinataire)
			->subject($objet . $this->appName)
			->htmlTemplate($template)
			->context([
				'demande' => $demande,
				'step' => $step,
				'validation' => $validation,
			]);
		return $this->mailer->send($email);
	}

	public function sendDemandeToValidateur(
		?string $objet,
		Demande $demande,
		User $validateur
	) {

		$template = 'mails/demandes/_validateur.html.twig';
		$email = (new TemplatedEmail())
			->from(new Address($this->appEmail, $this->appName))
			->to($validateur->getEmail())
			->subject($objet . $this->appName)
			->htmlTemplate($template)
			->context([
				'demande' => $demande,
				'user' => $validateur,
			]);
		return $this->mailer->send($email);
	}

	/**
	 * Engagement suivi
	 * @param mixed $objet
	 * @param Engagement $engagement
	 * @param Validation $validation
	 * @param mixed $destinataire
	 */
	public function sendSuiviEngagementStatut(
		?string $objet,
		Engagement $engagement,
		Validation $validation,
		?string $destinataire
	) {

		$template = 'mails/engagements/_suivi_statut.html.twig';
		$email = (new TemplatedEmail())
			->from(new Address($this->appEmail, $this->appName))
			->to($destinataire)
			->subject($objet . $this->appName)
			->htmlTemplate($template)
			->context([
				'engagement' => $engagement,
				'validation' => $validation,
			]);
		return $this->mailer->send($email);
	}

	/**
	 * Send engagement to validateur
	 * @param mixed $objet
	 * @param Engagement $engagement
	 * @param User $validateur
	 */
	public function sendEngagementToValidateur(
		?string $objet,
		Engagement $engagement,
		User $validateur
	) {

		$template = 'mails/engagements/_validateur.html.twig';
		$email = (new TemplatedEmail())
			->from(new Address($this->appEmail, $this->appName))
			->to($validateur->getEmail())
			->subject($objet . $this->appName)
			->htmlTemplate($template)
			->context([
				'engagement' => $engagement,
				'user' => $validateur,
			]);
		return $this->mailer->send($email);
	}
}
