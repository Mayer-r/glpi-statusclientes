<?php

include('../../../inc/includes.php');
require_once __DIR__ . '/../inc/acesso.php';

Session::checkLoginUser();
if (!statusclientes_autorizado()) {
    Html::displayRightError();
}

$cfg     = statusclientes_config();
$refresh = max(10, (int)($cfg['refresh_segundos'] ?? 30));
$demo    = !empty($_GET['demo']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Status dos clientes</title>
<style>
  :root {
    --bg: #0b0e13;
    --painel: #131821;
    --linha: #222a36;
    --texto: #eef2f6;
    --suave: #8a94a3;
    --fraco: #5b6574;
    --crit: #ff5a4e;  --crit-bg: rgba(255, 90, 78, .10);
    --aten: #ffb547;  --aten-bg: rgba(255, 181, 71, .09);
    --ok:   #34d27b;  --ok-bg:   rgba(52, 210, 123, .08);
    --cinza:#8a94a3;  --cinza-bg: rgba(138, 148, 163, .10);
  }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { height: 100%; }
  body {
    background: radial-gradient(1200px 600px at 10% -10%, #16202e 0%, transparent 60%), var(--bg);
    color: var(--texto);
    font-family: "Segoe UI", Inter, Roboto, Arial, sans-serif;
    display: flex; flex-direction: column;
    padding: 2.6vh 2.4vw 2vh;
    gap: 2.4vh;
    overflow: hidden;
    cursor: none;
  }

  header { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 2vw; }
  .marca h1 { font-size: 3.6vh; font-weight: 600; letter-spacing: .01em; }
  .marca p { font-size: 1.9vh; color: var(--suave); margin-top: .4vh; display: flex; align-items: center; gap: .8vh; }
  .ao-vivo { width: 1.1vh; height: 1.1vh; border-radius: 50%; background: var(--ok); box-shadow: 0 0 0 0 var(--ok); animation: vivo 2s infinite; }
  @keyframes vivo { 0% { box-shadow: 0 0 0 0 rgba(52,210,123,.6); } 100% { box-shadow: 0 0 0 1.4vh rgba(52,210,123,0); } }

  .resumo { display: flex; gap: 1vw; }
  .pilula {
    display: flex; align-items: baseline; gap: .8vw;
    padding: 1.1vh 1.4vw; border-radius: 1.4vh;
    background: var(--painel); border: 1px solid var(--linha);
    min-width: 9vw;
  }
  .pilula b { font-size: 4.4vh; font-weight: 700; font-variant-numeric: tabular-nums; line-height: 1; }
  .pilula span { font-size: 1.8vh; color: var(--suave); text-transform: uppercase; letter-spacing: .06em; }
  .pilula.crit b { color: var(--crit); } .pilula.aten b { color: var(--aten); }
  .pilula.cinza b { color: var(--cinza); } .pilula.ok b { color: var(--ok); }
  .pilula.crit.ativo { background: var(--crit-bg); border-color: rgba(255,90,78,.45); }

  .relogio { text-align: right; }
  .relogio .hora { font-size: 4.8vh; font-weight: 600; font-variant-numeric: tabular-nums; line-height: 1; }
  .relogio .data { font-size: 1.9vh; color: var(--suave); margin-top: .6vh; }

  .faixa {
    display: none; align-items: center; gap: 1.4vw;
    padding: 1.4vh 1.8vw; border-radius: 1.4vh;
    background: linear-gradient(90deg, rgba(255,90,78,.28), rgba(255,90,78,.08));
    border: 1px solid rgba(255,90,78,.55);
    font-size: 2.6vh;
    animation: entrar .5s ease-out;
  }
  .faixa.visivel { display: flex; }
  .faixa strong { color: #fff; letter-spacing: .04em; text-transform: uppercase; font-size: 2vh;
                  background: var(--crit); padding: .5vh 1vw; border-radius: 1vh; }
  @keyframes entrar { from { opacity: 0; transform: translateY(-1vh); } to { opacity: 1; transform: none; } }

  main { flex: 1; display: flex; flex-direction: column; gap: 2.4vh; min-height: 0; }
  .secao-titulo { font-size: 1.8vh; color: var(--suave); text-transform: uppercase; letter-spacing: .12em; margin-bottom: 1.2vh; }

  .atencao-grid { display: grid; gap: 1.4vw; }
  .bloco {
    position: relative; overflow: hidden;
    background: var(--painel); border: 1px solid var(--linha);
    border-radius: 1.8vh; padding: 2.2vh 1.6vw 2vh;
    display: flex; flex-direction: column; gap: 1.4vh;
    min-height: 0;
  }
  .bloco::before { content: ""; position: absolute; inset: 0 0 auto 0; height: .6vh; background: var(--cor); }
  .bloco::after  { content: ""; position: absolute; inset: 0; background: linear-gradient(180deg, var(--cor-bg), transparent 70%); pointer-events: none; }
  .bloco.critico  { --cor: var(--crit);  --cor-bg: var(--crit-bg);  border-color: rgba(255,90,78,.35); animation: alerta 2.4s ease-in-out infinite; }
  .bloco.atencao  { --cor: var(--aten);  --cor-bg: var(--aten-bg); }
  .bloco.semdados { --cor: var(--cinza); --cor-bg: var(--cinza-bg); }
  @keyframes alerta { 0%,100% { box-shadow: 0 0 0 0 rgba(255,90,78,0); } 50% { box-shadow: 0 0 3vh .2vh rgba(255,90,78,.35); } }

  .bloco .topo { display: flex; flex-direction: column; align-items: flex-start; gap: 1vh; position: relative; z-index: 1; min-width: 0; }
  .bloco .topo .nome { max-width: 100%; }
  .bloco .nome { font-size: var(--fs-nome, 3.4vh); font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .selo {
    flex: none; font-size: 1.6vh; font-weight: 700; letter-spacing: .08em; text-transform: uppercase;
    color: var(--cor); display: flex; align-items: center; gap: .6vw;
  }
  .selo::before { content: ""; width: 1.1vh; height: 1.1vh; border-radius: 50%; background: var(--cor); box-shadow: 0 0 1.2vh var(--cor); }
  .bloco .motivo {
    position: relative; z-index: 1;
    font-size: var(--fs-motivo, 2.3vh); color: #d5dbe3; line-height: 1.3;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
  }
  .bloco .numeros { margin-top: auto; display: flex; gap: 1.6vw; align-items: flex-end; position: relative; z-index: 1; }
  .num b { display: block; font-size: var(--fs-num, 4.2vh); font-weight: 700; line-height: 1; font-variant-numeric: tabular-nums; }
  .num span { font-size: 1.6vh; color: var(--suave); text-transform: uppercase; letter-spacing: .06em; }
  .num.destaque b { color: var(--cor); }
  .tempo { margin-left: auto; text-align: right; font-size: 1.7vh; color: var(--suave); white-space: nowrap; }
  .tempo b { display: block; color: var(--texto); font-size: 2.6vh; font-weight: 600; }

  .tudo-ok {
    flex: 1; display: none; align-items: center; justify-content: center; flex-direction: column; gap: 1.6vh;
    border-radius: 2vh; background: var(--ok-bg); border: 1px solid rgba(52,210,123,.3);
  }
  .tudo-ok.visivel { display: flex; }
  .tudo-ok .icone { width: 10vh; height: 10vh; border-radius: 50%; border: .6vh solid var(--ok);
                    display: grid; place-items: center; font-size: 6vh; color: var(--ok); }
  .tudo-ok h2 { font-size: 4.4vh; font-weight: 600; }
  .tudo-ok p { color: var(--suave); font-size: 2.2vh; }

  .ok-sec { min-height: 0; flex: 1; display: flex; flex-direction: column; }
  .ok-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(var(--ok-min, 15vw), 1fr)); gap: 1vh .8vw; align-content: start; }
  .chip {
    display: flex; align-items: center; gap: .8vw;
    background: var(--painel); border: 1px solid var(--linha); border-radius: 1.2vh;
    padding: var(--ok-pad, 1.3vh) 1vw; font-size: var(--ok-fs, 2.1vh);
    white-space: nowrap; overflow: hidden;
  }
  .chip i { width: 1.2vh; height: 1.2vh; border-radius: 50%; background: var(--ok); flex: none; box-shadow: 0 0 1vh rgba(52,210,123,.6); }
  .chip span { overflow: hidden; text-overflow: ellipsis; }
  .chip em { margin-left: auto; font-style: normal; font-size: .8em; color: var(--suave); }

  footer { display: flex; align-items: center; gap: 1.4vw; font-size: 1.8vh; color: var(--fraco); }
  .ponto { width: 1.2vh; height: 1.2vh; border-radius: 50%; background: var(--ok); flex: none; }
  footer.erro .ponto { background: var(--crit); }
  footer.erro #status { color: var(--crit); }
  .barra { flex: 1; height: .4vh; background: #1a212b; border-radius: 1vh; overflow: hidden; }
  .barra span { display: block; height: 100%; width: 0; background: #2f3a48; }
  .demo { color: var(--aten); font-weight: 600; }
</style>
</head>
<body>
  <header>
    <div class="marca">
      <h1>Status dos clientes</h1>
      <p><i class="ao-vivo"></i> Monitoramento em tempo real</p>
    </div>
    <div class="resumo">
      <div class="pilula crit" id="p-crit"><b id="n-crit">–</b><span>Críticos</span></div>
      <div class="pilula aten"><b id="n-aten">–</b><span>Atenção</span></div>
      <div class="pilula cinza"><b id="n-cinza">–</b><span>Sem dados</span></div>
      <div class="pilula ok"><b id="n-ok">–</b><span>Operando</span></div>
    </div>
    <div class="relogio">
      <div class="hora" id="hora">--:--</div>
      <div class="data" id="data"></div>
    </div>
  </header>

  <div class="faixa" id="faixa"><strong>Novo crítico</strong><span id="faixa-texto"></span></div>

  <main>
    <section id="sec-atencao">
      <div class="secao-titulo">Precisam de atenção</div>
      <div class="atencao-grid" id="atencao"></div>
    </section>

    <div class="tudo-ok" id="tudo-ok">
      <div class="icone">&#10003;</div>
      <h2>Todos os clientes operando normalmente</h2>
      <p>Nenhum alerta ativo no monitoramento</p>
    </div>

    <section class="ok-sec" id="sec-ok">
      <div class="secao-titulo">Operando normalmente</div>
      <div class="ok-grid" id="ok"></div>
    </section>
  </main>

  <footer id="rodape">
    <div class="ponto"></div>
    <div id="status">Carregando…</div>
    <?php if ($demo): ?><div class="demo">MODO DEMONSTRAÇÃO</div><?php endif; ?>
    <div class="barra"><span id="barra"></span></div>
    <div>v<?= PLUGIN_STATUSCLIENTES_VERSION ?></div>
  </footer>

<script>
(function () {
  const REFRESH_MS = <?= $refresh ?> * 1000;
  const URL = '../ajax/clientes.php<?= $demo ? '?demo=1' : '' ?>';
  const ORDEM = { critico: 0, atencao: 1, semdados: 2, ok: 3 };
  const SELO = { critico: 'Crítico', atencao: 'Atenção', semdados: 'Sem dados' };
  let criticosAntes = null;
  let timerFaixa = null;
  let ultimoSucesso = null;

  const fmtHora = new Intl.DateTimeFormat('pt-BR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
  const fmtData = new Intl.DateTimeFormat('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' });

  function relogio() {
    const agora = new Date();
    document.getElementById('hora').textContent = fmtHora.format(agora).slice(0, 5);
    const d = fmtData.format(agora);
    document.getElementById('data').textContent = d.charAt(0).toUpperCase() + d.slice(1);
  }

  function ha(ts) {
    if (!ts) return '';
    const min = Math.max(0, Math.round((Date.now() / 1000 - ts) / 60));
    if (min < 1) return 'agora';
    if (min < 60) return 'há ' + min + ' min';
    const h = Math.floor(min / 60);
    if (h < 48) return 'há ' + h + ' h' + (min % 60 && h < 10 ? ' ' + (min % 60) + ' min' : '');
    return 'há ' + Math.floor(h / 24) + ' dias';
  }

  function el(tag, cls, txt) {
    const e = document.createElement(tag);
    if (cls) e.className = cls;
    if (txt !== undefined) e.textContent = txt;
    return e;
  }

  function num(valor, rotulo, destaque) {
    const d = el('div', 'num' + (destaque ? ' destaque' : ''));
    d.appendChild(el('b', '', String(valor)));
    d.appendChild(el('span', '', rotulo));
    return d;
  }

  function bloco(c) {
    const b = el('div', 'bloco ' + c.status);
    const topo = el('div', 'topo');
    topo.appendChild(el('div', 'selo', SELO[c.status]));
    topo.appendChild(el('div', 'nome', c.nome));
    b.appendChild(topo);
    b.appendChild(el('div', 'motivo', c.motivo || ''));
    const n = el('div', 'numeros');
    n.appendChild(num(c.alertas, c.alertas === 1 ? 'Alerta' : 'Alertas', c.alertas > 0));
    n.appendChild(num(c.chamados, c.chamados === 1 ? 'Chamado' : 'Chamados', c.chamados_parados > 0));
    if (c.desde) {
      const t = el('div', 'tempo');
      t.appendChild(el('b', '', ha(c.desde)));
      t.appendChild(document.createTextNode(c.status === 'critico' ? 'em crítico' : 'neste estado'));
      n.appendChild(t);
    }
    b.appendChild(n);
    return b;
  }

  function layoutAtencao(qtd) {
    const g = document.getElementById('atencao');
    const cols = qtd <= 4 ? Math.max(qtd, 1) : qtd <= 6 ? 3 : qtd <= 8 ? 4 : qtd <= 10 ? 5 : 6;
    const linhas = Math.ceil(qtd / cols);
    g.style.gridTemplateColumns = 'repeat(' + cols + ', minmax(0, 1fr))';
    const escala = linhas <= 1 ? 1 : linhas === 2 ? .82 : .66;
    g.style.setProperty('--fs-nome', (3.4 * escala) + 'vh');
    g.style.setProperty('--fs-motivo', (2.3 * escala) + 'vh');
    g.style.setProperty('--fs-num', (4.2 * escala) + 'vh');
  }

  function layoutOk(qtd, temAtencao) {
    const g = document.getElementById('ok');
    const grande = !temAtencao || qtd <= 12;
    g.style.setProperty('--ok-min', (qtd > 40 ? 11 : qtd > 24 ? 13 : 15) + 'vw');
    g.style.setProperty('--ok-fs', (grande ? 2.2 : qtd > 40 ? 1.6 : 1.9) + 'vh');
    g.style.setProperty('--ok-pad', (grande ? 1.4 : .9) + 'vh');
  }

  function mostrarFaixa(c) {
    document.getElementById('faixa-texto').textContent = c.nome + ' — ' + (c.motivo || 'alerta crítico');
    const f = document.getElementById('faixa');
    f.classList.add('visivel');
    clearTimeout(timerFaixa);
    timerFaixa = setTimeout(function () { f.classList.remove('visivel'); }, 60000);
  }

  function aplicar(dados) {
    const lista = (dados.clientes || []).slice().sort(function (a, b) {
      return (ORDEM[a.status] - ORDEM[b.status]) || (b.severidade - a.severidade) || a.nome.localeCompare(b.nome, 'pt-BR');
    });
    const atencao = lista.filter(function (c) { return c.status !== 'ok'; });
    const ok = lista.filter(function (c) { return c.status === 'ok'; });
    const cont = { critico: 0, atencao: 0, semdados: 0, ok: 0 };
    lista.forEach(function (c) { cont[c.status]++; });

    document.getElementById('n-crit').textContent = cont.critico;
    document.getElementById('n-aten').textContent = cont.atencao;
    document.getElementById('n-cinza').textContent = cont.semdados;
    document.getElementById('n-ok').textContent = cont.ok;
    document.getElementById('p-crit').classList.toggle('ativo', cont.critico > 0);

    const gA = document.getElementById('atencao');
    gA.replaceChildren.apply(gA, atencao.map(bloco));
    layoutAtencao(atencao.length);
    document.getElementById('sec-atencao').style.display = atencao.length ? '' : 'none';
    document.getElementById('tudo-ok').classList.toggle('visivel', atencao.length === 0);

    const gO = document.getElementById('ok');
    gO.replaceChildren.apply(gO, ok.map(function (c) {
      const chip = el('div', 'chip');
      chip.appendChild(el('i'));
      chip.appendChild(el('span', '', c.nome));
      if (c.chamados > 0) chip.appendChild(el('em', '', c.chamados + (c.chamados === 1 ? ' chamado' : ' chamados')));
      return chip;
    }));
    layoutOk(ok.length, atencao.length > 0);
    document.getElementById('sec-ok').style.display = ok.length && atencao.length ? '' : (ok.length ? '' : 'none');

    const criticos = atencao.filter(function (c) { return c.status === 'critico'; });
    if (criticosAntes !== null) {
      const novo = criticos.find(function (c) { return !criticosAntes.has(c.nome); });
      if (novo) mostrarFaixa(novo);
    }
    criticosAntes = new Set(criticos.map(function (c) { return c.nome; }));

    return dados;
  }

  function animarBarra() {
    const b = document.getElementById('barra');
    b.style.transition = 'none'; b.style.width = '0'; void b.offsetWidth;
    b.style.transition = 'width ' + REFRESH_MS + 'ms linear'; b.style.width = '100%';
  }

  async function atualizar() {
    const rodape = document.getElementById('rodape');
    const status = document.getElementById('status');
    try {
      const resp = await fetch(URL, { cache: 'no-store', credentials: 'same-origin' });
      if (resp.status === 401 || resp.status === 403) { location.reload(); return; }
      if (!resp.ok) throw new Error('HTTP ' + resp.status);
      const dados = aplicar(await resp.json());
      ultimoSucesso = new Date();
      if (dados.zabbix_ok === false) {
        rodape.classList.add('erro');
        status.textContent = 'Zabbix indisponível: ' + (dados.zabbix_erro || '') + ' — chamados atualizados às ' + fmtHora.format(ultimoSucesso);
      } else {
        rodape.classList.remove('erro');
        status.textContent = 'Atualizado às ' + fmtHora.format(ultimoSucesso);
      }
    } catch (e) {
      rodape.classList.add('erro');
      status.textContent = 'Sem conexão com o GLPI (' + e.message + ')' +
        (ultimoSucesso ? ' — exibindo dados de ' + fmtHora.format(ultimoSucesso) : '');
    }
    animarBarra();
  }

  relogio();
  setInterval(relogio, 1000);
  atualizar();
  setInterval(atualizar, REFRESH_MS);
  setTimeout(function () { location.reload(); }, 6 * 60 * 60 * 1000);
})();
</script>
</body>
</html>
