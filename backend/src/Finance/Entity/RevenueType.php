<?php

namespace App\Finance\Entity;

enum RevenueType: string
{
    case Funding = 'funding';
    case AgrSale = 'agr_sale';
    case Other = 'other';
}
