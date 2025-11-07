<?php
// app/eliminar_expediente.php
session_start();
require_once 'login/db_config.php';
require_once 'includes/helpers.php'; // Incluimos nuestro helper de JSON

// 1. Seguridad
if (!isset($_SESSION['id_usuario'])) {
    enviar_respuesta(['success' => false, 'error' => 'Acceso denegado.']);
}

// 2. Validar ID de expediente
if (!isset($_GET['id']) || !ctype_digit($_GET['id'])) {
    enviar_respuesta(['success' => false, 'error' => 'ID de expediente inválido.']);
}

$id_expediente = $_GET['id'];
$id_equipo_usuario = $_SESSION['id_equipo'];
$es_super_admin = ($_SESSION['id_equipo'] == null && $_SESSION['id_perfil'] == 1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // 3. Verificar Permiso para Eliminar
    if (!$es_super_admin) {
        $stmt_check = $conn->prepare("SELECT id_equipo_creador_fk FROM incidentes WHERE id_incidente = ?");
        $stmt_check->bind_param("i", $id_expediente);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();
        
        if ($result_check->num_rows == 0) {
            throw new Exception("Expediente no encontrado.");
        }
        $expediente = $result_check->fetch_assoc();
        
        if ($expediente['id_equipo_creador_fk'] != $id_equipo_usuario) {
            throw new Exception("No tienes permiso para eliminar este recurso.");
        }
        $stmt_check->close();
    }

    // 4. Iniciar Transacción
    // (Aunque aquí no es 100% necesaria si solo borras de 'incidentes'
    // y confías en 'ON DELETE CASCADE' de la BBDD, es buena práctica)
    $conn->begin_transaction();
    
    // NOTA: Asumo que tu BBDD (u252598643_emolguin.sql)
    // tiene 'ON DELETE CASCADE' en las tablas secundarias.
    // Viendo tu SQL, SÍ LO TIENE. ¡Excelente!
    
    $sql = "DELETE FROM incidentes WHERE id_incidente = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id_expediente);
    $stmt->execute();
    
    if ($stmt->affected_rows == 0) {
        throw new Exception("No se pudo eliminar el expediente (quizás ya había sido borrado).");
    }
    
    $stmt->close();
    $conn->commit();
    $conn->close();
    
    // Enviar respuesta de éxito JSON
    enviar_respuesta(['success' => true, 'message' => 'Expediente eliminado con éxito.']);

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
        $conn->close();
    }
    error_log("Error al eliminar expediente: " . $e->getMessage());
    
    // Enviar respuesta de error JSON
    enviar_respuesta(['success' => false, 'error' => 'Error: ' . $e->getMessage()]);
}
?>