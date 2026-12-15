<?php

define('PLUGIN_STATUSCLIENTES_VERSION', '1.0.1');

function plugin_init_statusclientes()
{
    global $PLUGIN_HOOKS;
    $PLUGIN_HOOKS['csrf_compliant']['statusclientes'] = true;

    if (!Plugin::isPluginActive('statusclientes')) {
        return;
    }
    require_once __DIR__ . '/inc/acesso.php';
    if (statusclientes_autorizado()) {
        $PLUGIN_HOOKS['menu_toadd']['statusclientes'] = ['helpdesk' => 'PluginStatusclientesMenu'];
    }
}

function plugin_version_statusclientes()
{
    return [
        'name'         => 'Status dos Clientes',
        'version'      => PLUGIN_STATUSCLIENTES_VERSION,
        'author'       => 'Rodrigo Mayer',
        'license'      => 'GPLv2+',
        'homepage'     => '',
        'requirements' => [
            'glpi' => ['min' => '10.0.0', 'max' => '10.0.99'],
        ],
    ];
}

function plugin_statusclientes_check_prerequisites()
{
    if (!function_exists('curl_init')) {
        echo 'O plugin Status dos Clientes precisa da extensão PHP curl (apt install php-curl).';
        return false;
    }
    return true;
}

function plugin_statusclientes_check_config($verbose = false)
{
    return true;
}
