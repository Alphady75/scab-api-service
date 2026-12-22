<?php

namespace App\Service;

use App\Entity\Demande;
use App\Entity\Engagement;
use App\Entity\Step;
use App\Entity\User;
use App\Entity\Validation;
use App\Enum\EngagementStatut;
use App\Enum\NextStepEnum;
use App\Enum\NotificationType;
use App\Enum\StepEnum;
use App\Repository\ValidateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use JsonException;

class StepService
{
  public function __construct(
    private MailerService $mailer,
    private ValidateurRepository $validateurRepository,
    private NotificationService $notificationService,
    private EntityManagerInterface $entityManager
  ) {
  }

  /**
   * Create demande step en fonction des validateurs
   * @param Demande $demande
   * @param Engagement|null $engagement
   * @return void
   */
  public function createSteps(?Demande $demande = null, ?Engagement $engagement = null): void
  {
    $validateurs = $this->getValidateurs();

    foreach ($validateurs as $index => $validateur) {

      $code = $validateur->getCode();

      $step = new Step();
      $step->setCode($code);
      $step->setNiveau($index + 1);
      $step->setName($code);
      $step->setDescription(
        $validateur->getUser()?->getRole()?->getDescription()
      );
      $step->setValidateur($validateur);
      $step->setDemande($demande);
      $step->setEngagement($engagement);

      // Définition des statuts
      $step->setIsFinal($code === 'CC');
      $step->setIsCurrente($index === 0);

      // Liaison Demande
      if ($demande !== null) {
        $demande->addValidateur($validateur);
        $demande->addStep($step);

        // Première étape à traiter
        $demande->setCurrenteStep(
          StepEnum::DFC
        );
        $demande->setNextStep(
          NextStepEnum::CC
        );
      }

      // Liaison Engagement
      if ($engagement !== null) {
        $engagement->addValidateur($validateur);
        $engagement->addStep($step);

        // Première étape à traiter
        $engagement->setCurrenteStep(
          StepEnum::DFC
        );
        $engagement->setNextStep(
          NextStepEnum::CC
        );
      }

      $this->entityManager->persist($step);

      /**
       * Notification uniquement
       * pour le premier validateur courant
       */
      if (
        $step->isCurrente() &&
        $validateur->getUser()?->getEmail()
      ) {

        if ($code == "DFC") {
          if ($demande !== null) {
            $this->mailer->sendDemandeToValidateur(
              'Nouvelle demande en attente de votre validation ',
              $demande,
              $validateur->getUser()
            );

            # CREATE NOTIFICATION TO DATABASE POUR LE VALIDATEUR
            $this->notificationService->notify(
              $validateur->getUser(),
              "Demande",
              "Vous avez une demande en attente de votre validation",
              $step,
              NotificationType::DEMANDE,
              $demande,
              null
            );

            # SI LA TÂCHE EST DELEGUEE
            if (!empty($validateur->getDelegateTo())) {
              $this->mailer->sendDemandeToValidateur(
                "Nouvelle demande en attente de votre validation en l'absence de " . $validateur->getUser(),
                $demande,
                $validateur->getDelegateTo()
              );
              # CREATE NOTIFICATION TO DATABASE POUR LE DELEGUER DU VALIDATEUR
              $this->notificationService->notify(
                $validateur->getDelegateTo(),
                "Demande",
                "Nouvelle demande en attente de votre validation en l'absence de " . $validateur->getUser(),
                $step,
                NotificationType::DEMANDE,
                $demande,
                null
              );
            }
          }

          if ($engagement !== null) {
            $this->mailer->sendEngagementToValidateur(
              'Nouvel engagement en attente de votre validation ',
              $engagement,
              $validateur->getUser()
            );

            # CREATE NOTIFICATION TO DATABASE
            $this->notificationService->notify(
              $validateur->getUser(),
              "Service : " . $engagement->getService(),
              "Vous avez un engagement en attente de votre validation",
              $step,
              NotificationType::ENGAGEMENT,
              null,
              $engagement
            );

            # SI LA TÂCHE EST DELEGUEE
            if (!empty($validateur->getDelegateTo())) {
              $this->mailer->sendEngagementToValidateur(
                "Nouvel engagement en attente de votre validation en l'absence de " . $validateur->getUser(),
                $engagement,
                $validateur->getDelegateTo()
              );

              # CREATE NOTIFICATION TO DATABASE
              $this->notificationService->notify(
                $validateur->getDelegateTo(),
                "Service : " . $engagement->getService(),
                "Nouvel engagement en attente de votre validation en l'absence de " . $validateur->getUser(),
                $step,
                NotificationType::ENGAGEMENT,
                null,
                $engagement
              );
            }
          }
        }
      }
    }

    // Un seul flush à la fin = meilleures performances
    $this->entityManager->flush();
  }

  /**
   * ============================================
   * VALIDATION DEMANDE
   * ============================================
   */
  public function cycleValidations(
    Demande $demande,
    string $enumStatut,
    User $validateur,
    Step $step,
    ?string $description
  ): Validation {

    return $this->handleValidationWorkflow(
      entity: $demande,
      enumStatut: $enumStatut,
      validateur: $validateur,
      step: $step,
      description: $description,
      suiviCallback: function (Demande $demande, Validation $validation) use ($step) {

        $this->mailer->sendSuiviDemandeStatut(
          "Suivi du statut de la demande de la demande de " . $demande->getAuteur(),
          $demande,
          $step,
          $validation,
          $demande->getCreatedBy()->getEmail(),
        );

        # CREATE NOTIFICATION TO DATABASE POUR LE VALIDATEUR
        $this->notificationService->notify(
          $demande->getCreatedBy(),
          "Suivi du statut de la demande",
          "Mise à jour du statut de la demande de " . $demande->getAuteur(),
          $step,
          NotificationType::DEMANDE,
          $demande,
          null
        );
      },
      nextValidatorCallback: function (Demande $demande, User $nextUser) use ($step, $validateur) {

        $this->mailer->sendDemandeToValidateur(
          "Demande en attente de votre validation",
          $demande,
          $nextUser
        );

        # CREATE NOTIFICATION TO DATABASE POUR LE VALIDATEUR
        $this->notificationService->notify(
          $validateur,
          "Demande en attente de votre validation",
          "Vous avez une demande en attente de validation - " . $demande->getAuteur(),
          $step,
          NotificationType::DEMANDE,
          $demande,
          null
        );
      }
    );
  }


  /**
   * ============================================
   * VALIDATION ENGAGEMENT
   * ============================================
   */
  public function engCycleValidations(
    Engagement $engagement,
    string $enumStatut,
    User $validateur,
    Step $step,
    ?string $description
  ): Validation {

    return $this->handleValidationWorkflow(
      entity: $engagement,
      enumStatut: $enumStatut,
      validateur: $validateur,
      step: $step,
      description: $description,
      suiviCallback: function (Engagement $engagement, Validation $validation) use ($step) {
        $this->mailer->sendSuiviEngagementStatut(
          "Mise à jour du statut de l'engagement - " . $engagement->getService(),
          $engagement,
          $validation,
          $engagement->getCreatedBy()->getEmail(),
        );

        # CREATE NOTIFICATION TO DATABASE POUR L'AUTEUR DE L'ENGAGEMENT
        $this->notificationService->notify(
          $engagement->getCreatedBy(),
          "Suivi du statut de l'engagement",
          "Mise à jour du statut de l'engagement - " . $engagement->getService(),
          $step,
          NotificationType::ENGAGEMENT,
          null,
          $engagement,
        );
      },
      nextValidatorCallback: function (Engagement $engagement, User $nextUser) use ($step, $validateur) {

        $this->mailer->sendEngagementToValidateur(
          "Engagement en attente de votre validation ",
          $engagement,
          $nextUser
        );

        # CREATE NOTIFICATION TO DATABASE POUR L'AUTEUR DE L'ENGAGEMENT
        $this->notificationService->notify(
          $validateur,
          "Suivi du statut de l'engagement",
          "Engagement en attente de votre validation - " . $engagement->getService(),
          $step,
          NotificationType::ENGAGEMENT,
          null,
          $engagement,
        );
      }
    );
  }


  /**
   * ============================================
   * WORKFLOW COMMUN
   * ============================================
   */
  private function handleValidationWorkflow(
    mixed $entity,
    string $enumStatut,
    User $validateur,
    Step $step,
    ?string $description,
    callable $suiviCallback,
    callable $nextValidatorCallback
  ): Validation {

    /**
     * Vérification validateur autorisé
     */
    $isAllowed = false;

    foreach ($entity->getValidateurs() as $validator) {
      if ($validator->getUser()?->getId() === $validateur->getId()) {
        $isAllowed = true;
        break;
      } elseif ($validator->getDelegateTo()?->getId() === $validateur->getId()) {
        $isAllowed = true;
        break;
      }
    }

    if (!$isAllowed) {
      throw new JsonException(
        "Vous ne faites pas partie de la liste des validateurs "
      );
    }

    if ($step->isCompleted()) {
      throw new JsonException(
        "Vous ne pouvez plus valider cette étape, elle a déjà été complétée."
      );
    }

    /**
     * Vérification rôle
     */
    $userRoleCode = str_replace(
      'ROLE_',
      '',
      $validateur->getRole()->getCode()
    );

    $stepCode = $step->getCode();

    if ($stepCode !== $userRoleCode) {
      throw new JsonException(
        "Seul le rôle : $stepCode peut valider cette étape "
      );
    }

    /**
     * Etape suivante
     */
    $nextStep = NextStepEnum::getNextStep($userRoleCode);

    /**
     * Création validation
     */
    $validation = new Validation();

    $validation->setAuteur($validateur);
    $validation->setStep($step);
    $validation->setStatut(EngagementStatut::from($enumStatut));
    $validation->setDescription($description);

    $this->entityManager->persist($validation);

    /**
     * Mise à jour workflow
     */
    $entity->setCurrenteStep(StepEnum::from($stepCode));

    $entity->setNextStep($nextStep);
    $step->addValidation($validation);

    /**
     * Validation finale
     */
    if (
      $step->isFinal()
      && $validation->getStatut() === EngagementStatut::VALIDER
    ) {
      $entity->setStatut(EngagementStatut::VALIDER);
      $entity->setNextStep(NextStepEnum::DGA);

    } else {

      # Complete l'étape validée
      if ($validation->getStatut() === EngagementStatut::VALIDER) {
        $step->setIsCompleted(true);
      }

      # REJET DE LA DEMANDE OU ENGAGEMENT
      if ($validation->getStatut() === EngagementStatut::REJETER) {
        $entity->setStatut(EngagementStatut::REJETER);
      }

      /**
       * Mail prochain validateur
       */
      if ($nextStep !== null && !$entity->getValidateurs()->isEmpty()) {

        foreach ($entity->getValidateurs() as $nextValidateur) {

          $valUser = $nextValidateur->getUser();

          if (
            $valUser &&
            $valUser->getEmail()
          ) {

            $roleCode = str_replace(
              'ROLE_',
              '',
              $valUser->getRole()->getCode()
            );

            if ($roleCode === $nextStep->value) {

              $nextValidatorCallback(
                $entity,
                $valUser
              );

              break;
            }
          }
        }
      }
    }

    $this->entityManager->flush();

    /**
     * Mail suivi
     */
    $suiviCallback($entity, $validation);

    return $validation;
  }

  /**
   * Summary of getValidateurs
   * @throws Exception
   * @return \App\Entity\Validateur[]
   */
  public function getValidateurs()
  {
    $validateurs = $this->validateurRepository->findAll();
    $countVoteurs = count($validateurs);

    if ($countVoteurs < 4) {
      throw new Exception("Vous devez configurer tout les validateurs $countVoteurs pour l'instant");
    }
    return $validateurs;
  }
}
