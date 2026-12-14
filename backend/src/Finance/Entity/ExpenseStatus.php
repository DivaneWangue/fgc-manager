<?php

namespace App\Finance\Entity;

/**
 * États du workflow « expense » (config/packages/workflow.yaml).
 */
enum ExpenseStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Validated = 'validated';
    case Rejected = 'rejected';
}
