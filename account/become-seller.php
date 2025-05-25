<?php
session_start();
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$errors = [];

// Processamento do formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bio        = trim($_POST['bio'] ?? '');
    $skillsArr  = $_POST['skills'] ?? [];       // array de strings
    $catsArr    = $_POST['categories'] ?? [];   // array de IDs

    // Validações
    if ($bio === '') {
        $errors[] = "A bio é obrigatória.";
    }
    if (!is_array($skillsArr) || count($skillsArr) === 0) {
        $errors[] = "Indica pelo menos uma skill.";
    }
    if (!is_array($catsArr) || count($catsArr) === 0) {
        $errors[] = "Seleciona pelo menos uma categoria favorita.";
    }

    // Remove erros duplicados, caso existam
    $errors = array_unique($errors);

    if (empty($errors)) {
        // Prepara dados para BD: transforma arrays em strings CSV
        $skillsCsv = implode(',', array_map('trim', $skillsArr));
        $catsCsv   = implode(',', array_map('intval', $catsArr));

        // Atualiza role para seller e outras colunas
        $sql = "UPDATE users
                   SET role = 'seller',
                       bio = ?,
                       skills = ?,
                       favorite_categories = ?,
                       is_profile_complete = 1,
                       updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$bio, $skillsCsv, $catsCsv, $userId]);

        // Atualiza variável de sessão para refletir status de vendedor
        $_SESSION['is_seller'] = true;

        // Redireciona para o dashboard do vendedor
        header("Location: ../profile/seller-dashboard.php");
        exit();
    }
}

// Se GET ou erros: carrega categorias para mostrar no formulário
$catsStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categoriesList = $catsStmt->fetchAll(PDO::FETCH_ASSOC);
?>

// GET ou erros: carrega categorias
$catsStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name");
$categoriesList = $catsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Passa a Seller | Freelance Marketplace</title>
    <link rel="stylesheet" href="../assets/css/become-seller.css">
</head>
<body>
    <?php include '../includes/nav.php'; ?>
    <div class="become-seller-tittle">
            <h1>Become a seller</h1>
        </div>
    <main class="become-seller">
        

        <?php if (!empty($errors)): ?>
            <div class="form-error">
                <?php foreach ($errors as $err): ?>
                    <p><?= htmlspecialchars($err) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form action="become-seller.php" method="post">
            <div class="form-group">
                <label for="bio">Bio Profissional</label>
                <textarea name="bio" id="bio" rows="4" required><?= htmlspecialchars($_POST['bio'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label for="skill-input">Skills (Enter para adicionar)</label>
                <div id="skill-tags" class="tags-container"></div>
                <input type="text" id="skill-input" placeholder="Ex: PHP, JavaScript" autocomplete="off">
            </div>

            <div class="form-group">
                <label for="category-input">Categorias de Trabalho</label>
                <div id="category-tags" class="tags-container"></div>
                <input list="cats" id="category-input" placeholder="Escreve ou escolhe e pressiona Enter">
                <datalist id="cats">
                    <?php foreach ($categoriesList as $cat): ?>
                        <option data-id="<?= $cat['id'] ?>" value="<?= htmlspecialchars($cat['name']) ?>"></option>
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="form-group">
                <button type="submit">Confirmar como Seller</button>
            </div>
        </form>
    </main>

    <?php include '../includes/footer.php'; ?>

    <script>
    (function(){
        // Skills picker
        const inputSkills = document.getElementById('skill-input');
        const tagsSkills  = document.getElementById('skill-tags');
        const chosenSkills = new Set();

        function addSkillTag(val) {
            const skill = val.trim();
            if (!skill || chosenSkills.has(skill)) return;
            const tag = document.createElement('span');
            tag.className = 'tag';
            tag.dataset.skill = skill;
            tag.innerHTML = `${skill}<span class="remove">&times;</span>`;
            tagsSkills.appendChild(tag);
            chosenSkills.add(skill);
            const hidden = document.createElement('input');
            hidden.type = 'hidden'; hidden.name = 'skills[]'; hidden.value = skill;
            hidden.id = 'skill-'+skill;
            tagsSkills.appendChild(hidden);
            inputSkills.value = '';
        }
        inputSkills.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); addSkillTag(inputSkills.value); }
        });
        tagsSkills.addEventListener('click', e => {
            if (!e.target.classList.contains('remove')) return;
            const tag = e.target.closest('.tag');
            const skill = tag.dataset.skill;
            tag.remove(); document.getElementById('skill-'+skill)?.remove(); chosenSkills.delete(skill);
        });

        // Categories picker
        const inputCats = document.getElementById('category-input');
        const tagsCats  = document.getElementById('category-tags');
        const options   = Array.from(document.querySelectorAll('#cats option'));
        const chosenCat = new Set();

        function addCatTag(val) {
            const option = options.find(o => o.value === val);
            if (!option) { alert('Categoria inválida'); inputCats.value=''; return; }
            const id = option.dataset.id;
            if (chosenCat.has(id)) { inputCats.value=''; return; }
            const tag = document.createElement('span');
            tag.className = 'tag'; tag.dataset.id = id;
            tag.innerHTML = `${val}<span class="remove">&times;</span>`;
            tagsCats.appendChild(tag); chosenCat.add(id);
            const hidden = document.createElement('input');
            hidden.type = 'hidden'; hidden.name = 'categories[]'; hidden.value = id;
            hidden.id = 'cat-'+id; tagsCats.appendChild(hidden);
            inputCats.value = '';
        }
        inputCats.addEventListener('keydown', e => {
            if (e.key === 'Enter') { e.preventDefault(); addCatTag(inputCats.value); }
        });
        tagsCats.addEventListener('click', e => {
            if (!e.target.classList.contains('remove')) return;
            const tag = e.target.closest('.tag');
            const id  = tag.dataset.id;
            tag.remove(); document.getElementById('cat-'+id)?.remove(); chosenCat.delete(id);
        });
    })();
    </script>
</body>
</html>
