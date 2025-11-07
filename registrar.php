<?php
// app/registrar.php
require_once 'includes/header.php'; 
require_once 'login/db_config.php';

// --- Preparación de datos para un formulario NUEVO ---

// Definir el modo del formulario
$es_edicion = false;
$form_id = "form-crear"; // Para el JS
$form_action = "guardar_incidente.php"; // Apunta al API de creación

// Definir variables vacías para que el parcial no falle
$incidente = [];
$contactos = [];
$causas_muerte = [];
$clasificaciones = [];
$juicios = [];
$amparos = [];
$medios = [];
$equipos = [];
$municipios_puebla = []; 

try {
    // Cargar equipos (solo si es Super Admin)
    if ($es_super_admin) {
        $resultEquipos = $conn->query("SELECT id_equipo, nombre_equipo FROM equipos WHERE activo = 1 ORDER BY nombre_equipo");
        $equipos = $resultEquipos->fetch_all(MYSQLI_ASSOC);
    }
    
    // Cargar TODOS los municipios
    $resultMunicipios = $conn->query("SELECT nombre, lat, lng FROM municipios ORDER BY nombre ASC");
    $municipios_puebla = $resultMunicipios->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error fatal al cargar datos: " . $e->getMessage() . "</div>";
}
$conn->close();
?>

<div class="row">
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-file-medical"></i> Registrar Nuevo Expediente</h5>
            </div>
            
            <?php
            // Incluir el formulario
            require 'includes/_form_expediente.php';
            ?>
            
        </div>
    </div>
</div>

<?php
require_once 'includes/footer.php';
?>