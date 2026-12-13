<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
http_response_code(410);
echo json_encode(['error' => 'La Ruta de recompensas se abre desde el cliente de Hitty.'], JSON_UNESCAPED_UNICODE);
