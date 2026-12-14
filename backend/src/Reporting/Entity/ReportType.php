<?php

namespace App\Reporting\Entity;

enum ReportType: string
{
    case Activity = 'activity';
    case Financial = 'financial';
    case Consolidated = 'consolidated';
}
