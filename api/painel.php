<?php
session_start();
require_once __DIR__ . '/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$stmt_alunos = $pdo->query("SELECT COUNT(*) AS total FROM alunos");
$total_alunos = $stmt_alunos->fetch(PDO::FETCH_ASSOC)['total'];

$hoje = date('Y-m-d');
$stmt_fichas = $pdo->prepare("
    SELECT f.*, a.nome AS aluno_nome 
    FROM fichas f 
    LEFT JOIN alunos a ON f.aluno_id = a.id 
    WHERE f.data_vencimento < :hoje 
    ORDER BY f.data_vencimento ASC
");
$stmt_fichas->execute(['hoje' => $hoje]);
$lista_fichas_vencidas = $stmt_fichas->fetchAll(PDO::FETCH_ASSOC);
$fichas_vencidas = count($lista_fichas_vencidas);

// Buscar contagem de feedbacks recebidos
try {
    $stmt_feedbacks = $pdo->query("SELECT COUNT(*) AS total FROM feedback_treino");
    $total_feedbacks = $stmt_feedbacks->fetch(PDO::FETCH_ASSOC)['total'];
} catch (PDOException $e) {
    $total_feedbacks = 0;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel - Corpo e Forma</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    
    <style>
        body { background-color: #121212; color: #ffffff; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; }
        .sidebar { background-color: #1e1e1e; min-height: 100vh; width: 250px; box-shadow: 2px 0 10px rgba(0,0,0,0.5); }
        .nav-link { color: #aaaaaa; margin-bottom: 5px; border-radius: 8px; padding: 10px 15px; transition: 0.3s; }
        .nav-link:hover, .nav-link.active { background-color: #f97316; color: #ffffff; font-weight: bold; }
        
        .card-dash { background-color: #1e1e1e; border: none; border-left: 4px solid #f97316; border-radius: 10px; transition: transform 0.2s; }
        .card-dash:hover { transform: translateY(-3px); }
        .card-clicavel { cursor: pointer; }
        
        .titulo-card { color: #e0e0e0; font-weight: 600; text-transform: uppercase; font-size: 0.85em; letter-spacing: 1px; }
    </style>
</head>
<body>

    <div class="d-flex">
        <div class="sidebar p-3 d-flex flex-column">
            <h4 class="text-center mt-3 mb-4" style="color: #f97316;">Corpo e Forma</h4>
            <hr style="border-color: #444;">
            
            <ul class="nav flex-column mb-auto">
                <li class="nav-item"><a href="painel.php" class="nav-link active">Início</a></li>
                <li class="nav-item"><a href="alunos.php" class="nav-link">Alunos</a></li>
                <li class="nav-item"><a href="professores.php" class="nav-link">Professores</a></li>
                <li class="nav-item"><a href="exercicios.php" class="nav-link">Exercícios</a></li>
                <li class="nav-item"><a href="fichas.php" class="nav-link">Fichas de Treino</a></li>
                <li class="nav-item"><a href="avaliacoes.php" class="nav-link">Avaliações Físicas</a></li>
                
                <li class="nav-item"><a href="ver_feedbacks.php" class="nav-link">Feedbacks</a></li>
            </ul>
            
            <hr style="border-color: #444;">
            <a href="index.php" class="nav-link text-danger text-center">Sair do Sistema</a>
        </div>
        
        <div class="content p-5 w-100">
            <h2>Bem-vindo, <?php echo $_SESSION['usuario_nome']; ?>!</h2>
            <p style="color: #aaaaaa;">Perfil de acesso: <strong><?php echo ucfirst($_SESSION['tipo_usuario']); ?></strong></p>
            
            <div class="row mt-5">
                <div class="col-md-4">
                    <div class="card card-dash p-4 mb-3 text-white">
                        <h6 class="titulo-card mb-2">Total de Alunos</h6>
                        <h3><?php echo $total_alunos; ?></h3> 
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-dash card-clicavel p-4 mb-3 text-white" data-bs-toggle="modal" data-bs-target="#modalFichasVencidas" title="Clique para ver os alunos com ficha vencida">
                        <h6 class="titulo-card mb-2">Fichas Vencidas</h6>
                        <h3><?php echo $fichas_vencidas; ?></h3>
                    </div>
                </div>

                <div class="col-md-4">
                    <a href="ver_feedbacks.php" style="text-decoration: none;">
                        <div class="card card-dash p-4 mb-3 text-white">
                            <h6 class="titulo-card mb-2">Feedbacks Recebidos</h6>
                            <h3><?php echo $total_feedbacks; ?></h3>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Fichas Vencidas -->
    <div class="modal fade" id="modalFichasVencidas" tabindex="-1" aria-labelledby="modalFichasVencidasLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content" style="background-color: #1e1e1e; color: #ffffff; border: 1px solid #333; border-radius: 12px;">
                <div class="modal-header" style="border-bottom: 1px solid #333;">
                    <h5 class="modal-title" id="modalFichasVencidasLabel" style="color: #f97316; font-weight: bold;">
                        <i class="bi bi-exclamation-circle me-2"></i>Alunos com Fichas Vencidas (<?php echo $fichas_vencidas; ?>)
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <?php if ($fichas_vencidas === 0): ?>
                        <p class="text-center mb-0 py-3" style="color: #aaaaaa;">Nenhuma ficha vencida no momento.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover align-middle mb-0" style="--bs-table-bg: #181818; --bs-table-border-color: #2e2e2e;">
                                <thead>
                                    <tr style="color: #f97316;">
                                        <th>Aluno</th>
                                        <th>Ficha</th>
                                        <th>Venceu em</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lista_fichas_vencidas as $f): ?>
                                        <?php 
                                            $nome_aluno = $f['aluno_nome'] ?? 'Aluno não identificado';
                                            $nome_ficha = $f['nome'] ?? ($f['titulo'] ?? ($f['objetivo'] ?? ('Ficha #' . $f['id'])));
                                            $data_venc = date('d/m/Y', strtotime($f['data_vencimento']));
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><?php echo htmlspecialchars($nome_aluno); ?></td>
                                            <td style="color: #cccccc;"><?php echo htmlspecialchars($nome_ficha); ?></td>
                                            <td class="text-danger fw-bold"><?php echo $data_venc; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer" style="border-top: 1px solid #333;">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
                    <a href="fichas.php" class="btn" style="background-color: #f97316; color: #ffffff; font-weight: bold;">
                        Ir para Fichas de Treino
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
