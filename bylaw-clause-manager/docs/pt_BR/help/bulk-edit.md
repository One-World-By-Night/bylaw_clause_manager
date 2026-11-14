# Bulk Edit

Renumerar uma seção, tirar uma cláusula e subir as que vêm depois dela, ou pôr as cláusulas de volta sob as cláusulas-mães que os títulos indicam, sem editar cada cláusula à mão.

## Quem pode usar

Administradores do site.

## Como chegar

wp-admin → **Bylaw Clauses** → **Bulk Edit** (a tela se chama **Bulk Edit Bylaw Clauses**).

## A tela

**Bulk Rename Clauses**

- **Bylaw Group**, **Current Title Prefix** (como `10_c`) e **New Title Prefix** (como `10_d`).
- **Preview Changes** lista toda cláusula que seria renomeada, de **Current Title** para **New Title**, com o **Section ID** e o **Parent** dela.
- **Execute Rename** faz a mudança. Não dá para desfazer.

**Fix Parents from Titles**

- Escolha um **Bylaw Group** e clique em **Preview Parent Fixes**: toda cláusula cuja cláusula-mãe não combina com o título, com o **Parent now** e o **New parent** dela. `2_g_i` fica sob `2_g`.
- **Apply Parent Fixes** faz essas mudanças, depois que você confirma.

**Browse Clauses**

- Escolha um grupo e, se quiser, o começo de um título, e depois **Filter**.
- Uma linha por cláusula, com **Delete & Renumber…** em **Actions**.

**Delete Clause & Renumber Siblings**

- Mostra a cláusula a apagar, e cada cláusula seguinte no mesmo nível que volta uma posição, levando consigo as subcláusulas dela.
- **Confirm: Delete & Renumber** manda a cláusula para a lixeira e renumera as demais.

## Tarefas comuns

### Renumerar uma seção

1. Escolha o **Bylaw Group**.
2. Digite o **Current Title Prefix** e o **New Title Prefix**.
3. Clique em **Preview Changes** e leia a lista.
4. Clique em **Execute Rename**.

### Pôr as cláusulas de um grupo de volta sob as cláusulas-mães certas

1. Em **Fix Parents from Titles**, escolha o **Bylaw Group**.
2. Clique em **Preview Parent Fixes** e leia a lista.
3. Clique em **Apply Parent Fixes** e confirme.

### Apagar uma cláusula e fechar o vazio

1. Em **Browse Clauses**, ache a cláusula e clique em **Delete & Renumber…**.
2. Leia quais cláusulas vão se mover.
3. Clique em **Confirm: Delete & Renumber**.

## Bom saber

- Uma renomeação muda o título de cada cláusula e o **Section ID** dela juntos; o preview mostra os dois.
- **Delete & Renumber** não apaga uma cláusula que tem subcláusulas. Apague ou mova as subcláusulas primeiro.
- A cláusula apagada vai para a lixeira, então pode ser restaurada, mas a renumeração não é desfeita com ela.
- **Fix Parents from Titles** olha só dentro do grupo que você escolhe. Uma cláusula cujo título da cláusula-mãe não está no grupo, ou é de duas cláusulas ali, fica como está; o preview as conta.
- Corrigir as cláusulas-mães não se desfaz num clique só; leia o preview primeiro.

## Solução de problemas

- **"No clauses found with prefix …"** Confira o grupo e digite o prefixo com sublinhados.
- **"Conflict: … would become … which already exists."** Já existe uma cláusula com o número novo. Tire-a do caminho primeiro.
- **"… has … sub-clause(s). Delete or move them first"** A cláusula ainda tem filhas.
- **"… has a non-sequential section ID … and can't be auto-renumbered."** O número dessa cláusula não segue a sequência; renumere-a à mão.

## Relacionados

- [Cláusulas do estatuto](clauses.md)
- [Editar uma cláusula](clause-edit.md)
- [Solução de problemas do estatuto](troubleshooting.md)
