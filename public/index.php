<?php

declare(strict_types=1);

use SagePilot\Core\App;
use SagePilot\Core\Config;
use SagePilot\Core\Request;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = new App(App::conteneur(Config::depuisEnvironnement()));
$app->traiter(Request::depuisGlobales())->envoyer();
