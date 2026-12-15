<?php

include('../../../inc/includes.php');
require_once __DIR__ . '/../inc/acesso.php';

Session::checkLoginUser();
if (!statusclientes_autorizado()) {
    Html::displayRightError();
}

Html::header('Status dos clientes', $_SERVER['PHP_SELF'], 'helpdesk', 'PluginStatusclientesMenu');

$cfg  = statusclientes_config();
$base = Plugin::getWebDir('statusclientes', true) . '/front/painel.php';
$e    = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$qtd  = count($cfg['clientes'] ?? []);

echo '<div class="card"><div class="card-body">';
echo '<h2 class="card-title mb-3"><i class="ti ti-layout-grid me-2"></i>Status dos clientes</h2>';
echo '<p>Painel para TV com a situação de cada cliente: alertas ativos do Zabbix e chamados do GLPI, '
    . 'atualizado a cada ' . (int)$cfg['refresh_segundos'] . ' segundos.</p>';
echo '<a class="btn btn-primary mb-3" href="' . $e($base) . '" target="_blank">'
    . '<i class="ti ti-external-link me-1"></i>Abrir painel</a> ';
echo '<a class="btn btn-outline-secondary mb-3" href="' . $e($base . '?demo=1') . '" target="_blank">'
    . '<i class="ti ti-eye me-1"></i>Demonstração</a>';

if ($qtd === 0) {
    echo '<div class="alert alert-warning">Nenhum cliente configurado. Edite '
        . '<code>plugins/statusclientes/config.php</code> e preencha <code>zabbix</code> e <code>clientes</code>.</div>';
} else {
    echo '<p class="text-muted">' . $qtd . ' cliente(s) configurado(s).</p>';
}
echo '</div></div>';

Html::footer();
