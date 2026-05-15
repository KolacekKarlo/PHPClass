<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\HomeController;

return function (Router $router): void {
  $c = new HomeController();

  $router->get('/',         [$c, 'index']);
  $router->get('/health',   [$c, 'health']);
  $router->get('/db-check', [$c, 'dbCheck']);
};

// Demo rute — za analizu statusnih kodova i Content-Type headera (Lab 1, Z5)
$router->get('/demo/html', function ($req, $res) {
  $res->html('<h1>Demo HTML odgovor</h1><p>Content-Type: text/html</p>');
});
$router->get('/demo/status', function ($req, $res) {
  $res->json(['created' => true], 201);
});
$router->get('/demo/error', function ($req, $res) {
  $res->json(['error' => 'Simulirana serverska greška'], 500);
});
$router->get('/moja-ruta', function ($req, $res) {
    $pozdrav = $req->query('pozdrav', '');
    $html = '<h1>Ime Prezime</h1>';
    if ($pozdrav !== '') {
        $html .= '<p>' . htmlspecialchars($pozdrav, ENT_QUOTES) . '</p>';
    }
    $res->html($html);
});

