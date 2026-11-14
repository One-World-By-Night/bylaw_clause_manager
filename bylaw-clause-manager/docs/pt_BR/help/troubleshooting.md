# Solução de problemas do estatuto

Soluções para o que mais dá errado com o estatuto: cláusulas no lugar errado, páginas desatualizadas e renumeração que não roda.

## Quem pode usar

Administradores do site, menos as últimas entradas, que são para quem lê o estatuto.

## Como chegar

A maioria das soluções começa em wp-admin em council.owbn.net → **Bylaw Clauses**.

## A tela

A maioria das soluções usa [Cláusulas do estatuto](clauses.md), [Editar uma cláusula](clause-edit.md) e [Bulk Edit](bulk-edit.md).

## Tarefas comuns

### Pôr uma cláusula de volta no lugar

1. Em **All Bylaw Clauses**, ache-a com **Filter Title**.
2. Clique em **Quick Edit** e escolha o **Parent Clause** certo.
3. Clique em **Update**.

### Desfazer uma mudança no texto de uma cláusula

1. Abra a cláusula.
2. Abra **Revisions**, escolha a versão anterior e restaure-a.

## Bom saber

- As cláusulas se ordenam pelo título, então os títulos precisam seguir o mesmo padrão: `2`, `2_g`, `2_g_i`.
- As páginas públicas se atualizam sempre que uma cláusula é salva.

## Solução de problemas

- **As cláusulas estão fora de ordem.** Os títulos delas não seguem o padrão. Corrija os títulos, ou renumere a seção em [Bulk Edit](bulk-edit.md).
- **Uma cláusula está sob a errada.** O **Parent Clause** dela está errado; uma renomeação muda números, não cláusulas-mães. Para uma cláusula, use **Quick Edit**; para muitas, **Fix Parents from Titles** em [Bulk Edit](bulk-edit.md).
- **Uma cláusula não está na página pública.** Ela é um rascunho, ou não tem **Bylaw Group**.
- **Delete & Renumber recusa.** A cláusula tem subcláusulas, ou um número fora de sequência. A mensagem diz qual.
- **A busca na página pública não acha uma cláusula.** A busca olha o texto, não os números.
- **A página pública parece antiga.** Recarregue-a; ela se atualiza quando uma cláusula é salva.

## Relacionados

- [Cláusulas do estatuto](clauses.md)
- [Bulk Edit](bulk-edit.md)
- [Ler o estatuto](displaying-bylaws.md)
- [Visão geral do Bylaw Clause Manager](../overview.md)
