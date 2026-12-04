# O laboratório para este repositório (phpbbgallery, ramo 3.4)

Este repositório é a phpBB Gallery que vai para a CDB (3.4.x: `core`, `acpcleanup`, `acpimport`, `exif`). **Não tem laboratório próprio**: usa o do `gold-phpbb-ext` (`C:\Users\Leinad4Mind\Documents\GitHub\gold-phpbb-ext\.lab\lab.sh`), cuja documentação está no `.agents/AGENTS.md` desse repositório, secção "Testes (laboratório Docker)". A Gallery que o `gold` tem em `_forum/ext/phpbbgallery` é a 4.x. Para testar esta, aponta-se o laboratório para aqui.

## Pôr a 3.4 no laboratório

No `gold-phpbb-ext`, criar (ou acrescentar ao) `.lab/sources.txt`, que fica fora do git:

```
phpbbgallery/core C:/Users/Leinad4Mind/Documents/GitHub/phpbbgallery/core
phpbbgallery/exif C:/Users/Leinad4Mind/Documents/GitHub/phpbbgallery/exif
phpbbgallery/acpimport C:/Users/Leinad4Mind/Documents/GitHub/phpbbgallery/acpimport
phpbbgallery/acpcleanup C:/Users/Leinad4Mind/Documents/GitHub/phpbbgallery/acpcleanup
```

Depois, a partir da raiz do `gold-phpbb-ext`:

```
.lab/lab.sh up                                              # os fóruns passam a montar a cópia de sources.txt
.lab/lab.sh lifecycle 3.3.19 phpbbgallery/core              # apaga os dados da 4.x e instala a 3.4 de raiz
.lab/lab.sh lifecycle 3.3.19-mysql phpbbgallery/core
.lab/lab.sh lifecycle 3.3.19-postgres phpbbgallery/core
.lab/lab.sh check phpbbgallery/core                         # lint, compat, phpcs, phpstan, audit, review, epv desta cópia
.lab/lab.sh smoke 3.3.19 3.3.19-mysql 3.3.19-postgres phpbbgallery/core
.lab/lab.sh probe 3.3.19 3.3.19-mysql 3.3.19-postgres phpbbgallery/core
PROBE_DEBUG=off .lab/lab.sh probe 3.3.19-mysql phpbbgallery/core
.lab/lab.sh flows 3.3.19 3.3.19-mysql 3.3.19-postgres phpbbgallery/core
```

No fim, tirar as linhas do `sources.txt`, correr `.lab/lab.sh up` e o `lifecycle` outra vez, para os fóruns voltarem à 4.x.

- **Fóruns partilhados**: outras sessões usam estes fóruns com a 4.x, por isso é preciso avisar antes de trocar a cópia.
- **Os fluxos** são os do `gold` (`.lab/flows/phpbbgallery/core.mjs` e `core.setup.php`). Foram escritos para a 4.x. Na 3.4, os casos cujas páginas mudaram podem falhar por não encontrarem um campo: corrigir o seletor no fluxo (os dois ramos devem passar), não o caso.
- **Só o `review`, sem fóruns**: `php C:/Users/Leinad4Mind/Documents/GitHub/gold-phpbb-ext/.lab/qa/review.php core C:/Users/Leinad4Mind/Documents/GitHub/gold-phpbb-ext/_forum/language/en`, a partir da raiz deste repositório (o PHP do Herd chega para isto).
- **As migrações já lançadas**: `git diff --name-only 3.4.0 -- core/migrations` (ou a última tag publicada) não pode mostrar ficheiros alterados, só novos.
