<?php

namespace App\Activity\Dto;

use App\Activity\Entity\Activity;
use App\Activity\Entity\Session;
use App\Identity\Dto\UserView;
use App\Project\Dto\ProjectView;

final class ActivityView
{
    /** @return array<string, mixed> */
    public static function from(Activity $activity): array
    {
        return [
            'id' => $activity->getId(),
            'project' => ProjectView::summary($activity->getProject()),
            'title' => $activity->getTitle(),
            'description' => $activity->getDescription(),
            'plannedStartDate' => $activity->getPlannedStartDate()?->format('Y-m-d'),
            'plannedEndDate' => $activity->getPlannedEndDate()?->format('Y-m-d'),
            'actualStartDate' => $activity->getActualStartDate()?->format('Y-m-d'),
            'actualEndDate' => $activity->getActualEndDate()?->format('Y-m-d'),
            'status' => $activity->getStatus()->value,
            'responsible' => UserView::summary($activity->getResponsible()),
            'allocatedBudget' => $activity->getAllocatedBudget(),
            'progress' => $activity->getProgress(),
            'updatedAt' => $activity->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }

    /** @return array<string, mixed> */
    public static function session(Session $session, ?int $attendees = null): array
    {
        $activity = $session->getActivity();

        return [
            'id' => $session->getId(),
            'clientId' => $session->getClientId(),
            'activity' => ['id' => $activity->getId(), 'title' => $activity->getTitle()],
            'project' => ProjectView::summary($activity->getProject()),
            'date' => $session->getDate()->format('Y-m-d'),
            'location' => $session->getLocation(),
            'theme' => $session->getTheme(),
            'participantsCount' => $session->getParticipantsCount(),
            'attendeesCount' => $attendees,
            'region' => $session->getRegion(),
            'medium' => $session->getMedium(),
            'latitude' => $session->getLatitude(),
            'longitude' => $session->getLongitude(),
            'recordedBy' => UserView::summary($session->getRecordedBy()),
            'updatedAt' => $session->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }
}
