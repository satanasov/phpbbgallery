---
name: phpbb-cdb-review
description: Rever e testar uma extensão phpBB como a equipa de validação da CDB (phpBB.com) a testa, antes de uma release ou de uma submissão, ou quando é preciso analisar um relatório de recusa. Lê o código seguindo cada ação do princípio ao fim, corre o laboratório Docker (check com review, lifecycle, smoke, probe e os fluxos da extensão, em SQLite, MySQL e PostgreSQL, com debug ligado e desligado), escreve ou atualiza os fluxos de casos de uso reais da extensão, e entrega os achados no formato de um relatório de recusa. Usar quando se pede "testa como a CDB", "revê antes de submeter", "prepara a release", "analisa esta recusa", ou depois de corrigir os pontos de uma recusa.
---

# Revisão e testes ao estilo da CDB

O revisor da CDB não corre o EPV e o PHPStan: **lê o código e tenta partir a extensão num fórum real**. Reproduz cada caso em MySQL 8 e PostgreSQL 16, com o debug ligado e desligado; abre um segundo convidado num browser limpo; apaga um membro que tinha comentado; altera o valor de um select antes de submeter; abre as rotas à mão com ids que não existem; escreve emoji; carrega em "Não"; e compara com o código do core linha a linha.

Os nossos testes confirmavam o que acabámos de programar. Esta skill serve para **procurar o que falha**.

**O autor responde por todo o código submetido**, também pelo que é herdado. E uma correção abre muitas vezes um erro novo no caminho infeliz dessa mesma correção: das recusas da Gallery 3.4.0 e 3.4.1, três pontos foram criados por correções nossas (ver `references/denials.md`). **Cada linha alterada para corrigir um ponto volta a passar por esta revisão.**

## Passos

### 1. Ler os fluxos, não os padrões

Para **cada ação** da extensão (cada rota, módulo, formulário, ligação que muda alguma coisa, evento que escreve dados), seguir o código do princípio ao fim e responder a cada pergunta da lista de `references/checklist.md`. As mais importantes:

- **Quem a pode fazer?** O teste de permissão vem antes de qualquer leitura ou escrita? Usa a permissão certa (apagar ≠ editar)? E o dono do álbum pessoal, os amigos e os inimigos?
- **Os ids do pedido voltam a ser verificados?** `parent_id`, `album_id`, `user_id`, valores de select e campos escondidos podem ser mudados no browser.
- **E se a linha não existir?** Id 0, um id apagado, uma página depois da última. Tem de dar um 404 limpo, sem avisos do PHP nem chaves de idioma em bruto.
- **E se for um convidado?** Todos os convidados têm o user id `ANONYMOUS`, por isso comparar ids não chega: é preciso `is_registered`.
- **E se o autor já não existir?** O conteúdo de um membro apagado ou de um convidado.
- **E se o utilizador carregar em "Não"?** O `confirm_box()` volta a enviar o pedido sem o token do formulário original.
- **O texto aguenta emoji, aspas, `&` e `<b>`?** No MySQL, um emoji sem `utf8_encode_ucr()` dá erro de SQL. O limite de comprimento conta-se em carateres (`utf8_strlen`) e cabe na coluna depois de escapado.
- **O SQL corre nas quatro bases de dados?** Nada de `ORDER BY` com `COUNT()`, nem de `GROUP BY` incompleto. Usar `<>`.
- **O que fica para trás quando se apaga?** Comentários, avaliações, denúncias, subscrições, notificações e contadores.

Não rever só as linhas da tarefa: **ler o ficheiro inteiro** de cada ficheiro em que se mexe.

### 2. Correr o laboratório

Ver em `references/lab.md` onde está o laboratório deste repositório e como se apontam os comandos para a extensão. Pela ordem:

1. **`check <ext>`**: lint no PHP mínimo e no mais recente, PHPCompatibility, padrão de código, PHPStan, `composer audit`, **`review`** e EPV.
   - O `review` procura no código as classes de erro já recusadas (`.lab/qa/review.php`) e as migrações já lançadas que foram alteradas.
   - Cada `WARN` do `review` é um sítio a ler: decidir se é um erro e anotar porquê.
2. **`lifecycle <ext>`**: ativar, desativar, apagar os dados e voltar a ativar, pela CLI e pelo ACP, em SQLite, MySQL e PostgreSQL. Nada pode ficar para trás.
3. **`smoke <ext>`**: as páginas como convidado, membro e administrador, e a recusa das páginas a quem não tem acesso.
4. **`probe <ext>`**: o que o revisor faz à mão.
   - As rotas com ids que não existem e as páginas depois da última.
   - O "Não" em cada confirmação.
   - Cada formulário enviado com emoji, aspas e HTML, e outra vez com selects e ids alterados.
   - O ACP aberto por um moderador.

   Correr também com **`PROBE_DEBUG=off`** e nos fóruns **MySQL e PostgreSQL**. O `probe` muda os dados do fórum.
5. **`flows <ext>`**: os casos de uso da extensão (passo 3), nos mesmos fóruns.

Um `FAIL` do laboratório nunca se ignora. Um `WARN` corrige-se, ou fica escrito porque não é um erro.

### 3. Escrever os fluxos da extensão

O laboratório só testa a sério o que tem dados e casos pensados para a extensão. Cada extensão tem um ficheiro `.lab/flows/<vendor>/<ext>.mjs` com os seus casos de uso, escritos como um utilizador real os faria, pela interface (API e modelo em `references/flows.md`). Uma extensão sem fluxos não está pronta para release (`flows --missing` lista-as).

Os casos cobrem, para a extensão em causa:

- **O caminho normal**, de ponta a ponta: criar, ver, editar, apagar, com os dados criados pela própria interface.
- **Cada papel**: convidado, segundo convidado, membro, segundo membro (dono de outro conteúdo), moderador e administrador. Cada um deve poder o que deve, e ser recusado no resto.
- **Os casos limite**:
  - o autor apagado;
  - o conteúdo de um convidado;
  - um álbum, fórum ou tópico vazio ou bloqueado;
  - à espera de aprovação;
  - as opções do ACP desligadas (ex.: comentários desligados com as avaliações ligadas).
- **Os ataques**:
  - ids e selects alterados;
  - a rota aberta diretamente sem permissão;
  - emoji e XSS nos campos;
  - "Não" e "Sim" nas confirmações.
- **Uma regressão por cada ponto de recusa**: o caso reproduz os passos do relatório.

### 4. Cada achado é uma correção, uma regressão e uma procura

- Corrigir. Um commit por problema, com as regras de commits do repositório.
- Acrescentar aos fluxos o caso que o teria apanhado.
- **Procurar o mesmo padrão no repositório inteiro** (`grep`) e corrigir as outras ocorrências. O revisor costuma encontrar a segunda.
- Se o padrão se pode detetar no código, acrescentar uma regra a `.lab/qa/review.php`.

### 5. Entregar como um relatório de recusa

Para cada achado, como o revisor o escreve (exemplos em `references/denials.md`):

- `ficheiro:linha` e o código;
- os passos para o reproduzir num fórum real, e o que se vê;
- a sugestão de correção;
- a classificação: **REASON FOR DENIAL** (segurança, permissões, dados perdidos, erro visível, SQL que falha numa base de dados suportada) ou **INFORMATIONAL** (o resto).

No fim, o que foi testado, em que fóruns, com debug ligado e desligado, e com que resultado.

### 6. Uma segunda leitura antes de submeter

Antes de submeter à CDB ou de publicar uma release, fazer esta revisão **numa sessão que não escreveu o código** (um subagente sem o contexto da implementação), só com esta skill, a lista e o código. Quem escreveu tende a confirmar o que fez.
