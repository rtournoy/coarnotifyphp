<?php

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;
use coarnotify\server\COARNotifyServer;
use Tests\server\COARNotifyServiceTestImpl;
use coarnotify\exceptions\COARNotifyServerError;
use coarnotify\server\COARNotifyReceipt;

require __DIR__ . '/../../vendor/autoload.php';
$settingsData = require __DIR__ . '/settings.php';
$localData = file_exists(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];

$validateIncoming = true;
if (isset($settingsData['settings']['validate_incoming'])) {
    $validateIncoming = $settingsData['settings']['validate_incoming'];
}
if (isset($localData['overrides']['validate_incoming'])) {
    $validateIncoming = $localData['overrides']['validate_incoming'];
}

require __DIR__ . '/COARNotifyServiceTestImpl.php';
require __DIR__ . '/../../src/server/COARNotifyServer.php';
require __DIR__ . '/../../src/server/COARNotifyServerError.php';

$app = AppFactory::create();

$app->addErrorMiddleware(true, true, true);
$app->addBodyParsingMiddleware();

$app->post('/inbox', function (Request $request, Response $response) use ($validateIncoming) {
    $notification = $request->getParsedBody();
    $server = new COARNotifyServer(new COARNotifyServiceTestImpl());

    try {
        $result = $server->receive($notification, $validateIncoming);
    } catch (COARNotifyServerError $e) {
        $response->getBody()->write($e->getMessage());
        return $response->withStatus($e->getStatus());
    }

    $response = $response->withStatus($result->getStatus());
    if ($result->getStatus() == COARNotifyReceipt::CREATED) {
        $response = $response->withHeader('Location', $result->getLocation());
    }
    return $response;
});

$app->run();
