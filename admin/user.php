<?php
session_start();

// Bloquear acesso a não administradores
if (!isset($_SESSION['user_id']) || $_SESSION['is_admin'] != 1) {
    header("Location: /index.php");
    exit();
}

require_once '../config.php';

// Paginação
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

try {
    // Buscar utilizadores
    $stmt = $pdo->prepare("SELECT id, username, email, is_admin FROM users ORDER BY id DESC LIMIT :limit OFFSET :offset");
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Contar total de utilizadores
    $totalStmt = $pdo->query("SELECT COUNT(*) FROM users");
    $totalUsers = $totalStmt->fetchColumn();
    $totalPages = ceil($totalUsers / $limit);
} catch (PDOException $e) {
    die("Erro na base de dados: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>User Management</title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>

    <main class="admin-user">
        <h1 class="page-title">User Management</h1>

        <?php if (isset($_SESSION['msg'])): ?>
            <div class="alert-msg">
                <?= htmlspecialchars($_SESSION['msg']) ?>
                <?php unset($_SESSION['msg']); ?>
            </div>
        <?php endif; ?>

        <table class="styled-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Admin</th>
                    <th>Ação</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= htmlspecialchars($user['id']) ?></td>
                        <td><?= htmlspecialchars($user['username']) ?></td>
                        <td><?= htmlspecialchars($user['email']) ?></td>
                        <td><?= $user['is_admin'] ? 'Sim' : 'Não' ?></td>
                        <td>
                            <?php if (!$user['is_admin']): ?>
                                <form method="post" action="make_admin.php" onsubmit="return confirm('Are you sure you want to make this user an administrator?');">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <button class="action-btn" type="submit">Make Admin</button>
                                </form>
                            <?php else: ?>
                                <span class="already-admin">Already Admin</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>">&laquo; Previous</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?>" class="<?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>">Next &raquo;</a>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
