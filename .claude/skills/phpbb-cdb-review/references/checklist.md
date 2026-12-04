# Lista de verificação

Cada classe de erro já foi recusada pela CDB (ver `denials.md`).
- **Código** diz onde olhar.
- **`review`** é a regra de `.lab/qa/review.php` que a procura, quando existe. É só um ponto de partida: uma regra de padrão não segue fluxos.
- **Laboratório** diz como a reproduzir.

## Permissões e dono

| Pergunta | Código | `review` | Laboratório |
|---|---|---|---|
| A permissão é verificada antes de ler ou escrever? | o início de cada ação do controlador; nada de queries antes do `acl_check`/`acl_get` | — | `smoke` (recusas), `probe roles`, fluxos: rota aberta diretamente com a permissão desligada |
| É a permissão certa? (apagar ≠ editar, `m_` ≠ `a_`) | o nome da permissão em cada `acl_*` contra a ação | — | fluxos: matriz de permissões, uma de cada vez desligada |
| Os convidados são tratados como donos uns dos outros? | `user_id == ...user_id` sem `is_registered` | `guest-owner` | fluxos: o convidado 1 publica, o convidado 2 (`guest2`) tenta editar ou apagar |
| E o autor apagado? | `LEFT JOIN` aos utilizadores, `username` vazio, `user_id` que já não existe | — | fluxos: um membro publica, o administrador apaga-o (manter as mensagens), as páginas abrem sem avisos |
| Áreas privadas (álbum pessoal, "só amigos", fórum escondido) não aparecem em listas, pesquisas, índice, feeds, contadores e notificações? | cada query de listas usa a mesma regra que a página | — | fluxos: o segundo membro procura o nome, a descrição e o autor; vê o índice, as listas recentes e as mais votadas |
| Conteúdo por aprovar, recusado, órfão ou bloqueado fica fora das listas? | o filtro de estado em **todas** as listas, não só na página do item | — | fluxos: aprovar, recusar e bloquear, e depois ver cada lista como convidado |
| As rotas de um álbum, fórum ou tópico bloqueado recusam escrever? | o estado do contentor em cada ação de escrita | — | fluxos: bloquear e tentar publicar, editar e comentar pela rota direta |

## Ids e valores do pedido

| Pergunta | Código | `review` | Laboratório |
|---|---|---|---|
| Os ids do pedido (`parent_id`, `album_id`, `forum_id`, ids escondidos, valores de select) voltam a ser verificados contra o que o utilizador pode usar? | cada `$request->variable('*_id')` usado numa escrita | — | `probe forms` (valores alterados), fluxos: `tamper()` com o id do álbum de outro membro |
| E se a linha não existir? | `sql_fetchrow()` sem `if (!$row)`; `$row['x']` logo a seguir | `count-row` | `probe params` (0, 999999999), fluxos |
| Uma página depois da última dá avisos? | variáveis definidas só dentro do ciclo dos resultados | — | `probe params` (página 999) |
| Uma rota escrita à mão, sem passar pelo passo anterior? | variáveis definidas num ramo e usadas noutro (`$process`, `$mode`) | — | fluxos: abrir o passo 2 diretamente |
| Um array do pedido tem tipo? | `variable('x', [])` | `untyped-array` | — |
| Um valor numérico do ACP pode ser 0 ou negativo? | `'validate' => 'int'` sem mínimo (`int:1`) | `config-int` | fluxos: gravar 0 no ACP e abrir as páginas |

## Formulários e confirmações

| Pergunta | Código | `review` | Laboratório |
|---|---|---|---|
| Cada formulário que muda dados tem token, **mesmo quando o formulário vizinho não aparece**? | `add_form_key()` dentro de um `if` de outro formulário; `{S_FORM_TOKEN}` sem `add_form_key()` | — | `probe forms` ("form refused"), fluxos: desligar a opção que mostra o outro formulário |
| "Não" na confirmação volta sem "The submitted form was invalid"? | `check_form_key()` no ramo `else` do `confirm_box(true)` sem tratar `cancel` | `confirm-cancel` | `probe confirm`, `probe forms` (responde "Não"), fluxos: `confirm('no')` |
| Uma ligação muda alguma coisa sem confirmação nem `hash`? | ações em `GET` sem `check_link_hash()` nem `confirm_box()` | — | `probe confirm` ("acts on a plain link") |

## Texto, idiomas e saída

| Pergunta | Código | `review` | Laboratório |
|---|---|---|---|
| Emoji no MySQL? | texto do pedido gravado sem `utf8_encode_ucr()` | `emoji` | `probe forms` e fluxos no fórum `-mysql` |
| Texto lido sem `true` (multibyte)? | `variable('name', '')` | `multibyte` | fluxos: nome com `Жора Ünal` |
| Limites em carateres? | `strlen()` contra um limite | `byte-length` | fluxos: 1001 letras cirílicas num limite de 2000 |
| O valor cabe na coluna depois de escapado (`&amp;`, `&#128512;`)? | nomes e títulos sem teste de comprimento | — | fluxos: 256 letras, 30 emoji, 120 carateres com 40 `&` |
| Escapado uma só vez? | `utf8_htmlspecialchars()` sobre texto que já veio escapado do `$request` | — | fluxos: ficheiro `Tom & Jerry's.jpg` |
| Nada aparece como HTML? | saída sem escape, `|raw` em Twig | — | `probe forms` (`[data-probe]`), fluxos |
| Chaves de idioma definidas, no ficheiro que está carregado nessa página? | `trigger_error('KEY')`, `http_exception(…, 'KEY')`, `lang('KEY')`, `{L_KEY}`; o `add_lang` da página | `lang-undefined` | `smoke` (chaves por traduzir), `probe` (mensagem em bruto) |
| A extensão substitui textos do phpBB? | chaves do ficheiro de idioma da extensão iguais às do core | `lang-override` | — |
| Erros do core (envio de ficheiros, validação) traduzidos? | o `add_lang('posting')` ou o ficheiro do core que define essas mensagens | — | fluxos: enviar um SVG, um BMP, um ZIP desligado |
| JavaScript que não existe na página? | `dE()`, `storeCaret()` | `old-js` | `smoke` (erros de JavaScript) |

## SQL e base de dados

| Pergunta | Código | `review` | Laboratório |
|---|---|---|---|
| Corre no PostgreSQL? | `COUNT()` com `ORDER BY`; `GROUP BY` incompleto; `!=`; `LIMIT`; aspas invertidas | `count-order`, `group-by`, `sql-portable` | tudo no fórum `-postgres` |
| As chaves do array do `sql_build_query()` existem? (`ORBER_BY` é ignorado sem aviso) | chaves do array | `sql-array-key` | — |
| Cache de queries em dados que mudam? | `sql_query($sql, 30)` em dados do utilizador ou permissões | `query-cache` | fluxos: gravar e voltar a abrir logo a seguir |
| Migrações já lançadas não mudam | os ficheiros de `migrations/` desde a última tag | `released-migration` | `lifecycle` |
| Apagar limpa tudo o que depende? | cada `delete` do item: comentários, avaliações, denúncias, subscrições, notificações e contadores, em todos os caminhos (UCP, MCP, ACP, apagar o contentor) | — | fluxos: apagar o contentor com conteúdo e ver as listas e as subscrições de outro membro; `lifecycle` (o que fica) |
| Contadores nunca negativos e certos depois de mover ou apagar? | `-1` sem `max(0, …)`; contadores do sítio de origem | — | fluxos |

## Ambiente

- **Debug ligado e desligado** (`PROBE_DEBUG=off`, `.lab/lab.sh debug <fórum> off`). Há caminhos que só falham num fórum de produção.
- **SQLite, MySQL 8 e PostgreSQL 16**: o SQLite aceita emoji e `GROUP BY` incompletos.
- **O PHP mais antigo e o mais novo** que a extensão declara (`check lint`).
- **Os papéis**: convidado, segundo convidado, membro, segundo membro, moderador e administrador.
- **Com as outras extensões ativas e sozinha**: os conflitos de eventos, chaves e CSS.
