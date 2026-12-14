<?php

namespace App\DataFixtures;

use App\Activity\Entity\Activity;
use App\Activity\Entity\ActivityStatus;
use App\Activity\Entity\Attendance;
use App\Activity\Entity\Session;
use App\Agr\Entity\AgrProduct;
use App\Agr\Entity\Production;
use App\Agr\Entity\Sale;
use App\Agr\Entity\Stock;
use App\Beneficiary\Entity\AgeRange;
use App\Beneficiary\Entity\Beneficiary;
use App\Beneficiary\Entity\BeneficiaryCategory;
use App\Beneficiary\Entity\Gender;
use App\Finance\Entity\BudgetLine;
use App\Finance\Entity\Expense;
use App\Finance\Entity\Revenue;
use App\Finance\Entity\RevenueType;
use App\Identity\Entity\Role;
use App\Identity\Entity\User;
use App\Project\Entity\Donor;
use App\Project\Entity\DonorType;
use App\Project\Entity\Indicator;
use App\Project\Entity\IndicatorType;
use App\Project\Entity\Project;
use App\Project\Entity\ProjectStatus;
use App\Project\Entity\StrategicAxis;
use App\Shared\Attachment\Entity\Attachment;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration, reprises de la maquette du frontend.
 * Chargement : php bin/console doctrine:fixtures:load
 * Tous les comptes ont le mot de passe « FgcDemo2026! ».
 */
final class AppFixtures extends Fixture
{
    public const string PASSWORD = 'FgcDemo2026!';

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $users = [];
        foreach ([
            ['admin', 'Marie-Claire', 'Tchoumi', 'mc.tchoumi@family-green.org', Role::Admin, 'Yaoundé'],
            ['pm', 'Jean-Pierre', 'Ndom', 'jp.ndom@family-green.org', Role::ProjectManager, 'Centre'],
            ['field', 'Estelle', 'Manka', 'e.manka@family-green.org', Role::FieldAgent, 'Ouest'],
            ['finance', 'Armand', 'Fopa', 'a.fopa@family-green.org', Role::Accountant, 'Yaoundé'],
            ['field2', 'Hervé', 'Ngu', 'h.ngu@family-green.org', Role::FieldAgent, 'Littoral'],
            ['donor', 'Aïcha', 'Mvondo', 'a.mvondo@gcf.example', Role::Donor, null],
        ] as [$key, $first, $last, $email, $role, $region]) {
            $user = new User($first, $last, $email, $role);
            $user->setPassword($this->hasher->hashPassword($user, self::PASSWORD));
            $user->setRegion($region);
            $manager->persist($user);
            $users[$key] = $user;
        }

        // Libellés provisoires : à remplacer par les six axes du cahier des charges initial
        $axes = [];
        foreach (['Reboisement et restauration des écosystèmes', 'Agroécologie et sécurité alimentaire', 'Économie circulaire et gestion des déchets', 'Éducation et sensibilisation environnementale', 'Entrepreneuriat vert et AGR', 'Climat et énergies durables'] as $label) {
            $manager->persist($axes[] = new StrategicAxis($label));
        }

        $donors = [];
        foreach ([
            ['Green Climate Fund', DonorType::Institution, 'International', 'Aïcha Mvondo', 'a.mvondo@gcf.example'],
            ['Union Européenne', DonorType::Institution, 'Belgique', 'Marc Nguema', 'm.nguema@eu.example'],
            ['Fondation Nsia', DonorType::Private, "Côte d'Ivoire", 'Sandrine Talla', 's.talla@nsia.example'],
            ['Réseau Terre', DonorType::Ngo, 'Cameroun', 'Pauline Ewane', 'p.ewane@terre.example'],
        ] as [$name, $type, $country, $contact, $email]) {
            $donor = new Donor($name, $type);
            $donor->setCountry($country);
            $donor->setContactName($contact);
            $donor->setEmail($email);
            $manager->persist($donor);
            $donors[] = $donor;
        }
        $donors[0]->setUser($users['donor']);

        $projects = [];
        foreach ([
            ['FGC-2026-001', 'Restauration des forêts communautaires', 'Centre', '28500000', '2026-01-15', '2026-11-30', ProjectStatus::InProgress, 0, 0],
            ['FGC-2026-002', 'Agroécologie et sécurité alimentaire', 'Ouest', '16200000', '2026-02-01', '2026-09-15', ProjectStatus::InProgress, 2, 1],
            ['FGC-2026-003', 'Économie circulaire des jeunes', 'Littoral', '9800000', '2026-03-01', '2027-02-28', ProjectStatus::InProgress, 1, 2],
            ['FGC-2026-004', 'Sensibilisation climat et déchets', 'Nord-Ouest', '7400000', '2025-09-01', '2026-03-20', ProjectStatus::Completed, 3, 3],
        ] as [$code, $title, $region, $budget, $start, $end, $status, $donorIndex, $axisIndex]) {
            $project = new Project($code, $title, new \DateTimeImmutable($start), new \DateTimeImmutable($end));
            $project->setRegion($region);
            $project->setTotalBudget($budget);
            $project->setStatus($status);
            $project->setDonor($donors[$donorIndex]);
            $project->setStrategicAxis($axes[$axisIndex]);
            $project->setManager($users['pm']);
            $project->setDescription('Projet de démonstration.');
            $manager->persist($project);
            $projects[] = $project;
        }

        // Budget, activités, sessions et dépenses du premier projet
        $forest = $projects[0];
        $lines = [];
        foreach (['Équipement' => '9000000', 'Transport' => '4500000', 'Formation' => '6000000', 'Personnel' => '8000000'] as $category => $amount) {
            $manager->persist($lines[$category] = new BudgetLine($forest, $category, $amount));
        }

        $nursery = new Activity($forest, 'Pépinière communautaire');
        $nursery->setResponsible($users['field']);
        $nursery->setStatus(ActivityStatus::InProgress);
        $nursery->setPlannedDates(new \DateTimeImmutable('2026-02-01'), new \DateTimeImmutable('2026-08-31'));
        $nursery->setProgress(65);
        $manager->persist($nursery);

        $planting = new Activity($forest, 'Campagne de plantation « Une école, un arbre »');
        $planting->setResponsible($users['field2']);
        $planting->setStatus(ActivityStatus::Planned);
        $planting->setPlannedDates(new \DateTimeImmutable('2026-06-01'), new \DateTimeImmutable('2026-10-31'));
        $manager->persist($planting);

        $session = new Session($nursery, new \DateTimeImmutable('2026-06-17'), 'Mbankomo');
        $session->setTheme('Techniques de pépinière');
        $session->setRegion('Centre');
        $session->setParticipantsCount(42);
        $session->setRecordedBy($users['field']);
        $manager->persist($session);

        foreach ([
            ['Ngono', 'Brigitte', Gender::Female, AgeRange::From36To60, 'Mbankomo', '699112233', BeneficiaryCategory::Farmer],
            ['Atangana', 'Paul', Gender::Male, AgeRange::From18To35, 'Mbankomo', '677445566', BeneficiaryCategory::Youth],
            ['Essomba', 'Clarisse', Gender::Female, AgeRange::From18To35, 'Nkolafamba', null, BeneficiaryCategory::Woman],
        ] as [$last, $first, $gender, $age, $village, $phone, $category]) {
            $beneficiary = new Beneficiary($last, $first);
            $beneficiary->setGender($gender);
            $beneficiary->setAgeRange($age);
            $beneficiary->setRegion('Centre');
            $beneficiary->setVillage($village);
            $beneficiary->setPhone($phone);
            $beneficiary->setCategory($category);
            $manager->persist($beneficiary);
            $manager->persist(new Attendance($session, $beneficiary));
        }

        $manager->persist($indicator = new Indicator($forest, IndicatorType::Environmental, 'Hectares reboisés', 'ha'));
        $indicator->setTargetValue('180.00');
        $indicator->setAchievedValue('128.60');
        $indicator->setPeriod('2026');

        $manager->flush();

        foreach ([
            ['Plants et matériel de pépinière', 'Équipement', '1250000', '2026-06-16', 'validated'],
            ['Transport équipe terrain', 'Transport', '380000', '2026-06-12', 'submitted'],
            ['Kit de formation agroécologique', 'Formation', '640000', '2026-06-08', 'validated'],
        ] as [$label, $category, $amount, $date, $status]) {
            $expense = new Expense($forest, $lines[$category], $label, $amount, new \DateTimeImmutable($date), $users['pm']);
            $manager->persist($expense);
            $manager->flush();

            $receipt = new Attachment('expense', (int) $expense->getId(), 'facture.pdf', 'application/pdf', 0, 'demo/facture-'.$expense->getId().'.pdf', $users['pm']);
            $manager->persist($receipt);
            $expense->setReceipt($receipt);
            $expense->markSubmitted();
            $expense->setStatus($status);
            if ('validated' === $status) {
                $expense->recordDecision($users['finance']);
            }
        }

        $manager->persist(new Revenue($forest, '8500000', 'Tranche 2 — Green Climate Fund', new \DateTimeImmutable('2026-06-14'), RevenueType::Funding, $users['finance']));

        // AGR – BioFerNa
        foreach ([
            ['BioFerNa liquide', 'L', '2500', 'Biofertilisant', '100', '420'],
            ['BioFerNa granulé', 'kg', '1800', 'Biofertilisant', '80', '185'],
            ['Compost enrichi', 'sacs', '3500', 'Amendement', '75', '68'],
        ] as [$name, $unit, $price, $category, $threshold, $quantity]) {
            $product = new AgrProduct($name, $unit, $price);
            $product->setCategory($category);
            $stock = new Stock($product, $threshold);
            $stock->setQuantity($quantity);
            $manager->persist($product);
        }
        $manager->flush();

        $liquid = $manager->getRepository(AgrProduct::class)->findOneBy(['name' => 'BioFerNa liquide']);
        $production = new Production($liquid, new \DateTimeImmutable('2026-06-05'), '200.00', 'Mbankomo', $users['field']);
        $production->setProductionCost('180000.00');
        $manager->persist($production);
        $manager->persist(new Sale($liquid, '98.00', '2500.00', new \DateTimeImmutable('2026-06-10'), 'Coopérative Mbankomo', 'Centre', $users['pm']));

        $manager->flush();
    }
}
