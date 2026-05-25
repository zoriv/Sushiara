<?php

declare(strict_types=1);

require __DIR__ . '/seguridad.php';
require __DIR__ . '/../incluye/bd.php';

// Solo administradores con sesion pueden eliminar pedidos.
exigir_admin();

// Solo aceptamos POST porque este archivo borra datos de la base de datos.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pedidos.php');
    exit;
}

$pedidoId = (int) ($_POST['pedido_id'] ?? 0);

if ($pedidoId > 0) {
    // Usamos una transaccion para borrar el pedido y sus lineas como una sola operacion.
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare('DELETE FROM detalles_pedido WHERE pedido_id = ?');
        $statement->execute([$pedidoId]);

        $statement = $pdo->prepare('DELETE FROM pedidos WHERE id = ?');
        $statement->execute([$pedidoId]);

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
    }
}

header('Location: pedidos.php');
exit;
