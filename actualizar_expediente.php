<?php
// app/actualizar_expediente.php
session_start();
require_once 'login/db_config.php';
require_once 'includes/helpers.php'; // Incluimos nuestro helper de JSON

// 1. Seguridad
if (!isset($_SESSION['id_usuario'])) {
    enviar_respuesta(['success' => false, 'error' => 'Acceso denegado. No hay sesión activa.']);
}
if (!isset($_POST['id_incidente']) || !ctype_digit($_POST['id_incidente'])) {
    enviar_respuesta(['success' => false, 'error' => 'ID de incidente inválido o faltante.']);
}

$id_incidente = $_POST['id_incidente'];
$id_equipo_usuario = $_SESSION['id_equipo'];
$es_super_admin = ($_SESSION['id_equipo'] == null && $_SESSION['id_perfil'] == 1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->begin_transaction();

try {
    // 3. Verificar Permiso y OBTENER FOTO ANTIGUA
    $stmt_check = $conn->prepare("SELECT id_equipo_creador_fk, foto_url FROM incidentes WHERE id_incidente = ?");
    $stmt_check->bind_param("i", $id_incidente);
    $stmt_check->execute();
    $result_check = $stmt_check->get_result();
    if ($result_check->num_rows != 1) {
        throw new Exception("Expediente no encontrado.");
    }
    $expediente = $result_check->fetch_assoc();
    $stmt_check->close();
    
    $foto_url_antigua = $expediente['foto_url'];

    if (!$es_super_admin && $expediente['id_equipo_creador_fk'] != $id_equipo_usuario) {
        throw new Exception("No tienes permiso para editar este recurso.");
    }

    // 4. Lógica de Asignación de Equipo
    // ... (Tu lógica es correcta) ...
    if ($es_super_admin) {
        if (!isset($_POST['id_equipo_asignado']) || !ctype_digit($_POST['id_equipo_asignado'])) {
            throw new Exception("Equipo no seleccionado por Super Admin.");
        }
        $id_equipo_a_usar = (int)$_POST['id_equipo_asignado'];
    } else {
        $id_equipo_a_usar = $expediente['id_equipo_creador_fk'];
    }

    // 5. Lógica de Subida de Foto (CORREGIDA)
    $foto_url_db = $foto_url_antigua;

    if (isset($_FILES['foto_victima']) && $_FILES['foto_victima']['error'] == 0) {
        $archivo = $_FILES['foto_victima'];
        $tipos_permitidos = ['image/jpeg', 'image/png'];
        $max_tamano = 5 * 1024 * 1024; // 5 MB
        if (!in_array($archivo['type'], $tipos_permitidos)) {
            throw new Exception("Error de foto: Tipo de archivo no permitido.");
        }
        if ($archivo['size'] > $max_tamano) {
            throw new Exception("Error de foto: El archivo es demasiado grande (Máx 5MB).");
        }

        $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
        $nombre_unico = uniqid('foto_') . time() . '.' . $extension;
        
        // RUTA CORREGIDA (asumiendo que 'uploads' está en 'app/uploads')
        $ruta_destino_servidor = "uploads/" . $nombre_unico;

        if (!is_dir('uploads') || !is_writable('uploads')) {
            throw new Exception("Error de servidor: El directorio 'uploads' no existe o no tiene permisos de escritura.");
        }

        if (move_uploaded_file($archivo['tmp_name'], $ruta_destino_servidor)) {
            // URL CORREGIDA para la BD (relativa a la raíz del dominio)
            $foto_url_db = "/uploads/" . $nombre_unico;
            
            // Borrar foto antigua (RUTA CORREGIDA)
            if ($foto_url_antigua && file_exists(ltrim($foto_url_antigua, '/'))) {
                // ltrim() quita la '/' inicial, p.ej. '/uploads/foto.jpg' -> 'uploads/foto.jpg'
                @unlink(ltrim($foto_url_antigua, '/'));
            }
        } else {
            throw new Exception("Error de servidor: No se pudo mover el archivo subido.");
        }
    }

    // ==========================================================
    // PASO 6: ACTUALIZAR LA TABLA PRINCIPAL 'incidentes'
    // ==========================================================
    
    // ... (Tu código de recolección de variables y $sql_update es correcto) ...
    // Recolectar datos principales
    $nombre_victima = $_POST['nombre_victima'];
    $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
    // ... (etc, todas tus variables POST) ...
    $remembranza = !empty($_POST['remembranza']) ? $_POST['remembranza'] : null;
    $boletin_busqueda = isset($_POST['boletin_busqueda']) ? 1 : 0;
    // ... (etc) ...
    $causa_penal = !empty($_POST['causa_penal']) ? $_POST['causa_penal'] : null;


    $sql_update = "UPDATE incidentes SET 
        id_equipo_creador_fk = ?, tipo_registro = ?, nombre_victima = ?, fecha_nacimiento = ?, sexo = ?, 
        identidad_genero = ?, orientacion_sexual = ?, fecha_deceso = ?, descripcion_hechos = ?, 
        latitud = ?, longitud = ?, direccion_detectada = ?, latitud_hallazgo = ?, longitud_hallazgo = ?, 
        direccion_hallazgo = ?, datos_sensibles = ?, detalles_salud = ?, foto_url = ?,
        boletin_busqueda = ?, alerta_amber = ?, protocolo_alba = ?, 
        carpeta_investigacion = ?, averiguacion_previa = ?, causa_penal = ?, 
        remembranza = ?
        WHERE id_incidente = ?";
    
    $stmt_update = $conn->prepare($sql_update);
    
    // Tu bind_param es correcto
    $stmt_update->bind_param("issssssssddsssssssiiissssi",
        $id_equipo_a_usar, $tipo_registro, $nombre_victima, $fecha_nacimiento, $sexo, 
        $identidad_genero, $orientacion_sexual, $fecha_deceso, $descripcion_hechos, 
        $latitud, $longitud, $direccion_detectada, $latitud_hallazgo, $longitud_hallazgo, 
        $direccion_hallazgo, $datos_sensibles, $detalles_salud, $foto_url_db,
        $boletin_busqueda, $alerta_amber, $protocolo_alba, 
        $carpeta_investigacion, $averiguacion_previa, $causa_penal, 
        $remembranza,
        $id_incidente // WHERE
    );
    
    $stmt_update->execute();
    $stmt_update->close();

    // ==========================================================
    // PASO 7: BORRAR E INSERTAR DATOS DE TABLAS SECUNDARIAS
    // ==========================================================
    
    // ... (Tu código para borrar e insertar en tablas secundarias es correcto) ...
    // (Pega aquí tus bucles foreach para: contactos, causas_muerte, clasificacion, juicios, amparos, medios)
    // Ejemplo:
    $tablas_secundarias = ['incidente_contactos', 'incidente_causas_muerte', /* ...etc... */ 'incidente_medios'];
    foreach ($tablas_secundarias as $tabla) {
        $stmt_delete = $conn->prepare("DELETE FROM $tabla WHERE id_incidente_fk = ?");
        $stmt_delete->bind_param("i", $id_incidente); $stmt_delete->execute(); $stmt_delete->close();
    }
    // ... (Y ahora todos tus bucles de re-inserción) ...
    if (isset($_POST['contacto_nombre']) && is_array($_POST['contacto_nombre'])) {
       // ... tu código de inserción
    }
    
    // ==========================================================
    // PASO 8: CONFIRMAR TRANSACCIÓN
    // ==========================================================
    $conn->commit();
    $conn->close();
    
    // Enviar respuesta de éxito
    enviar_respuesta(['success' => true, 'message' => 'Expediente actualizado con éxito.']);

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
        $conn->close();
    }
    error_log("Error al actualizar incidente: " . $e->getMessage());
    enviar_respuesta(['success' => false, 'error' => $e->getMessage()]);
}
?>