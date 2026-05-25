<?php

declare(strict_types=1);

require __DIR__ . '/seguridad.php';
require __DIR__ . '/../incluye/bd.php';

// Solo administradores con sesion pueden eliminar reservas.
exigir_admin();

// Solo aceptamos POST porque este archivo borra datos de la base de datos.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: reservas.php');
    exit;
}

$reservaId = (int) ($_POST['reserva_id'] ?? 0);

if ($reservaId > 0) {
    $statement = $pdo->prepare('DELETE FROM reservas WHERE id = ?');
    $statement->execute([$reservaId]);
}

header('Location: reservas.php');
exit;
