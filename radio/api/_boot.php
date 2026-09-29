<?php
// Bootstrap comum da API do rádio (independente do sistema principal)
require_once __DIR__ . '/../_app/classes/Http.php';
$RADIO = \Radio\Http::boot();
