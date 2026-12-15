<?php

include('../../../inc/includes.php');
require_once __DIR__ . '/../inc/acesso.php';
require_once __DIR__ . '/../inc/zabbix.php';
require_once __DIR__ . '/../inc/demo.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!statusclientes_autorizado()) {
    http_response_code(403);
    echo json_encode(['erro' => 'Acesso negado']);
    exit;
}

if (!empty($_GET['demo'])) {
    echo json_encode(statusclientes_demo());
    exit;
}

global $DB;
$cfg      = statusclientes_config();
$clientes = $cfg['clientes'] ?? [];
$zcfg     = $cfg['zabbix'] ?? [];
$sevCrit  = (int)($zcfg['severidade_critica'] ?? 4);
$horasPar = (int)($cfg['chamado_parado_horas'] ?? 24);

$zbxOk = true;
$zbxErro = null;
$idPorNome = [];
$triggers = [];
try {
    $nomes = [];
    foreach ($clientes as $cl) {
        $nomes = array_merge($nomes, (array)($cl['grupos_zabbix'] ?? []));
    }
    $nomes = array_values(array_unique($nomes));
    if ($nomes) {
        foreach (statusclientes_zbx('hostgroup.get', ['output' => ['groupid', 'name'], 'filter' => ['name' => $nomes]]) as $g) {
            $idPorNome[$g['name']] = $g['groupid'];
        }
    }
    if ($idPorNome) {
        $triggers = statusclientes_zbx('trigger.get', [
            'output'            => ['triggerid', 'description', 'priority', 'lastchange'],
            'groupids'          => array_values($idPorNome),
            'filter'            => ['value' => 1],
            'monitored'         => true,
            'skipDependent'     => true,
            'maintenance'       => false,
            'min_severity'      => (int)($zcfg['severidade_minima'] ?? 2),
            'expandDescription' => true,
            'selectHosts'       => ['name'],
            'selectGroups'      => ['groupid'],
            'sortfield'         => ['priority', 'lastchange'],
            'sortorder'         => ['DESC', 'DESC'],
        ]);
    }
} catch (Throwable $e) {
    $zbxOk = false;
    $zbxErro = $e->getMessage();
}

$dbu = new DbUtils();
$fechados = array_map('intval', $cfg['status_finalizado'] ?? [6]);
$limite = date('Y-m-d H:i:s', time() - $horasPar * 3600);

$contarChamados = function (array $entidades, bool $parados) use ($DB, $fechados, $limite): int {
    $where = ['is_deleted' => 0, 'entities_id' => $entidades, 'NOT' => ['status' => $fechados]];
    if ($parados) {
        $where['date_mod'] = ['<', $limite];
    }
    $r = $DB->request(['COUNT' => 'cpt', 'FROM' => 'glpi_tickets', 'WHERE' => $where])->current();
    return (int)($r['cpt'] ?? 0);
};

$saida = [];
foreach ($clientes as $cl) {
    $grupos   = (array)($cl['grupos_zabbix'] ?? []);
    $gids     = array_values(array_intersect_key($idPorNome, array_flip($grupos)));
    $faltando = array_diff($grupos, array_keys($idPorNome));

    $meus = array_values(array_filter($triggers, function ($t) use ($gids) {
        return (bool)array_intersect(array_column($t['groups'], 'groupid'), $gids);
    }));

    $chamados = $parados = 0;
    if (isset($cl['entidade_glpi'])) {
        $ents     = array_map('intval', array_values($dbu->getSonsOf('glpi_entities', (int)$cl['entidade_glpi'])));
        $chamados = $contarChamados($ents, false);
        $parados  = $contarChamados($ents, true);
    }

    $pior   = $meus[0] ?? null;
    $sev    = $pior ? (int)$pior['priority'] : 0;
    $motivo = $pior ? (($pior['hosts'][0]['name'] ?? '') . ' · ' . $pior['description']) : '';
    $desde  = $pior ? (int)$pior['lastchange'] : null;

    if (!$zbxOk) {
        $status = 'semdados';
        $motivo = 'Zabbix indisponível';
    } elseif ($grupos && count($faltando) === count($grupos)) {
        $status = 'semdados';
        $motivo = 'Grupo não encontrado no Zabbix: ' . implode(', ', $faltando);
    } elseif ($sev >= $sevCrit) {
        $status = 'critico';
    } elseif ($meus || $parados > 0) {
        $status = 'atencao';
        if (!$meus) {
            $motivo = $parados . ($parados > 1 ? ' chamados' : ' chamado') . ' sem atualização há mais de ' . $horasPar . ' h';
        }
    } else {
        $status = 'ok';
    }

    $saida[] = [
        'nome'             => (string)$cl['nome'],
        'status'           => $status,
        'motivo'           => $motivo,
        'severidade'       => $sev,
        'alertas'          => count($meus),
        'chamados'         => $chamados,
        'chamados_parados' => $parados,
        'desde'            => $desde,
    ];
}

echo json_encode(['zabbix_ok' => $zbxOk, 'zabbix_erro' => $zbxErro, 'clientes' => $saida]);
