<?php
/**
 * /api/produtos/listar.php - Listar Produtos
 * IMPORTANTE: Coloque em /Novamoda/api/produtos/listar.php
 */

header('Content-Type: application/json; charset=utf-8');

// Carregar config (2 níveis acima)
require_once '../../config.php';

try {
    // Query base
    $sql = "
        SELECT 
            p.id,
            p.nome,
            p.slug,
            p.descricao,
            p.preco,
            p.preco_antigo,
            p.estoque,
            p.imagem_principal,
            p.ativo,
            p.destaque,
            c.nome as categoria_nome,
            c.slug as categoria_slug,
            ROUND(COALESCE(AVG(a.nota), 0), 1) as nota_media,
            COUNT(DISTINCT a.id) as total_avaliacoes
        FROM produtos p
        LEFT JOIN categorias c ON p.categoria_id = c.id
        LEFT JOIN avaliacoes a ON p.id = a.produto_id AND a.aprovada = 1
        WHERE p.ativo = 1
    ";
    
    // Filtros opcionais
    $params = [];
    
    if (isset($_GET['categoria'])) {
        $sql .= " AND c.slug = ?";
        $params[] = $_GET['categoria'];
    }
    
    if (isset($_GET['busca'])) {
        $sql .= " AND (p.nome LIKE ? OR p.descricao LIKE ?)";
        $busca = '%' . $_GET['busca'] . '%';
        $params[] = $busca;
        $params[] = $busca;
    }
    
    $sql .= " GROUP BY p.id";
    
    // Ordenação
    $ordenacao = $_GET['ordenacao'] ?? 'id';
    switch($ordenacao) {
        case 'preco_asc':
            $sql .= " ORDER BY p.preco ASC";
            break;
        case 'preco_desc':
            $sql .= " ORDER BY p.preco DESC";
            break;
        case 'nome':
            $sql .= " ORDER BY p.nome ASC";
            break;
        default:
            $sql .= " ORDER BY p.id DESC";
    }
    
    // Limite
    $limite = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
    $sql .= " LIMIT ?";
    $params[] = $limite;
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $produtos = $stmt->fetchAll();
    
    // Formatar valores
    foreach ($produtos as &$produto) {
        $produto['preco'] = (float)$produto['preco'];
        $produto['preco_antigo'] = $produto['preco_antigo'] ? (float)$produto['preco_antigo'] : null;
        $produto['estoque'] = (int)$produto['estoque'];
        $produto['nota_media'] = (float)$produto['nota_media'];
        $produto['total_avaliacoes'] = (int)$produto['total_avaliacoes'];
    }
    
    // Resposta
    echo json_encode([
        'success' => true,
        'data' => $produtos,
        'total' => count($produtos)
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erro no servidor',
        'error' => $e->getMessage()
    ]);
}
?>