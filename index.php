<?php
session_start();
require 'conexion.php';

// ===================== FUNCIONES =====================
function validarCampo($campo, $nombre, $filtro = null)
{
    if (empty($_POST[$campo])) throw new Exception("$nombre no proporcionado.");
    $valor = trim($_POST[$campo]);
    if ($filtro && !filter_var($valor, $filtro)) throw new Exception("$nombre inválido.");
    return strip_tags($valor);
}

// ===================== INSERTAR =====================
if (isset($_POST['accion']) && $_POST['accion'] === 'agregar') {
    try {
        $stmt = $conexion->prepare("INSERT INTO proyectos 
            (nombre_proyecto, nombre_contacto, email_contacto, fecha_inicio, fecha_termino, presupuesto, prioridad) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            validarCampo('nombre_proyecto', 'Nombre del proyecto'),
            validarCampo('nombre_contacto', 'Nombre del contacto'),
            validarCampo('email_contacto', 'Email de contacto', FILTER_VALIDATE_EMAIL),
            validarCampo('fecha_inicio', 'Fecha de inicio'),
            validarCampo('fecha_termino', 'Fecha de término'),
            validarCampo('presupuesto', 'Presupuesto'),
            validarCampo('prioridad', 'Prioridad')
        ]);
        $_SESSION['mensaje'] = "Proyecto agregado correctamente";
        $_SESSION['icono'] = "success";
    } catch (Exception $e) {
        $_SESSION['mensaje'] = $e->getMessage();
        $_SESSION['icono'] = "error";
    }
    header("Location: index.php");
    exit;
}

// ===================== EDITAR =====================
if (isset($_POST['accion']) && $_POST['accion'] === 'editar') {
    try {
        $stmt = $conexion->prepare("UPDATE proyectos SET 
            nombre_contacto=?, email_contacto=?, fecha_termino=?, presupuesto=? WHERE id=?");
        $stmt->execute([
            validarCampo('nombre_contacto', 'Nombre del contacto'),
            validarCampo('email_contacto', 'Email de contacto', FILTER_VALIDATE_EMAIL),
            validarCampo('fecha_termino', 'Fecha de término'),
            validarCampo('presupuesto', 'Presupuesto'),
            $_POST['id']
        ]);
        $_SESSION['mensaje'] = "Proyecto actualizado correctamente";
        $_SESSION['icono'] = "success";
    } catch (Exception $e) {
        $_SESSION['mensaje'] = $e->getMessage();
        $_SESSION['icono'] = "error";
    }
    header("Location: index.php");
    exit;
}

// ===================== FILTRO =====================
$fecha_inicio = $_GET['fecha_inicio'] ?? '';
$fecha_fin    = $_GET['fecha_fin'] ?? '';

$query = "SELECT * FROM proyectos WHERE 1=1";
$params = [];
if ($fecha_inicio && $fecha_fin) {
    $query .= " AND fecha_inicio >= ? AND fecha_termino <= ?";
    $params = [$fecha_inicio, $fecha_fin];
}
$query .= " ORDER BY fecha_termino ASC, prioridad ASC";
$stmt = $conexion->prepare($query);
$stmt->execute($params);
$proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Sistema de Proyectos - Alpha S.A.</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    
</head>
<body class="bg-light">

<div class="container-fluid py-4">
    <h1 class="mb-4 text-center">Gestión de Proyectos - Alpha S.A.</h1>

    <!-- BOTÓN NUEVO PROYECTO -->
    <div class="mb-3 text-end">
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalNuevo">+ Nuevo Proyecto</button>
    </div>

    <!-- LISTADO -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">Listado de Proyectos</div>
        <div class="card-body">
            <!-- FILTRO -->
            <form method="GET" class="row g-3 mb-3">
                <div class="col-md-5"><input type="date" class="form-control" name="fecha_inicio" value="<?= $fecha_inicio ?>"></div>
                <div class="col-md-5"><input type="date" class="form-control" name="fecha_fin" value="<?= $fecha_fin ?>"></div>
                <div class="col-md-auto"><button class="btn btn-dark w-100">Buscar</button></div>
                <div class="col-md-auto"><button type="button" class="btn btn-dark w-100"  onclick="window.location.href = 'index.php';" > <span><i class="fa fa-refresh" aria-hidden="true"></i></span>
                </button></div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>Proyecto</th>
                            <th>Contacto</th>
                            <th>Email</th>
                            <th>Inicio</th>
                            <th>Término</th>
                            <th>Presupuesto</th>
                            <th>Prioridad</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($proyectos)): ?>
                            <?php foreach ($proyectos as $p): ?>
                                <tr>
                                    <td><?= htmlspecialchars($p['nombre_proyecto']) ?></td>
                                    <td><?= htmlspecialchars($p['nombre_contacto']) ?></td>
                                    <td><?= htmlspecialchars($p['email_contacto']) ?></td>
                                    <td><?= $p['fecha_inicio'] ?></td>
                                    <td><?= $p['fecha_termino'] ?></td>
                                    <td>$<?= number_format($p['presupuesto'], 2) ?></td>
                                    <td>
                                        <?php if ($p['prioridad'] == 1): ?>
                                            <span class="badge bg-dark">Alta</span>
                                        <?php elseif ($p['prioridad'] == 2): ?>
                                            <span class="badge bg-dark text-dark">Media</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Baja</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-warning"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEditar"
                                            data-id="<?= $p['id'] ?>"
                                            data-contacto="<?= htmlspecialchars($p['nombre_contacto']) ?>"
                                            data-email="<?= htmlspecialchars($p['email_contacto']) ?>"
                                            data-fecha="<?= $p['fecha_termino'] ?>"
                                            data-presupuesto="<?= $p['presupuesto'] ?>">
                                            <span><i class="fa fa-pencil" aria-hidden="true"></i></span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No hay proyectos registrados</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL NUEVO -->
<div class="modal fade" id="modalNuevo" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Nuevo Proyecto</h5>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <input type="hidden" name="accion" value="agregar">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nombre del proyecto</label><input type="text" class="form-control" name="nombre_proyecto" required></div>
                        <div class="col-md-6"><label class="form-label">Nombre del contacto</label><input type="text" class="form-control" name="nombre_contacto" required></div>
                        <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email_contacto" required></div>
                        <div class="col-md-6"><label class="form-label">Fecha inicio</label><input type="date" class="form-control" name="fecha_inicio" required></div>
                        <div class="col-md-6"><label class="form-label">Fecha término</label><input type="date" class="form-control" name="fecha_termino" required></div>
                        <div class="col-md-6"><label class="form-label">Presupuesto</label><input type="number" step="0.01" class="form-control" name="presupuesto" required></div>
                        <div class="col-md-6"><label class="form-label">Prioridad</label>
                            <select class="form-select" name="prioridad">
                                <option value="1">Alta</option>
                                <option value="2">Media</option>
                                <option value="3">Baja</option>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3"><button class="btn btn-success w-100">Guardar</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- MODAL EDITAR -->
<div class="modal fade" id="modalEditar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">Editar Proyecto</h5>
            </div>
            <div class="modal-body">
                <form method="POST" id="formEditar">
                    <input type="hidden" name="accion" value="editar">
                    <input type="hidden" name="id" id="edit_id">
                    <div class="mb-2"><label class="form-label">Nombre contacto</label><input type="text" class="form-control" name="nombre_contacto" id="edit_contacto" required></div>
                    <div class="mb-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email_contacto" id="edit_email" required></div>
                    <div class="mb-2"><label class="form-label">Fecha término</label><input type="date" class="form-control" name="fecha_termino" id="edit_fecha" required></div>
                    <div class="mb-2"><label class="form-label">Presupuesto</label><input type="number" step="0.01" class="form-control" name="presupuesto" id="edit_presupuesto" required></div>
                    <div class="mt-3"><button class="btn btn-warning w-100">Guardar cambios</button></div>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>

    
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: t => { t.onmouseenter = Swal.stopTimer; t.onmouseleave = Swal.resumeTimer; }
    });

    // Pasar datos al modal editar
    const modalEditar = document.getElementById('modalEditar');
    modalEditar.addEventListener('show.bs.modal', e => {
        const btn = e.relatedTarget;
        document.getElementById('edit_id').value = btn.getAttribute('data-id');
        document.getElementById('edit_contacto').value = btn.getAttribute('data-contacto');
        document.getElementById('edit_email').value = btn.getAttribute('data-email');
        document.getElementById('edit_fecha').value = btn.getAttribute('data-fecha');
        document.getElementById('edit_presupuesto').value = btn.getAttribute('data-presupuesto');
    });

    <?php if (isset($_SESSION['mensaje']) && $_SESSION['mensaje']): ?>
    Toast.fire({
        icon: "<?= $_SESSION['icono'] ?>",
        title: "<?= addslashes($_SESSION['mensaje']) ?>"
    });
    <?php
        $_SESSION['mensaje'] = null;
        $_SESSION['icono'] = "success";
    endif; ?>
</script>

</body>
</html>
