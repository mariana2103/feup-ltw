<?php
if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
    $uploadDir = 'uploads/';
    $fileName = basename($_FILES['image']['name']);
    $uploadFile = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
        echo "Imagem enviada: " . $fileName;
    } else {
        echo "Erro ao mover ficheiro.";
    }
} else {
    echo "Nenhuma imagem recebida.";
}
?>
