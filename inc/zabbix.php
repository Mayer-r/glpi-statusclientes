<?php

if (!defined('GLPI_ROOT')) {
    die('Acesso direto não permitido');
}

class StatusclientesZabbixException extends RuntimeException
{
}

function statusclientes_zbx_cfg(): array
{
    return statusclientes_config()['zabbix'] ?? [];
}

function statusclientes_zbx_http(array $corpo, ?string $bearer = null): array
{
    $cfg = statusclientes_zbx_cfg();
    $ch  = curl_init($cfg['url']);
    $headers = ['Content-Type: application/json-rpc'];
    if ($bearer !== null) {
        $headers[] = 'Authorization: Bearer ' . $bearer;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($corpo),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => (bool)($cfg['verificar_ssl'] ?? true),
        CURLOPT_SSL_VERIFYHOST => ($cfg['verificar_ssl'] ?? true) ? 2 : 0,
    ]);
    $resp = curl_exec($ch);
    $erro = curl_error($ch);
    curl_close($ch);

    if ($resp === false) {
        throw new StatusclientesZabbixException('Sem conexão com o Zabbix: ' . $erro);
    }
    $json = json_decode($resp, true);
    if (!is_array($json)) {
        throw new StatusclientesZabbixException('Resposta inválida do Zabbix');
    }
    if (isset($json['error'])) {
        $msg = trim(($json['error']['message'] ?? '') . ' ' . ($json['error']['data'] ?? ''));
        $authErro = preg_match('/session terminated|not authori[sz]ed|re-login|invalid.*(auth|token)/i', $msg);
        throw new StatusclientesZabbixException($msg, $authErro ? 401 : 500);
    }
    return ['result' => $json['result'] ?? null];
}

function statusclientes_zbx_versao(): string
{
    static $v = null;
    if ($v === null) {
        $r = statusclientes_zbx_http(['jsonrpc' => '2.0', 'method' => 'apiinfo.version', 'params' => [], 'id' => 1]);
        $v = (string)$r['result'];
    }
    return $v;
}

function statusclientes_zbx_arquivo_auth(): string
{
    return GLPI_TMP_DIR . '/statusclientes_zabbix.auth';
}

function statusclientes_zbx_auth(bool $renovar = false): string
{
    $cfg = statusclientes_zbx_cfg();
    if (!empty($cfg['api_token'])) {
        return $cfg['api_token'];
    }
    $arq = statusclientes_zbx_arquivo_auth();
    if (!$renovar && is_readable($arq)) {
        $t = trim((string)file_get_contents($arq));
        if ($t !== '') {
            return $t;
        }
    }
    $campoUsuario = version_compare(statusclientes_zbx_versao(), '5.4', '>=') ? 'username' : 'user';
    $r = statusclientes_zbx_http([
        'jsonrpc' => '2.0',
        'method'  => 'user.login',
        'params'  => [$campoUsuario => $cfg['usuario'], 'password' => $cfg['senha']],
        'id'      => 1,
    ]);
    $token = (string)$r['result'];
    @file_put_contents($arq, $token, LOCK_EX);
    @chmod($arq, 0600);
    return $token;
}

function statusclientes_zbx(string $metodo, array $params)
{
    $chamar = function (string $token) use ($metodo, $params) {
        $corpo  = ['jsonrpc' => '2.0', 'method' => $metodo, 'params' => $params, 'id' => 1];
        $bearer = null;
        if (version_compare(statusclientes_zbx_versao(), '6.4', '>=')) {
            $bearer = $token;
        } else {
            $corpo['auth'] = $token;
        }
        return statusclientes_zbx_http($corpo, $bearer)['result'];
    };

    try {
        return $chamar(statusclientes_zbx_auth());
    } catch (StatusclientesZabbixException $e) {
        $cfg = statusclientes_zbx_cfg();
        if ($e->getCode() === 401 && empty($cfg['api_token'])) {
            return $chamar(statusclientes_zbx_auth(true));
        }
        throw $e;
    }
}
