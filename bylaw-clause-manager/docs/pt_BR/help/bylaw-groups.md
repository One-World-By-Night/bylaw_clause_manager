# Grupos do estatuto

Os conjuntos do estatuto a que as cláusulas pertencem, como Character ou Membership.

## Quem pode usar

Administradores do site.

## Como chegar

wp-admin → **Bylaw Clauses** → **Bylaw Groups** (a tela se chama **Manage Bylaw Groups**).

## A tela

- Uma linha por grupo: o **Group Key** e o **Label**, com **Remove**.
- **Add Group** - uma linha vazia para um grupo novo.
- **Save Groups** guarda as mudanças.

## Tarefas comuns

### Acrescentar um grupo do estatuto

1. Clique em **Add Group**.
2. Digite um **Group Key** curto em minúsculas, como `membership`, e o **Label** dele, como Membership.
3. Clique em **Save Groups**.
4. Ponha `[render_bylaws group="membership"]` na página que deve mostrá-lo.

## Bom saber

- O **Group Key** é o que as cláusulas e as páginas usam. Mudá-lo ou tirá-lo deixa as cláusulas dele sem grupo.
- O **Label** é só o nome mostrado nas listas.

## Solução de problemas

- **As cláusulas de um grupo sumiram das listas.** A chave dele foi mudada ou removida. Ponha-a de volta exatamente como era.

## Relacionados

- [Cláusulas do estatuto](clauses.md)
- [Ler o estatuto](displaying-bylaws.md)
