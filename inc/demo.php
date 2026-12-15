<?php

function statusclientes_demo(): array
{
    $agora = time();
    $c = function ($nome, $status, $motivo = '', $sev = 0, $alertas = 0, $chamados = 0, $parados = 0, $min = 0) use ($agora) {
        return [
            'nome' => $nome, 'status' => $status, 'motivo' => $motivo, 'severidade' => $sev,
            'alertas' => $alertas, 'chamados' => $chamados, 'chamados_parados' => $parados,
            'desde' => $min ? $agora - $min * 60 : null,
        ];
    };
    $clientes = [
        $c('Metalúrgica Andrade', 'critico', 'fw-matriz · Link principal sem resposta', 5, 4, 2, 0, 12),
        $c('Cerealista Horizonte', 'critico', 'srv-erp01 · Serviço do ERP parado', 4, 2, 1, 0, 3),
        $c('Transportes Sul', 'atencao', 'nas-backup · Disco com 88% de uso', 3, 1, 3, 1, 95),
        $c('Clínica Vida', 'atencao', '1 chamado sem atualização há 2 dias', 0, 0, 1, 1, 2880),
        $c('Cooperativa Norte', 'semdados', 'Proxy sem comunicação com o Zabbix', 0, 0, 0, 0, 40),
    ];
    foreach (['Alfa Logística', 'Beta Alimentos', 'Construtora Prisma', 'Dental Mais', 'Eletro Forte',
              'Farmácia Central', 'Grão Dourado', 'Hotel Aurora', 'Instituto Saber', 'Jardim Imóveis',
              'Kappa Metal', 'Laticínios Serra', 'Mercado Bom Preço', 'Nova Era Têxtil', 'Oeste Cereais',
              'Posto Avenida', 'Quality Pneus', 'Rede Sol', 'Supermercado União', 'Terra Fértil'] as $i => $n) {
        $clientes[] = $c($n, 'ok', '', 0, 0, $i % 4 === 0 ? 1 : 0);
    }
    return ['zabbix_ok' => true, 'zabbix_erro' => null, 'clientes' => $clientes];
}
