# Status dos Clientes (plugin GLPI)

Plugin para GLPI 10 que mostra numa TV a situação de cada cliente atendido, juntando duas fontes: os alertas ativos no Zabbix (por grupo de hosts) e os chamados abertos no GLPI (por entidade). A equipe vê de longe quem está com problema e desde quando.

![Painel em modo demonstração](docs/painel.png)

Feito em PHP com a API de plugins do GLPI e a API JSON-RPC do Zabbix; a tela é HTML/CSS/JS puro, sem framework, atualizando por AJAX.

## Como cada cliente é classificado

| Cor | Quando |
|---|---|
| Crítico (vermelho) | alerta com severidade igual ou maior que `severidade_critica` |
| Atenção (amarelo) | alertas menores, ou chamado sem atualização há mais de `chamado_parado_horas` |
| Sem dados (cinza) | Zabbix fora do ar ou grupo de hosts não encontrado |
| Operando (verde) | nada pendente |

- Os clientes com problema ficam em destaque no topo, ordenados por gravidade; os que estão operando aparecem em uma grade compacta embaixo
- O layout se ajusta sozinho à quantidade de clientes para caber tudo na tela, sem rolagem
- Quando um cliente entra em crítico, aparece uma faixa de aviso na tela
- Hosts em manutenção são ignorados, e triggers dependentes também: aparece só a causa raiz

## Integração com o Zabbix

- Compatível com Zabbix 5.0 a 7.x: o plugin consulta a versão da API e se adapta (campo `user` ou `username` no login, token no corpo ou no cabeçalho `Authorization: Bearer` a partir do 6.4)
- Aceita usuário e senha ou API token (Zabbix 5.4+)
- Com usuário e senha, a sessão do Zabbix é reaproveitada entre as consultas e renovada automaticamente quando expira
- Uma consulta busca os alertas de todos os clientes de uma vez

## Instalação

1. Copie a pasta para `glpi/plugins/statusclientes` (precisa da extensão PHP `curl`)
2. Em Configurar > Plugins, instale e ative "Status dos Clientes"
3. Preencha o `config.php` (veja abaixo)
4. Abra em Assistência > Status dos clientes > "Abrir painel"

Para ver funcionando sem configurar nada, use o botão "Demonstração" (`front/painel.php?demo=1`), que usa dados fictícios.

## Configuração

Tudo fica no `config.php`:

- `zabbix.url`, `zabbix.usuario`, `zabbix.senha`: acesso à API. Use um usuário só de leitura no Zabbix
- `zabbix.api_token`: no Zabbix 5.4+, pode substituir usuário e senha
- `zabbix.verificar_ssl`: `false` se o Zabbix usa certificado autoassinado
- `zabbix.severidade_minima`: alertas abaixo disso são ignorados (0 Não classificada, 1 Informação, 2 Atenção, 3 Média, 4 Alta, 5 Desastre)
- `zabbix.severidade_critica`: a partir dessa severidade o cliente fica vermelho
- `chamado_parado_horas`: depois de quantas horas sem atualização um chamado deixa o cliente em atenção
- `status_finalizado`: status de chamado considerados encerrados (6 = Fechado)
- `refresh_segundos`: intervalo de atualização da tela
- `perfis_permitidos` / `perfis_bloqueados`: ids de perfil para liberar ou bloquear o painel

Cada cliente é uma linha em `clientes`, com o nome exibido, os grupos de hosts no Zabbix e a entidade no GLPI (as entidades filhas entram junto). O id da entidade aparece na URL ao abri-la (`front/entity.form.php?id=5`):

```php
'clientes' => [
    ['nome' => 'Cliente A', 'grupos_zabbix' => ['Cliente A'], 'entidade_glpi' => 5],
    ['nome' => 'Cliente B', 'grupos_zabbix' => ['Cliente B - Matriz', 'Cliente B - Filiais'], 'entidade_glpi' => 8],
],
```

## Acesso

Só usuários logados na interface padrão, com permissão de ver todos os chamados. Perfis com "Self-Service" no nome são sempre bloqueados. A mesma regra vale para o menu, a página e o endpoint de dados.

## Requisitos

GLPI 10.0.x, PHP com `curl`, Zabbix 5.0 a 7.x

## Autor

Rodrigo Mayer · [LinkedIn](https://www.linkedin.com/in/rodrigo-mayer-silveira-42940612a)
