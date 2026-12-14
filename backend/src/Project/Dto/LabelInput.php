<?php

namespace App\Project\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class LabelInput
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 200)]
        public string $label = '',
    ) {
    }
}
