# O laboratório para este repositório (phpbbgallery, ramo 3.4)

Este repositório é a phpBB Gallery que vai para a CDB (3.4.x: `core`, `acpcleanup`, `acpimport`, `exif`). **Não tem laboratório próprio**: usa o do `gold-phpbb-ext` (`C:\Users\Leinad4Mind\Documents\GitHub\gold-phpbb-ext\.lab\lab.sh`), cuja documentação está no `.agents/AGENTS.md` desse repositório, secção "Testes (laboratório Docker)".

## Os fóruns da 3.4

O laboratório do `gold` tem três fóruns só para esta Gallery, com o `core` deste repositório montado pelo `.lab/sources.txt` (uma linha `phpbbgallery/core|C:/Users/Leinad4Mind/Documents/GitHub/phpbbgallery/core|3.3.19-g34 3.3.19-g34-mysql 3.3.19-g34-postgres`):

| Fórum | Base de dados | Endereço |
|---|---|---|
| `3.3.19-g34` | SQLite | http://localhost:6329/ |
| `3.3.19-g34-mysql` | MySQL 8 | http://localhost:7329/ |
| `3.3.19-g34-postgres` | PostgreSQL 16 | http://localhost:7429/ |

Nesses fóruns só a `phpbbgallery/core` está ativa. Os outros fóruns do `gold` têm a Gallery 4.x, e os testes da 3.4 não lhes tocam. As alterações a este repositório aparecem logo nos fóruns `-g34`, porque a pasta está montada.

A partir da raiz do `gold-phpbb-ext`:

```
.lab/lab.sh up 3.3.19-g34 3.3.19-g34-mysql 3.3.19-g34-postgres     # se não estiverem a correr
SOURCE_BOARD=3.3.19-g34 .lab/lab.sh check phpbbgallery/core           # lint, compat, phpcs, phpstan, audit, review, epv desta cópia
.lab/lab.sh lifecycle 3.3.19-g34 3.3.19-g34-mysql 3.3.19-g34-postgres phpbbgallery/core
.lab/lab.sh smoke 3.3.19-g34 3.3.19-g34-mysql 3.3.19-g34-postgres phpbbgallery/core
.lab/lab.sh probe 3.3.19-g34 3.3.19-g34-mysql 3.3.19-g34-postgres phpbbgallery/core
PROBE_DEBUG=off .lab/lab.sh probe 3.3.19-g34-mysql phpbbgallery/core
.lab/lab.sh flows 3.3.19-g34 3.3.19-g34-mysql 3.3.19-g34-postgres phpbbgallery/core
```

- **Os fluxos** são os do `gold`: `.lab/flows/phpbbgallery/core.mjs` (os casos) e `core.setup.php` (os álbuns "Flows open" e "Flows locked", os papéis e as permissões, sem flood e sem o CAPTCHA dos convidados). Servem a 3.4 e a 4.x: onde as páginas diferem (o envio rápido, a avaliação por estrelas ou por lista), o fluxo segue o caminho que a página oferece. Um caso novo para a 3.4 também tem de passar na 4.x.
- **Uma regressão por cada ponto de uma recusa**: os casos `CDB 3.4.0: …` e `CDB 3.4.1: …`. Um ponto novo de uma recusa passa a caso antes de ser dado como corrigido.
- **Só o `review`, sem fóruns**: `php C:/Users/Leinad4Mind/Documents/GitHub/gold-phpbb-ext/.lab/qa/review.php core C:/Users/Leinad4Mind/Documents/GitHub/gold-phpbb-ext/_forum/language/en`, a partir da raiz deste repositório (o PHP do Herd chega para isto).
- **As migrações já lançadas**: `git diff --name-only 3.4.0 -- core/migrations` (ou a última tag publicada) não pode mostrar ficheiros alterados, só novos.
- **O PHP e o phpBB mínimos** (phpBB 3.3.0, PHP 7.2): o `check` faz o lint com o PHP mínimo. Os fluxos só correm no 3.3.19; para o 3.3.0 acrescenta-se um fórum `3.3.0-g34` ao `BOARD_LIST` do `gold` e ao `sources.txt`.
