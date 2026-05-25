<?php

declare(strict_types=1);

require __DIR__ . '/seguridad.php';
require __DIR__ . '/../incluye/bd.php';

// Solo administradores con sesion pueden cambiar estados.
exigir_admin();

// Preparamos la columna entregado_en por si la base de datos aun no la tenia.
$columnas = $pdo->query("SHOW COLUMNS FROM pedidos LIKE 'entregado_en'")->fetchAll();
if (count($columnas) === 0) {
    $pdo->exec('ALTER TABLE pedidos ADD COLUMN entregado_en DATETIME NULL AFTER estado');
}

// Solo aceptamos POST porque este archivo modifica datos.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pedidos.php');
    exit;
}

$pedidoId = (int) ($_POST['pedido_id'] ?? 0);
$estado = trim((string) ($_POST['estado'] ?? ''));

// Estados permitidos segun el ENUM de la tabla pedidos.
$estadosPermitidos = ['pendiente', 'preparando', 'listo', 'enviado', 'entregado', 'cancelado'];

if ($pedidoId > 0 && in_array($estado, $estadosPermitidos, true)) {
    if ($estado === 'cancelado') {
        // Si el administrador marca el pedido como cancelado, se elimina el pedido completo.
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
    } elseif ($estado === 'entregado') {
        // Guardamos cuando se entrego para poder limpiarlo automaticamente tras 24 horas.
        $statement = $pdo->prepare('UPDATE pedidos SET estado = ?, entregado_en = COALESCE(entregado_en, NOW()) WHERE id = ?');
        $statement->execute([$estado, $pedidoId]);
    } else {
        // Si vuelve a otro estado, quitamos entregado_en para que no se borre por error.
        $statement = $pdo->prepare('UPDATE pedidos SET estado = ?, entregado_en = NULL WHERE id = ?');
        $statement->execute([$estado, $pedidoId]);
    }
}

header('Location: pedidos.php');
exit;