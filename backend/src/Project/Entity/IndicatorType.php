<?php

namespace App\Project\Entity;

enum IndicatorType: string
{
    case Environmental = 'environmental';
    case Social = 'social';
    case Financial = 'financial';
}
