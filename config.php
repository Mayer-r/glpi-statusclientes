<?php

return [
    'refresh_segundos'     => 30,
    'chamado_parado_horas' => 24,
    'status_finalizado'    => [6],

    'zabbix' => [
        'url'                => 'https://SEU-ZABBIX/api_jsonrpc.php',
        'usuario'            => 'glpi-painel',
        'senha'              => 'TROQUE',
        'api_token'          => '',
        'verificar_ssl'      => true,
        'severidade_minima'  => 2,
        'severidade_critica' => 4,
    ],

    'clientes' => [],

    'perfis_bloqueados' => [],
    'perfis_permitidos' => [],
];
