<?php
require_once __DIR__ . '/../src/banco.php';

$banco = conectarMysql();
criarTabelaApontamentos($banco);

$mensagemSucesso = '';
$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    try {
        if ($acao === 'cadastrar') {
            registrarApontamento(
                $banco,
                (int) ($_POST['funcionario'] ?? 0),
                trim($_POST['data'] ?? ''),
                trim($_POST['duracao'] ?? ''),
                $_POST['descricao'] ?? ''
            );
            $mensagemSucesso = 'Apontamento cadastrado com sucesso!';
        } elseif ($acao === 'editar') {
            editarApontamento(
                $banco,
                (int) ($_POST['id'] ?? 0),
                trim($_POST['duracao'] ?? ''),
                $_POST['descricao'] ?? ''
            );
            $mensagemSucesso = 'Apontamento atualizado com sucesso!';
        } elseif ($acao === 'excluir') {
            excluirApontamento($banco, (int) ($_POST['id'] ?? 0));
            $mensagemSucesso = 'Apontamento excluído com sucesso!';
        }
    } catch (InvalidArgumentException $erro) {
        $mensagemErro = $erro->getMessage();
    }
}

$apontamentos = listarApontamentos($banco);

$editando = null;
if (isset($_GET['editar']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $idEditar = (int) $_GET['editar'];
    foreach ($apontamentos as $item) {
        if ((int) $item['id'] === $idEditar) {
            $editando = $item;
            break;
        }
    }
}

function e(string|int $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Controle de Apontamentos</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 820px; margin: 30px auto; padding: 0 16px; color: #222; }
        h1 { margin-bottom: 4px; }
        .subtitulo { color: #666; margin-top: 0; }
        .caixa { border: 1px solid #ddd; border-radius: 6px; padding: 16px; margin-bottom: 20px; background: #fafafa; }
        label { display: block; font-weight: bold; margin-top: 10px; }
        input[type="number"], input[type="date"], input[type="text"] {
            width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box;
        }
        button, .link-btn {
            margin-top: 12px; padding: 8px 14px; cursor: pointer; border: none;
            border-radius: 4px; background: #2563eb; color: #fff; text-decoration: none; font-size: 14px;
        }
        .btn-cancelar { background: #6b7280; margin-left: 6px; }
        .btn-editar { background: #d97706; padding: 5px 10px; margin-top: 0; }
        .btn-excluir { background: #dc2626; padding: 5px 10px; margin-top: 0; }
        .sucesso { background: #dcfce7; border: 1px solid #86efac; color: #166534; padding: 10px; border-radius: 4px; margin-bottom: 16px; }
        .erro { background: #fee2e2; border: 1px solid #fca5a5; color: #991b1b; padding: 10px; border-radius: 4px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f3f4f6; }
        .acoes { white-space: nowrap; }
        .acoes form { display: inline; }
    </style>
</head>
<body>
    <h1>Controle de Apontamentos</h1>
    <p class="subtitulo">CRUD simples em PHP + MySQL via Docker Compose (Seg-Qui: 540 min | Sex: 480 min)</p>

    <?php if ($mensagemSucesso !== ''): ?>
        <div class="sucesso"><?= e($mensagemSucesso) ?></div>
    <?php endif; ?>

    <?php if ($mensagemErro !== ''): ?>
        <div class="erro"><?= e($mensagemErro) ?></div>
    <?php endif; ?>

    <div class="caixa">
        <h2><?= $editando ? 'Editar Apontamento #' . e($editando['id']) : 'Novo Apontamento' ?></h2>

        <form method="post" action="/">
            <input type="hidden" name="acao" value="<?= $editando ? 'editar' : 'cadastrar' ?>">

            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= e($editando['id']) ?>">
                <p><strong>Funcionário:</strong> <?= e($editando['funcionario']) ?> | <strong>Data:</strong> <?= e($editando['data']) ?></p>
            <?php else: ?>
                <label for="funcionario">ID do Funcionário</label>
                <input type="number" id="funcionario" name="funcionario" min="1" value="1" required>

                <label for="data">Data</label>
                <input type="date" id="data" name="data" value="2026-11-26" required>
            <?php endif; ?>

            <label for="duracao">Duração (minutos)</label>
            <input type="number" id="duracao" name="duracao" min="1" value="<?= $editando ? e($editando['duracao']) : '' ?>" required>

            <label for="descricao">Descrição</label>
            <input type="text" id="descricao" name="descricao" value="<?= $editando ? e($editando['descricao']) : '' ?>" required>

            <button type="submit"><?= $editando ? 'Salvar alterações' : 'Cadastrar' ?></button>
            <?php if ($editando): ?>
                <a href="/" class="link-btn btn-cancelar">Cancelar</a>
            <?php endif; ?>
        </form>
    </div>

    <h2>Apontamentos Cadastrados</h2>

    <?php if (count($apontamentos) === 0): ?>
        <p>Nenhum apontamento cadastrado ainda.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Funcionário</th>
                    <th>Data</th>
                    <th>Duração (min)</th>
                    <th>Descrição</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($apontamentos as $item): ?>
                    <tr>
                        <td><?= e($item['id']) ?></td>
                        <td><?= e($item['funcionario']) ?></td>
                        <td><?= e($item['data']) ?></td>
                        <td><?= e($item['duracao']) ?></td>
                        <td><?= e($item['descricao']) ?></td>
                        <td class="acoes">
                            <a href="/?editar=<?= e($item['id']) ?>" class="link-btn btn-editar">Editar</a>
                            <form method="post" action="/" onsubmit="return confirm('Excluir este apontamento?');">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                                <button type="submit" class="btn-excluir">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
