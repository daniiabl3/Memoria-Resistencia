<?php
// app/editar_expediente.php
require_once 'includes/header.php'; 

// 2. Validar ID y Permisos
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    // Usar el helper de sesión para mostrar un toast en la página de expedientes
    $_SESSION['toast_message'] = ['type' => 'error', 'message' => 'ID de expediente inválido.'];
    header("Location: expedientes.php");
    exit();
}
$id_incidente = $_GET['id'];

require_once 'login/db_config.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // --- Preparación de datos para un formulario de EDICIÓN ---
    
    // 3. Cargar el Incidente Principal
    $stmt = $conn->prepare("SELECT * FROM incidentes WHERE id_incidente = ?");
    $stmt->bind_param("i", $id_incidente);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows != 1) {
        throw new Exception("Expediente no encontrado.");
    }
    $incidente = $result->fetch_assoc();
    $stmt->close();

    // 4. Verificar Permisos
    if (!$es_super_admin && $incidente['id_equipo_creador_fk'] != $id_equipo_usuario) {
        throw new Exception("No tienes permiso para editar este expediente.");
    }

    // 5. Cargar datos de tablas relacionadas
    $stmt_c = $conn->prepare("SELECT * FROM incidente_contactos WHERE id_incidente_fk = ?");
    $stmt_c->bind_param("i", $id_incidente); $stmt_c->execute();
    $contactos = $stmt_c->get_result()->fetch_all(MYSQLI_ASSOC); $stmt_c->close();

    $stmt_cm = $conn->prepare("SELECT * FROM incidente_causas_muerte WHERE id_incidente_fk = ?");
    $stmt_cm->bind_param("i", $id_incidente); $stmt_cm->execute();
    $causas_muerte = $stmt_cm->get_result()->fetch_all(MYSQLI_ASSOC); $stmt_cm->close();
    
    $stmt_cp = $conn->prepare("SELECT * FROM incidente_clasificacion_penal WHERE id_incidente_fk = ?");
    $stmt_cp->bind_param("i", $id_incidente); $stmt_cp->execute();
    $clasificaciones = $stmt_cp->get_result()->fetch_all(MYSQLI_ASSOC); $stmt_cp->close();

    $stmt_j = $conn->prepare("SELECT * FROM incidente_juicios WHERE id_incidente_fk = ?");
    $stmt_j->bind_param("i", $id_incidente); $stmt_j->execute();
    $juicios = $stmt_j->get_result()->fetch_all(MYSQLI_ASSOC); $stmt_j->close();

    $stmt_a = $conn->prepare("SELECT * FROM incidente_amparos WHERE id_incidente_fk = ?");
    $stmt_a->bind_param("i", $id_incidente); $stmt_a->execute();
    $amparos = $stmt_a->get_result()->fetch_all(MYSQLI_ASSOC); $stmt_a->close();
    
    $stmt_m = $conn->prepare("SELECT * FROM incidente_medios WHERE id_incidente_fk = ?");
    $stmt_m->bind_param("i", $id_incidente); $stmt_m->execute();
    $medios = $stmt_m->get_result()->fetch_all(MYSQLI_ASSOC); $stmt_m->close();

    // 6. Cargar datos para Dropdowns
    $equipos = [];
    if ($es_super_admin) {
        $resultEquipos = $conn->query("SELECT id_equipo, nombre_equipo FROM equipos WHERE activo = 1 ORDER BY nombre_equipo");
        $equipos = $resultEquipos->fetch_all(MYSQLI_ASSOC);
    }
    $resultMunicipios = $conn->query("SELECT nombre, lat, lng FROM municipios ORDER BY nombre ASC");
    $municipios_puebla = $resultMunicipios->fetch_all(MYSQLI_ASSOC);
    
    $conn->close();

} catch (Exception $e) {
    // Si falla al cargar, redirige con error
    $_SESSION['toast_message'] = ['type' => 'error', 'message' => 'Error al cargar datos: ' . $e->getMessage()];
    header("Location: expedientes.php");
    if (isset($conn)) $conn->close();
    exit();
}
?>

<div class="row">
    <div class="col-12">
        <div id="form-alert-container">
            </div>

        <div class="card shadow-sm">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-pencil-alt"></i> Editar Expediente: <?php echo htmlspecialchars($incidente['nombre_victima']); ?></h5>
            </div>
            
            <?php
            // Definir el modo del formulario (edición)
            $es_edicion = true;
            $form_id = "form-editar"; // Para el JS
            $form_action = "actualizar_expediente.php"; // Apunta al API de actualización
            
            // Incluir el formulario
            require 'includes/_form_expediente.php';
            ?>
            
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>

<?php // Script de pre-selección de secciones (tu código original) ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectTipoRegistro = document.getElementById('tipo_registro_display');
    if (selectTipoRegistro) {
        selectTipoRegistro.dispatchEvent(new Event('change'));
    }
});
</script>