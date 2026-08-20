<?php

$host = "localhost";
$user = "root";
$password = "";
$database = "crud_aula";

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
	die('Erro na conexão: ' . $conn->connect_error);
}

// CSRF token
if (!isset($_SESSION['token'])) {
	$_SESSION['token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['token'];

function e($str)
{
	return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Criar usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cadastrar'])) {
	if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['token']) {
		die('Requisição inválida (token).');
	}

	$nome = trim((string) ($_POST['nome'] ?? ''));
	$email = trim((string) ($_POST['email'] ?? ''));

	if ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$_SESSION['flash'] = 'Nome ou e-mail inválido.';
		header('Location: index.php');
		exit;
	}

	$sql = 'INSERT INTO usuarios (nome, email) VALUES (?, ?)';
	if ($stmt = $conn->prepare($sql)) {
		$stmt->bind_param('ss', $nome, $email);
		$stmt->execute();
		$stmt->close();
	} else {
		error_log('Prepare failed: ' . $conn->error);
	}

	header('Location: index.php');
	exit;
}

// Editar usuário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar'])) {
	if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['token']) {
		die('Requisição inválida (token).');
	}

	$id = (int) ($_POST['id'] ?? 0);
	$nome = trim((string) ($_POST['nome'] ?? ''));
	$email = trim((string) ($_POST['email'] ?? ''));

	if ($id <= 0 || $nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$_SESSION['flash'] = 'Dados inválidos para edição.';
		header('Location: index.php');
		exit;
	}

	$sql = 'UPDATE usuarios SET nome = ?, email = ? WHERE id = ?';
	if ($stmt = $conn->prepare($sql)) {
		$stmt->bind_param('ssi', $nome, $email, $id);
		$stmt->execute();
		$stmt->close();
	} else {
		error_log('Prepare failed: ' . $conn->error);
	}

	header('Location: index.php');
	exit;
}

// Excluir usuário (via GET com token)
if (isset($_GET['excluir'])) {
	$id = (int) $_GET['excluir'];
	$reqToken = $_GET['token'] ?? '';

	if ($id > 0 && hash_equals($_SESSION['token'], $reqToken)) {
		$sql = 'DELETE FROM usuarios WHERE id = ?';
		if ($stmt = $conn->prepare($sql)) {
			$stmt->bind_param('i', $id);
			$stmt->execute();
			$stmt->close();
		} else {
			error_log('Prepare failed: ' . $conn->error);
		}
	}

	header('Location: index.php');
	exit;
}

// Buscar usuário para edição (se aplicável)
$editUser = null;
if (isset($_GET['editar'])) {
	$editId = (int) $_GET['editar'];
	if ($editId > 0) {
		$sql = 'SELECT id, nome, email FROM usuarios WHERE id = ? LIMIT 1';
		if ($stmt = $conn->prepare($sql)) {
			$stmt->bind_param('i', $editId);
			$stmt->execute();
			$res = $stmt->get_result();
			$editUser = $res->fetch_assoc();
			$stmt->close();
		}
	}
}

// Buscar todos usuários
$sql = 'SELECT id, nome, email FROM usuarios ORDER BY id DESC';
$resultado = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>CRUD de Usuários</title>
</head>
<body>
	<h1>Cadastro de Usuários</h1>

	<?php if (!empty($_SESSION['flash'])): ?>
		<p style="color:red"><?= e($_SESSION['flash']) ?></p>
		<?php unset($_SESSION['flash']); ?>
	<?php endif; ?>

	<form method="POST" action="index.php">
		<input type="hidden" name="token" value="<?= e($token) ?>">
		<?php if ($editUser): ?>
			<input type="hidden" name="id" value="<?= e($editUser['id']) ?>">
		<?php endif; ?>

		<label>Nome:</label>
		<input type="text" name="nome" required value="<?= e($editUser['nome'] ?? '') ?>">
		<br><br>

		<label>E-mail:</label>
		<input type="email" name="email" required value="<?= e($editUser['email'] ?? '') ?>">
		<br><br>

		<?php if ($editUser): ?>
			<button type="submit" name="editar">Salvar alterações</button>
			<a href="index.php">Cancelar</a>
		<?php else: ?>
			<button type="submit" name="cadastrar">Cadastrar</button>
		<?php endif; ?>
	</form>

	<h2>Usuários cadastrados</h2>
	<table border="1" cellpadding="6" cellspacing="0">
		<tr>
			<th>ID</th>
			<th>Nome</th>
			<th>E-mail</th>
			<th>Ações</th>
		</tr>
		<?php if ($resultado && $resultado->num_rows > 0): ?>
			<?php while ($usuario = $resultado->fetch_assoc()): ?>
				<tr>
					<td><?= e($usuario['id']) ?></td>
					<td><?= e($usuario['nome']) ?></td>
					<td><?= e($usuario['email']) ?></td>
					<td>
						<a href="index.php?editar=<?= e($usuario['id']) ?>">Editar</a>
						&nbsp;|&nbsp;
						<a href="index.php?excluir=<?= e($usuario['id']) ?>&token=<?= e($token) ?>" onclick="return confirm('Confirma exclusão deste usuário?');">Excluir</a>
					</td>
				</tr>
			<?php endwhile; ?>
			<?php $resultado->free(); ?>
		<?php else: ?>
			<tr><td colspan="4">Nenhum usuário cadastrado.</td></tr>
		<?php endif; ?>
	</table>

	<?php $conn->close(); ?>
</body>
</html>