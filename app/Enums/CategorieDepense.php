<?php

namespace App\Enums;

enum CategorieDepense: string
{
    case Alimentaire = 'alimentaire';
    case Boissons = 'boissons';
    case Hygiene = 'hygiène';
    case Entretien = 'entretien';
    case Autre = 'autre';
}
