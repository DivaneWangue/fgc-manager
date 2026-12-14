<?php

namespace App\Activity\Service;

use App\Activity\Dto\SessionInput;
use App\Activity\Entity\Activity;
use App\Activity\Entity\Attendance;
use App\Activity\Entity\Session;
use App\Activity\Repository\AttendanceRepository;
use App\Beneficiary\Dto\BeneficiaryInput;
use App\Beneficiary\Entity\Beneficiary;
use App\Beneficiary\Service\BeneficiaryRegistry;
use App\Identity\Entity\User;
use App\Shared\Exception\BusinessRuleException;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Saisie des sessions de terrain et des présences (§ 4.2).
 */
final readonly class SessionService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private BeneficiaryRegistry $registry,
        private AttendanceRepository $attendances,
    ) {
    }

    public function create(Activity $activity, SessionInput $input, User $user, ?string $clientId = null): Session
    {
        $session = new Session($activity, new \DateTimeImmutable((string) $input->date), (string) $input->location);
        $session->setRecordedBy($user);
        $session->setClientId($clientId);
        $session->setRegion($activity->getProject()->getRegion());
        $this->apply($session, $input);

        $this->entityManager->persist($session);
        $this->addAttendees($session, $input->beneficiaryIds, $input->beneficiaries, $user);

        return $session;
    }

    public function apply(Session $session, SessionInput $input): void
    {
        if (null !== $input->date) {
            $session->setDate(new \DateTimeImmutable($input->date));
        }
        if (null !== $input->location) {
            $session->setLocation($input->location);
        }
        if (null !== $input->theme) {
            $session->setTheme($input->theme ?: null);
        }
        if (null !== $input->participantsCount) {
            $session->setParticipantsCount($input->participantsCount);
        }
        if (null !== $input->region) {
            $session->setRegion($input->region ?: null);
        }
        if (null !== $input->medium) {
            $session->setMedium($input->medium ?: null);
        }
        if (null !== $input->latitude && null !== $input->longitude) {
            $session->setCoordinates((string) $input->latitude, (string) $input->longitude);
        }
    }

    /**
     * Ajoute des présents : bénéficiaires existants (par identifiant) ou nouveaux
     * (dédoublonnés). Une personne déjà présente à la session n'est pas ajoutée deux fois.
     *
     * @param list<int>              $beneficiaryIds
     * @param list<BeneficiaryInput> $newBeneficiaries
     *
     * @return array{added: int, duplicates: int}
     */
    public function addAttendees(Session $session, array $beneficiaryIds, array $newBeneficiaries, User $user): array
    {
        $people = [];
        foreach (array_unique($beneficiaryIds) as $id) {
            $people[] = $this->entityManager->find(Beneficiary::class, $id)
                ?? throw new BusinessRuleException('error.reference_not_found', ['%field%' => 'beneficiaryIds', '%id%' => $id]);
        }

        $duplicates = 0;
        foreach ($newBeneficiaries as $input) {
            $result = $this->registry->findOrCreate($input, $user);
            $people[] = $result['beneficiary'];
            $duplicates += (int) $result['duplicate'];
        }

        $already = $session->getId() ? $this->attendances->findBy(['session' => $session]) : [];
        $present = [];
        foreach ($already as $attendance) {
            $present[spl_object_id($attendance->getBeneficiary())] = true;
        }

        $added = 0;
        foreach ($people as $beneficiary) {
            if (isset($present[spl_object_id($beneficiary)])) {
                continue;
            }
            $present[spl_object_id($beneficiary)] = true;
            $this->entityManager->persist(new Attendance($session, $beneficiary));
            ++$added;
        }

        // Le nombre de participants déclaré ne peut pas être inférieur au nombre de présents listés
        $session->setParticipantsCount(max($session->getParticipantsCount(), \count($present)));

        return ['added' => $added, 'duplicates' => $duplicates];
    }

    public function removeAttendee(Session $session, Beneficiary $beneficiary): void
    {
        $attendance = $this->attendances->findOneBy(['session' => $session, 'beneficiary' => $beneficiary]);
        if ($attendance) {
            $this->entityManager->remove($attendance);
        }
    }
}
