<?php

namespace App\Beneficiary\Controller;

use App\Beneficiary\Dto\BeneficiaryInput;
use App\Beneficiary\Dto\BeneficiaryView;
use App\Beneficiary\Entity\Beneficiary;
use App\Beneficiary\Repository\BeneficiaryRepository;
use App\Beneficiary\Security\BeneficiaryVoter;
use App\Beneficiary\Service\BeneficiaryRegistry;
use App\Beneficiary\Service\ReachStatistics;
use App\Shared\Http\ApiController;
use App\Shared\Http\Paginator;
use App\Shared\Http\Period;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/v1/beneficiaries', name: 'api_beneficiaries_')]
final class BeneficiaryController extends ApiController
{
    public function __construct(
        private readonly BeneficiaryRepository $beneficiaries,
        private readonly BeneficiaryRegistry $registry,
    ) {
    }

    /** Recherche par nom ou téléphone, pour retrouver une personne déjà enregistrée. */
    #[Route('', name: 'list', methods: ['GET'])]
    #[IsGranted(BeneficiaryVoter::ACCESS)]
    public function list(Request $request): JsonResponse
    {
        return $this->json(Paginator::paginate(
            $this->beneficiaries->searchQuery($request->query->getString('search') ?: null, $request->query->getString('region') ?: null),
            $request,
            BeneficiaryView::from(...),
        ));
    }

    /**
     * Enregistre un bénéficiaire. S'il existe déjà (même nom et même téléphone ou
     * village), la fiche existante est renvoyée avec « duplicate: true » (code 200).
     */
    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted(BeneficiaryVoter::ACCESS)]
    public function create(#[MapRequestPayload(validationGroups: ['Default', 'create'])] BeneficiaryInput $input): JsonResponse
    {
        $result = $this->registry->findOrCreate($input, $this->currentUser());
        $this->entityManager->flush();

        return $this->json(
            BeneficiaryView::from($result['beneficiary']) + ['duplicate' => $result['duplicate']],
            $result['duplicate'] ? 200 : 201,
        );
    }

    /**
     * Personnes touchées sur une période, sans double comptage : ?from, ?to,
     * ?projectId, ?region. Accessible à tous les rôles (données agrégées).
     */
    #[Route('/stats', name: 'stats', methods: ['GET'])]
    public function stats(Request $request, ReachStatistics $statistics): JsonResponse
    {
        $projectId = $request->query->getInt('projectId');

        return $this->json($statistics->compute($this->currentUser(), Period::fromRequest($request), [
            'projectIds' => $projectId ? [$projectId] : [],
            'region' => $request->query->getString('region') ?: null,
        ]));
    }

    #[Route('/{id<\d+>}', name: 'show', methods: ['GET'])]
    #[IsGranted(BeneficiaryVoter::ACCESS)]
    public function show(Beneficiary $beneficiary): JsonResponse
    {
        return $this->json(BeneficiaryView::from($beneficiary));
    }

    #[Route('/{id<\d+>}', name: 'update', methods: ['PATCH'])]
    #[IsGranted(BeneficiaryVoter::ACCESS)]
    public function update(Beneficiary $beneficiary, #[MapRequestPayload] BeneficiaryInput $input): JsonResponse
    {
        $this->registry->apply($beneficiary, $input);
        $this->entityManager->flush();

        return $this->json(BeneficiaryView::from($beneficiary));
    }
}
