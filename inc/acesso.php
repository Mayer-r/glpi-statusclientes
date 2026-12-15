<?php

if (!defined('GLPI_ROOT')) {
    die('Acesso direto não permitido');
}

function statusclientes_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = include __DIR__ . '/../config.php';
    }
    return $cfg;
}

function statusclientes_autorizado(): bool
{
    if (!Session::getLoginUserID()) {
        return false;
    }
    if (Session::getCurrentInterface() !== 'central') {
        return false;
    }
    $nomePerfil = (string)($_SESSION['glpiactiveprofile']['name'] ?? '');
    $normalizado = strtolower(preg_replace('/[^a-z]/i', '', $nomePerfil));
    if (str_contains($normalizado, 'selfservice')) {
        return false;
    }
    $bloqueados = array_map('intval', statusclientes_config()['perfis_bloqueados'] ?? []);
    if (in_array((int)($_SESSION['glpiactiveprofile']['id'] ?? 0), $bloqueados, true)) {
        return false;
    }
    if (!Session::haveRight('ticket', Ticket::READALL)) {
        return false;
    }
    $permitidos = array_map('intval', statusclientes_config()['perfis_permitidos'] ?? []);
    if (!empty($permitidos)) {
        $perfil = (int)($_SESSION['glpiactiveprofile']['id'] ?? 0);
        if (!in_array($perfil, $permitidos, true)) {
            return false;
        }
    }
    return true;
}
