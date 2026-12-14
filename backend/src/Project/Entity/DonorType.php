<?php

namespace App\Project\Entity;

enum DonorType: string
{
    case Institution = 'institution';
    case Ngo = 'ngo';
    case Private = 'private';
}
