<?php

function plugin_statusclientes_install()
{
    return true;
}

function plugin_statusclientes_uninstall()
{
    $arq = GLPI_TMP_DIR . '/statusclientes_zabbix.auth';
    if (is_file($arq)) {
        @unlink($arq);
    }
    return true;
}
