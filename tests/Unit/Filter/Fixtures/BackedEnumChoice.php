<?php

declare(strict_types=1);

namespace EasyCorp\Bundle\EasyAdminBundle\Tests\Unit\Filter\Fixtures;

enum BackedEnumChoice: string
{
    case Draft = 'draft';
    case Published = 'published';
}
