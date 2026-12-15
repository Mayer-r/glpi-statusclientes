<?php

if (!defined('GLPI_ROOT')) {
    die('Acesso direto não permitido');
}

class PluginStatusclientesMenu extends CommonGLPI
{
    public static $rightname = 'ticket';

    public static function getTypeName($nb = 0)
    {
        return 'Status dos clientes';
    }

    public static function getMenuName()
    {
        return 'Status dos clientes';
    }

    public static function getIcon()
    {
        return 'ti ti-layout-grid';
    }

    public static function canView()
    {
        require_once __DIR__ . '/acesso.php';
        return statusclientes_autorizado();
    }

    public static function getMenuContent()
    {
        if (!static::canView()) {
            return false;
        }
        return [
            'title' => self::getMenuName(),
            'page'  => '/' . Plugin::getWebDir('statusclientes', false) . '/front/index.php',
            'icon'  => self::getIcon(),
        ];
    }
}
