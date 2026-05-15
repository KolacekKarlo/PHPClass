<?php
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\StudentiControllers;
use App\Controllers\KorisniciController;

return function (Router $router): void {
    $router->get('/api/info', function ($req, $res) {
        $ime     = $req->query('ime', 'Ime');
        $prezime = $req->query('prezime', 'Prezime');
        $res->json([
            'ime'   => $ime . ' ' . $prezime,
            'datum' => date('Y-m-d'),
        ]);
    });
    


    $c = new StudentiControllers();
    $k = new KorisniciController();
    $router->get('/api/studenti', [$c, 'index']);
    $router->post('/api/studenti', [$c, 'store']);
    $router->post('/api/register', [$k, 'register']);
    $router->post('/api/login', [$k, 'login']);
    $router->put('/api/studenti', [$c, 'update']);

};
