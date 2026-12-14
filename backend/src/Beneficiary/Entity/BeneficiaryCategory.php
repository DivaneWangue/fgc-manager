<?php

namespace App\Beneficiary\Entity;

enum BeneficiaryCategory: string
{
    case Woman = 'woman';
    case Youth = 'youth';
    case Farmer = 'farmer';
    case Other = 'other';
}
