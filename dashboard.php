<?php
// dashboard.php
// 1. Incluimos el Header
require_once 'includes/header.php'; // Esto define $es_super_admin y $id_equipo_usuario
?>

<div class="row">
    <div class="col-12">
        <?php if (isset($_GET['exito'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_GET['exito']); ?></div>
        <?php endif; ?>

        <?php if ($es_super_admin): ?>
            <div class="alert alert-info" role="alert">
                <h4 class="alert-heading">¡Bienvenid@, Super Admin!</h4>
                <p>Este es el panel de control general. Aquí verás las estadísticas de todas las organizaciones.</p>
            </div>
            <div class="card mb-4">
                <div class="card-header">Acciones de Administrador</div>
                <div class="card-body">
                    <a href="/admin/index.php" class="btn btn-primary">
                        <i class="fas fa-users-cog"></i> Ir a Gestión de Equipos
                    </a>
                    <a href="/registrar.php" class="btn btn-success">
                        <i class="fas fa-plus-circle"></i> Registrar Nuevo Expediente
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-success" role="alert">
                <h4 class="alert-heading">¡Bienvenid@, <?php echo $nombre_usuario; ?>!</h4>
                <p>Este es el panel de control de tu organización. Aquí verás tus estadísticas y registros recientes.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <h3 class="mb-3">Estadísticas (Próximamente)</h3>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-primary mb-3">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-file-alt"></i> Total de Expedientes</h5>
                <p class="card-text fs-3">0</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-danger mb-3">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-skull-crossbones"></i> Homicidios Registrados</h5>
                <p class="card-text fs-3">0</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card text-white bg-warning mb-3">
            <div class="card-body">
                <h5 class="card-title"><i class="fas fa-hand-paper"></i> Suicidios Registrados</h5>
                <p class="card-text fs-3">0</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <h3 class="mb-3">Registros Recientes (Próximamente)</h3>
        <div class="card">
            <div class="card-body">
                <p class="text-muted">Aquí aparecerá una tabla con los últimos 5 expedientes registrados.</p>
            </div>
        </div>
    </div>
</div>


<?php
// 5. Incluimos el Footer
require_once 'includes/footer.php';
?>