<?php

declare(strict_types=1);

use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    // import EasyAdmin routes with pretty URLs enabled
    $routes->import('.', 'easyadmin.routes');
};
