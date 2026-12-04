# Fluxos de uma extensão

Cada extensão tem os seus casos de uso em `.lab/flows/<vendor>/<ext>.mjs`, na raiz do repositório onde está o laboratório. Correm com:

```
.lab/lab.sh flows [fórum...] [vendor/ext...]
FLOWS_ONLY='convidado' .lab/lab.sh flows 3.3.19-mysql vendor/ext   # só os casos cujo nome tem "convidado"
.lab/lab.sh flows --missing                                     # as extensões sem fluxos
```

O executor é o `.lab/smoke/flows.mjs`. Corre num contentor do Playwright, na rede do fórum, e entra com as contas que o laboratório cria em cada fórum:

| Papel | Conta |
|---|---|
| `guest`, `guest2` | dois convidados, cada um no seu browser (mesmo user id, sessões diferentes) |
| `member`, `member2` | `smoke_member` e `smoke_member2`, membros registados |
| `mod` | `smoke_mod`, moderador global |
| `admin` | `admin`, que entra também no ACP |

## O ficheiro

```js
/**
 * Casos de uso de vendor/ext: o que testam e porquê, numa frase cada.
 */
export default [
	{
		name: 'o membro cria um item e vê-o na lista',
		async run(t)
		{
			const member = await t.as('member');
			await member.open('app.php/exemplo/novo');
			await member.fill({ '#title': t.unique('Item'), '#text': t.payload });
			await member.submit();
			await member.expectText('Item');
			t.data.itemId = await member.idFrom(/exemplo\/item\/(\d+)/);
		},
	},
	{
		name: 'outro membro não pode editar o item',
		async run(t)
		{
			const other = await t.as('member2');
			await other.open(`app.php/exemplo/item/${t.data.itemId}/editar`);
			await other.expectDenied();
		},
	},
];
```

- **Os casos correm por ordem** e partilham os browsers e o `t.data`, por isso um caso usa o que o anterior criou.
- **Os dados criam-se pela interface**, como um utilizador os criaria. Assim testa-se também o caminho de criação.
- **Cada página a que um caso chega é lida como no `smoke`**. Fazem falhar o caso, com o passo onde aconteceu:
  - um erro do PHP ou do SQL, ou um HTTP 5xx;
  - um formulário recusado pelo token;
  - uma chave de idioma como mensagem;
  - texto escapado duas vezes (`&amp;`, `&lt;` ou `&#128512;` à vista);
  - o texto do `t.payload` mostrado como HTML.

  Não é preciso verificá-lo à mão. A página com o erro fica em `fail-<n>-<papel>.html`, e as páginas de um caso que falhou em `<caso>-<papel>.html` e `.png`, no diretório dos registos.
- **Um aviso que não deve parar o caso** (`t.warn`): por exemplo, uma opção que vem desmarcada num caminho e marcada noutro. O caso continua como o utilizador continuaria.
- **Nomes únicos** (`t.unique('Álbum')`): os fluxos correm muitas vezes no mesmo fórum.
- **Os fluxos mudam o fórum**: só correm em fóruns do laboratório.

## API

`t` (um por ficheiro):

| | |
|---|---|
| `await t.as(papel)` | o visitante desse papel (criado na primeira vez, guardado para os casos seguintes) |
| `t.data` | objeto partilhado pelos casos do ficheiro |
| `t.need(chave)` | o `t.data[chave]` que um caso anterior criou; sem ele o caso falha (nunca passa sobre `undefined`) |
| `t.fixture` | o JSON que o `<ext>.setup.php` imprimiu, ou `null` |
| `t.payload` | `Probe ' " & 😀 Ünï <i data-probe="1">x</i>`: aspas, `&`, emoji e HTML que tem de ficar texto |
| `t.unique(prefixo)` | um nome que nenhuma execução usou |
| `t.file('png')` | o caminho de uma imagem PNG para enviar |
| `t.fail(texto)` | pára o caso com uma falha |
| `t.warn(texto)` | um aviso, sem parar |

O visitante (`await t.as('member')`):

| | |
|---|---|
| `open(caminho)` | abre uma página relativa à raiz do fórum (`app.php/...`, `ucp.php?...`, `adm/index.php?...`, com o `sid` no ACP) |
| `click(alvo)` | clica num seletor do Playwright (CSS, ou `text=Texto` para o que o elemento mostra) e lê a página a que chega |
| `fill({ seletor: valor })` | preenche campos: texto, select, checkbox ou radio (`true`/`false`, também quando estão escondidos por estrelas ou interruptores) e ficheiro (`t.file()`) |
| `waitFor(seletor)` | espera que a página (ou a que um script abre) mostre o elemento, como quem espera por um envio rápido, e lê-a |
| `ajax(alvo, padrão)` | clica em algo que envia um pedido em segundo plano (avaliação, gosto) e lê a resposta cujo URL coincide: um 5xx, um erro do PHP ou do SQL ou um token recusado falham o caso; a resposta fica em `lastAjax` |
| `expectAjaxStatus(n)` | o estado HTTP da resposta do `ajax()` |
| `tamper({ seletor: valor })` | muda um campo para qualquer valor, como se faz com as ferramentas do browser: um select com um valor que não oferece, um id escondido |
| `submit([seletor])` | envia o formulário: com o botão dado, ou com o botão de envio do formulário do último campo preenchido (o da página, se não houver) |
| `confirm('yes' \| 'no')` | responde ao `confirm_box()` |
| `expectText(padrão)`, `expectNoText(padrão)` | o texto da página contém ou não contém (string ou RegExp) |
| `expectDenied()` | a página recusa: formulário de login, mensagem, 401/403/404 ou redirecionamento |
| `expectStatus(n)` | o estado HTTP |
| `links(padrão)` | os `href` da página que coincidem (relativos à raiz) |
| `idFrom(padrão)` | o primeiro número que o padrão captura num link (`/album\/(\d+)/`) |
| `text()`, `message()` | o texto da página; o texto da caixa de mensagem do phpBB |
| `page` | a página do Playwright, para o que a API não cobre |

## Escrever para qualquer estilo e qualquer fórum

Os fóruns dos laboratórios não usam todos o prosilver (o de releases usa o BBOOTS, com outras extensões ativas). Os casos têm de passar nos dois:
- **Seletores pelo nome, não pela etiqueta**: `[type="submit"][name="post"]` serve o `<input>` do prosilver e o `<button>` do BBOOTS; `input[type="submit"][name="post"]` só o primeiro. Contar o que interessa na página toda (`a[href^="ed2k:"]`) e não dentro de um contentor de um estilo (`#preview`).
- **Um botão tapado** por outro elemento (uma barra fixa, um aviso) é registado como `WARN`, com o elemento que o tapa, e o caso continua: o visitante também não lhe conseguia carregar.
- **Erros de JavaScript** da página são `WARN` do caso.
- **O que a versão oferece**: quando duas versões de uma extensão mudam a página (o envio rápido da Gallery 4.x e o "Continuar" da 3.4, as estrelas e a lista da avaliação), o caso segue o caminho que a página tem, e a mesma regressão passa nas duas.
- **O que um teste não resolve**: o CAPTCHA (desligado no `setup`, com um comentário), o intervalo entre mensagens (`flood_interval` a 0) e o das pesquisas (`search_interval`, `search_anonymous_interval`).
- **Dados de teste de outras extensões**: as pesquisas e as listas também mostram conteúdo de outros testes, às vezes hostil de propósito. Procurar com as palavras únicas do caso, com `terms=all`.
- **O fórum de releases é lento** (todas as extensões, a pasta do Windows): um caso de cada vez, e o primeiro pedido depois de limpar a cache pode demorar mais de um minuto.

## Que casos escrever

Para cada extensão, pensar como é usada num fórum real e depois como se tenta partir. No mínimo:

1. **O caminho normal de cada funcionalidade**, de ponta a ponta, com o `t.payload` nos campos de texto.
2. **Os papéis**: o convidado, o membro, o dono, o outro membro, o moderador e o administrador. Cada um faz o que pode, e é recusado no resto **pela rota direta**, não só por não ver o botão.
3. **O convidado 2** sobre o conteúdo do convidado 1, quando os convidados podem publicar.
4. **O autor apagado**: apagar no ACP o membro que publicou, mantendo as mensagens, e voltar a abrir as páginas.
5. **As opções do ACP**: cada opção que esconde uma parte da página, ligada e desligada. É aí que um token ou uma variável ficam de fora.
6. **Ids alterados**: `tamper()` nos selects e nos campos escondidos, com o id de um contentor de outro membro ou com um id que não existe.
7. **Rotas diretas**: os passos de um assistente fora de ordem, a rota de apagar sem permissão, um id apagado, uma página depois da última.
8. **"Não" e "Sim"** em cada confirmação.
9. **Apagar o contentor** (álbum, fórum, categoria) com conteúdo, e ver o que ficou nas listas, nas pesquisas, nas subscrições e nos contadores de outros membros.
10. **Uma regressão por cada ponto de cada relatório de recusa**: o nome do caso diz qual (ex: `CDB 3.4.1: o top rated não mostra imagens recusadas`).

Correr os fluxos nos fóruns SQLite, MySQL e PostgreSQL, e com `.lab/lab.sh debug <fórum> off`.
