<?php

$deployment = base_path('bootstrap/branding-deploy.php');
$deployment = is_file($deployment) ? require $deployment : [];

return ['company_name' => $deployment['company_name'] ?? ''];
