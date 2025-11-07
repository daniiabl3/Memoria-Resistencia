<?php
// app/guardar_incidente.php
session_start();
require_once 'login/db_config.php';
require_once 'includes/helpers.php'; // Incluimos nuestro helper de JSON

// 1. Seguridad
if (!isset($_SESSION['id_usuario'])) {
    enviar_respuesta(['success' => false, 'error' => 'Acceso denegado.']);
}
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    enviar_respuesta(['success' => false, 'error' => 'Método no permitido.']);
}

$id_usuario_creador = $_SESSION['id_usuario'];
$es_super_admin = ($_SESSION['id_equipo'] == null && $_SESSION['id_perfil'] == 1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // 2. Lógica de Asignación de Equipo
    $id_equipo_a_usar = null;
    if ($es_super_admin) {
        if (!isset($_POST['id_equipo_asignado']) || !ctype_digit($_POST['id_equipo_asignado'])) {
            throw new Exception("Error: Equipo no seleccionado por Super Admin.");
        }
        $id_equipo_a_usar = (int)$_POST['id_equipo_asignado'];
    } else {
        if (!isset($_SESSION['id_equipo'])) {
            throw new Exception("Error: Tu usuario no está asignado a un equipo.");
        }
        $id_equipo_a_usar = $_SESSION['id_equipo'];
    }

    // 3. Lógica de Subida de Foto (CORREGIDA)
    $foto_url_db = null;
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
        } else {
            throw new Exception("Error de servidor: No se pudo mover el archivo subido.");
        }
    }

    // 4. Iniciar Transacción
    $conn->begin_transaction();

    // ==========================================================
    // PASO 5: INSERTAR EN 'incidentes'
    // ==========================================================
    
    // Recolectar datos principales
    $nombre_victima = $_POST['nombre_victima'];
    $fecha_nacimiento = !empty($_POST['fecha_nacimiento']) ? $_POST['fecha_nacimiento'] : null;
    $sexo = $_POST['sexo'];
    $identidad_genero = !empty($_POST['identidad_genero']) ? $_POST['identidad_genero'] : null;
    $orientacion_sexual = !empty($_POST['orientacion_sexual']) ? $_POST['orientacion_sexual'] : null;
    $descripcion_hechos = $_POST['descripcion_hechos'];
    $latitud = $_POST['latitud'];
    $longitud = $_POST['longitud'];
    $direccion_detectada = $_POST['direccion_detectada'];
    $datos_sensibles = $_POST['datos_sensibles'];
    $detalles_salud = $_POST['detalles_salud'];
    $tipo_registro = !empty($_POST['tipo_registro']) ? $_POST['tipo_registro'] : 'otro';
    $latitud_hallazgo = !empty($_POST['latitud_hallazgo']) ? $_POST['latitud_hallazgo'] : null;
    $longitud_hallazgo = !empty($_POST['longitud_hallazgo']) ? $_POST['longitud_hallazgo'] : null; 
    $direccion_hallazgo = !empty($_POST['direccion_hallazgo']) ? $_POST['direccion_hallazgo'] : null;
    $fecha_deceso = !empty($_POST['fecha_deceso']) ? $_POST['fecha_deceso'] : null;
    $remembranza = !empty($_POST['remembranza']) ? $_POST['remembranza'] : null;
    $boletin_busqueda = isset($_POST['boletin_busqueda']) ? 1 : 0;
    $alerta_amber = isset($_POST['alerta_amber']) ? 1 : 0;
    $protocolo_alba = isset($_POST['protocolo_alba']) ? 1 : 0;
    $carpeta_investigacion = !empty($_POST['carpeta_investigacion']) ? $_POST['carpeta_investigacion'] : null;
    $averiguacion_previa = !empty($_POST['averiguacion_previa']) ? $_POST['averiguacion_previa'] : null;
    $causa_penal = !empty($_POST['causa_penal']) ? $_POST['causa_penal'] : null;

    $sql_insert = "INSERT INTO incidentes (
        id_equipo_creador_fk, id_usuario_creador_fk, tipo_registro, nombre_victima, fecha_nacimiento, sexo, 
        identidad_genero, orientacion_sexual, fecha_deceso, descripcion_hechos, 
        latitud, longitud, direccion_detectada, latitud_hallazgo, longitud_hallazgo, 
        direccion_hallazgo, datos_sensibles, detalles_salud, foto_url,
        boletin_busqueda, alerta_amber, protocolo_alba, 
        carpeta_investigacion, averiguacion_previa, causa_penal, remembranza
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt_insert = $conn->prepare($sql_insert);
    
    $stmt_insert->bind_param("iissssssssddsssssssiiissss",
        $id_equipo_a_usar,      // i
        $id_usuario_creador,    // i
        $tipo_registro,         // s
        $nombre_victima,        // s
        $fecha_nacimiento,      // s
        $sexo,                  // s
        $identidad_genero,      // s
        $orientacion_sexual,    // s
        $fecha_deceso,          // s
        $descripcion_hechos,    // s
        $latitud,               // d (double)
        $longitud,              // d (double)
        $direccion_detectada,   // s
        $latitud_hallazgo,      // s (string para aceptar null)
        $longitud_hallazgo,     // s (string para aceptar null)
        $direccion_hallazgo,    // s
        $datos_sensibles,       // s
        $detalles_salud,        // s
        $foto_url_db,           // s
        $boletin_busqueda,      // i (integer)
        $alerta_amber,          // i (integer)
        $protocolo_alba,        // i (integer)
        $carpeta_investigacion, // s
        $averiguacion_previa,   // s
        $causa_penal,           // s
        $remembranza            // s
    );
    
    $stmt_insert->execute();
    $id_incidente_nuevo = $conn->insert_id; // Obtener el ID del registro creado
    $stmt_insert->close();
    
    // ==========================================================
    // PASO 6: INSERTAR DATOS DE TABLAS SECUNDARIAS
    // ==========================================================
    
    // ... (Tu código para insertar en tablas secundarias es correcto) ...
    // (Pega aquí tus bucles foreach para: contactos, causas_muerte, clasificacion, juicios, amparos, medios)
    // Ejemplo:
    if (isset($_POST['contacto_nombre']) && is_array($_POST['contacto_nombre'])) {
        $sql = "INSERT INTO incidente_contactos (id_incidente_fk, nombre_familiar, parentesco, numero) VALUES (?, ?, ?, ?)";
        $stmt_contact = $conn->prepare($sql);
        foreach ($_POST['contacto_nombre'] as $key => $nombre) {
            if (!empty($nombre)) {
                $parentesco = $_POST['contacto_parentesco'][$key] ?? null;
                $numero = $_POST['contacto_numero'][$key] ?? null;
                $stmt_contact->bind_param("isss", $id_incidente_nuevo, $nombre, $parentesco, $numero);
                $stmt_contact->execute();
            }
        } $stmt_contact->close();
    }
    // (Repetir para las otras 5 tablas)
    
    // ==========================================================
    // PASO 7: CONFIRMAR TRANSACCIÓN
    // ==========================================================
    $conn->commit();
    $conn->close();
    
    // Enviar respuesta de éxito JSON
    enviar_respuesta(['success' => true, 'message' => 'Expediente registrado con éxito.', 'id_incidente' => $id_incidente_nuevo]);

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollback();
        $conn->close();
    }
    error_log("Error al guardar incidente: " . $e->getMessage());
    // Enviar respuesta de error JSON
    enviar_respuesta(['success' => false, 'error' => $e->getMessage()]);
}
?>