# Erros encontrados

## Três erros de sintaxe/execução

1. Erro de sintaxe por ponto-e-vírgula ausente — Exemplo: falta `;` após chamadas como `$stmt->bind_param(...)` e `$resultado = $conn->query($sql)` causando parse error.
2. Tags PHP/loop e acesso a array incorretos — Ex.: uso de `<? php` (com espaço), loop mal formado em `while`, e `<?= $usuario'email ] ?>` com acesso inválido a array, causando erros de execução/parse.
3. HTML e marcação quebrada — várias tags estavam com nomes ou fechamentos inválidos (`<! DOCTYPE html>`, `bodv`, `</buttons`, `<t`), o que fazia a página renderizar incorretamente e impedir o envio/recepção adequados dos formulários.

## Falha de segurança

Os valores vindos do banco eram ecoados diretamente no HTML sem escape, permitindo possibilidade de Cross-Site Scripting (XSS). Também não havia validação/sanitização consistente de `$_POST`/`$_GET` e ausência de proteção contra CSRF.

## Como cada problema foi corrigido

1. Pontos-e-vírgula ausentes: inseridos `;` onde faltavam para evitar parse errors e garantir execução sequencial correta.

2. PHP/loop/array: corrigidos todos os blocos PHP para usar `<?php` corretamente; reescrito o loop de exibição para `while ($usuario = $resultado->fetch_assoc()) { ... }`; ajustado o acesso ao array para `<?= $usuario['email'] ?>`.

3. HTML inválido: substituídas as tags por markup válido — `<!DOCTYPE html>`, `<html lang="pt-br">`, `<head>`, `<body>`, `<form method="POST">`, correções em `<input>`, `<button>`, `<table>` e seus fechamentos.

4. Falha de segurança (XSS): ao exibir dados do banco passou-se a usar `htmlspecialchars($usuario['campo'], ENT_QUOTES, 'UTF-8')` ou `<?= htmlspecialchars($usuario['campo'], ENT_QUOTES, 'UTF-8') ?>` para escapar saídas. Também recomendado validar e sanitizar entradas e implementar tokens CSRF para formulários.

5. Robustez adicional: verificação do retorno de `prepare()`/`execute()` e fechamento de statements (`$stmt->close()`) e conexão (`$conn->close()`) quando apropriado; remoção de texto lixo/garbage do arquivo.
