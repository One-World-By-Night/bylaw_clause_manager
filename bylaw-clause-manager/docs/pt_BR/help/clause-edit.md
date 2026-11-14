# Editar uma cláusula

Uma cláusula: o número, o texto, onde ela fica e a votação por trás dela.

## Quem pode usar

Administradores do site.

## Como chegar

wp-admin em council.owbn.net → **Bylaw Clauses** → **All Bylaw Clauses** → clique na cláusula, ou em **Add New Clause**.

## A tela

- **Title** - o número da cláusula com sublinhados, como `2_g_i`.
- O editor sob o título - o texto da cláusula.
- **Bylaw Clause Details**, abaixo do editor. Se estiver recolhido, clique em **Meta Boxes** no pé da tela.
  - **Bylaw Group** - o conjunto a que ela pertence.
  - **Parent Clause** - a cláusula sob a qual ela fica. Digite para procurar; cada opção mostra o começo do texto.
  - **Section ID** - o número que os leitores veem, como `2.g.i`.
  - **Tags** - palavras para agrupar cláusulas, separadas por vírgulas.
  - **Vote Metadata** - **Vote Date**, **Vote Reference** e **Vote URL**: a votação que criou ou mudou a cláusula.
- **Revisions** - todas as versões anteriores do texto da cláusula, para comparar ou restaurar.

## Tarefas comuns

### Acrescentar uma cláusula depois de uma votação

1. Clique em **Add New Clause**.
2. Digite o número dela como título, como `2_g_iv`.
3. Escreva o texto da cláusula.
4. Escolha o **Bylaw Group** e o **Parent Clause**, e digite o **Section ID**.
5. Preencha **Vote Date**, **Vote Reference** e **Vote URL**.
6. Clique em **Publish**.

### Mudar o texto de uma cláusula

1. Mude o texto.
2. Atualize o **Vote Metadata** para a votação que o mudou.
3. Clique em **Save**.

## Bom saber

- A página pública mostra o **Section ID**, não o título. Mantenha os dois iguais.
- Os leitores veem o registro da votação como um pequeno `[ref]` ao lado da cláusula.
- Salvar qualquer cláusula atualiza as páginas públicas do estatuto.

## Solução de problemas

- **A cláusula não aparece na página pública.** Ela ainda é um rascunho, ou o **Bylaw Group** dela está vazio.
- **A cláusula está no lugar errado.** O **Parent Clause** dela está errado.
- **A lista Parent Clause está vazia.** Escolha o **Bylaw Group** primeiro; a lista mostra as cláusulas desse grupo.

## Relacionados

- [Cláusulas do estatuto](clauses.md)
- [Ler o estatuto](displaying-bylaws.md)
- [Solução de problemas do estatuto](troubleshooting.md)
