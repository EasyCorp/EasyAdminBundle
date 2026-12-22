<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Field\Fixtures\ChoiceField;

enum IntegerStatus: int
{
    case Draft = 0;
    case Published = 1;
}
