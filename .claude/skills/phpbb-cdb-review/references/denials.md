# Recusas já recebidas, e o que as apanha

São exemplos de como o revisor da CDB trabalha e escreve. Cada ponto tem a classe (de `checklist.md`), a origem e o que no laboratório o apanha agora. O texto completo dos relatórios está no histórico das conversas e nos commits que os corrigiram (repositório `phpbbgallery`, ramo `3.4.1-release`).

## Como o revisor testa (dito nos próprios relatórios)

- Reproduz cada caso num fórum real, em **MySQL 8 e PostgreSQL 16**, com o **debug ligado e desligado**.
- Abre um **segundo convidado** num browser limpo e **apaga um membro** que tinha comentado.
- **Altera o valor de um select** antes de submeter e abre as **rotas à mão** (ids que não existem, uma página depois da última, o passo 2 de um assistente).
- Escreve **emoji**, nomes longos e nomes com `&`, e carrega em **"Não"** nas confirmações.
- Corre uma funcionalidade inteira até ao fim (ex: um concurso da criação ao fim).
- Compara com o **código do core** linha a linha (o phpBB só aceita o token num POST, o `posting.php` carrega as mensagens dos envios).
- Escreve cada ponto com o ficheiro e a linha, os passos, o que se vê e uma sugestão de correção testada.
- Volta aos pontos da ronda anterior: "unchanged from my last reply".

## phpBB Gallery 3.4.0 (recusada a 2026-11-20)

Motivos de recusa: 6 dos 7 vinham do código de 2017. O sétimo foi criado por uma auditoria nossa: corrigiu a gralha `ORBER_BY`, a ordenação passou a ser aplicada a uma query com `COUNT()`, e o PostgreSQL recusou-a. Dois pontos repetiam a ronda anterior.

| Ponto | Classe | O que o apanha agora |
|---|---|---|
| Comentário de convidado ou de membro apagado dá avisos | autor apagado | fluxos (autor apagado) |
| `parent_id` alterado no pedido cria o álbum na árvore de outro membro | ids do pedido | `probe forms` (tamper), fluxos |
| Os convidados partilham o id 1: um convidado edita o que outro enviou | convidados | `review guest-owner`, fluxos (`guest2`) |
| Apagar um comentário verifica `c_edit` | permissão certa | fluxos (matriz de permissões) |
| Id inexistente dá avisos do PHP | linha que não existe | `probe params` |
| Emoji no MySQL dá erro de SQL | emoji | `review emoji`, `probe forms` no fórum MySQL |
| `COUNT()` com `ORDER BY` no PostgreSQL | SQL portável | `review count-order`, `review sql-array-key`, tudo no fórum PostgreSQL |

Informativos: migrações já lançadas alteradas (`review released-migration`), chaves de idioma que substituem as do core (`review lang-override`), chaves usadas e nunca definidas (`review lang-undefined`), `variable('mark', [])` sem tipo (`review untyped-array`), o "Não" das confirmações (`probe confirm`, `review confirm-cancel`), rotas de álbuns bloqueados (fluxos).

## phpBB Gallery 3.4.1 (recusada a seguir)

Origem, pelo `git blame` da 3.4.1 (`947b4d29c7`):
- **do código original (2014 a 2016)**: a maior parte, incluindo 5 dos 6 motivos de recusa;
- **criados por correções nossas** (o mesmo padrão da 3.4.0): o `NO_IMAGE` em bruto, da correção da 3.4.0; o "Não" no registo da Gallery, da correção da 3.4.1; os nomes com emoji que passam o comprimento da coluna, da correção dos emoji;
- **mexemos na linha e deixámos a falha**: a pesquisa sem a exclusão do "só amigos" (a correção da 3.4.0 reescreveu o filtro dos álbuns e manteve a lacuna).

Motivos de recusa:

| Ponto | Classe | O que o apanha agora |
|---|---|---|
| O top rated mostra imagens recusadas (só essa lista não filtra o estado) | filtro de estado em todas as listas | fluxos (recusar e ver cada lista) |
| A pesquisa e o índice mostram imagens de um álbum "só amigos" | áreas privadas nas listas | fluxos (`member2` pesquisa) |
| A avaliação falha com "The submitted form was invalid" quando os comentários estão desligados: o token só era criado no bloco do formulário dos comentários | token só num formulário | `probe forms` ("form refused"), fluxos (desligar os comentários e avaliar) |
| `DISALLOWED_EXTENSION` em bruto no envio; `NO_IMAGE` com HTTP 200; `INVALID_ALBUM` com HTTP 500 | chaves de idioma, linha que não existe | `probe params`, `smoke`, `review lang-undefined`, fluxos (enviar um SVG) |
| Nome de imagem maior do que a coluna (256 letras, 30 emoji, 40 `&`) dá erro de SQL | comprimento depois de escapado | fluxos |
| Apagar um álbum no UCP ou no ACP deixa comentários, avaliações, denúncias e subscrições; tirar a subscrição de uma linha vazia apaga as subscrições de álbuns (id 0) | o que fica ao apagar; ids vazios | fluxos (apagar o contentor), `lifecycle` |

Informativos (todos corrigidos na 3.4.1-release):
- o concurso aceitava avaliações fora do prazo, mostrava o autor fora da página do álbum e não gravava as datas editadas;
- cache de 30 s nos dados do utilizador (`review query-cache`);
- a opção "Permitir comentários" nunca era gravada;
- a pesquisa corria antes do teste da permissão;
- a mudança para o álbum pessoal não testava a permissão;
- nome de convidado sem multibyte (`review multibyte`);
- `strlen` na descrição (`review byte-length`);
- o campo de perfil e a estatística do álbum pessoal apagado ficavam desatualizados;
- inteiros do ACP sem mínimo (`review config-int`);
- `$perm_data` sem valor inicial;
- ficheiros a mais sem aviso;
- o hotlink comparava o URL inteiro em vez do host;
- `sizeof(false)` (`review count-row`);
- nome escapado duas vezes;
- o "Não" no registo (`review confirm-cancel`);
- `dE()` e `storeCaret()` (`review old-js`);
- o BBCode sem `app.php`;
- entradas ZIP com carateres especiais;
- limite de tamanho ×4×1,2;
- `$rowset` e `$process` sem definir;
- permissões de administrador fora dos formulários;
- notificações de moderador para todos;
- licença do JavaScript em falta;
- chaves `NO_CONTEST`, `NO_MIMETYPE_MATCHED`, `NO_EXTENSION_MATCHED` e `QUEUE_STATUS_3` por definir (`review lang-undefined`).

## O que fazer diferente

1. **Testar para partir**: os casos de cada extensão incluem os ataques e os casos limite, não só o caminho normal.
2. **Seguir fluxos, não padrões**: para cada ação, quem a pode fazer, se os ids voltam a ser verificados, o que acontece sem a linha, e com "Não".
3. **O ambiente não esconde erros**: MySQL e PostgreSQL, debug desligado, convidados e um segundo membro, não só o administrador em SQLite.
4. **As regras escritas são verificadas** (`review`), e cada recusa acrescenta regras e fluxos.
5. **Ler o ficheiro inteiro** em que se mexe, não só as linhas da tarefa.
6. **Uma correção é revista como código novo**: três pontos da 3.4.1 vieram de correções da 3.4.0.
