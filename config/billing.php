<?php
// El generador prepara este archivo fuera de public para cada instalación.
$deployment = base_path('bootstrap/billing-deploy.php');
$deployment = is_file($deployment) ? require $deployment : [];
return [
 'central_enabled' => $deployment['central_enabled'] ?? env('BILLING_CENTRAL_ENABLED', false),
 'client_enabled' => $deployment['client_enabled'] ?? env('BILLING_CLIENT_ENABLED', false),
 'marel_token_hash' => $deployment['marel_token_hash'] ?? env('BILLING_MAREL_TOKEN_HASH', ''),
 'central_url' => $deployment['central_url'] ?? env('BILLING_CENTRAL_URL', ''),
 'client_token' => $deployment['client_token'] ?? env('BILLING_CLIENT_TOKEN', ''),
];
