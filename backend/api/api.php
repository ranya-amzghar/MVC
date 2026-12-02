<?php

require_once dirname(__DIR__) . '/router/Router.php';
require_once dirname(__DIR__) . '/controllers/SectionController.php';

$router = new Router();

// Déclaration des routes de l'API
$router->get('/sections', [SectionController::class, 'index']);
$router->post('/sections', [SectionController::class, 'store']);

// Dispatch de la requête HTTP vers le contrôleur et la méthode correspondants
$router->dispatch();
