<?php
// index.php
// Iniciar sesión para verificar si ya está logueado
session_start();

// Si ya existe la sesión, mandarlo directo al dashboard
if (isset($_SESSION['id_usuario'])) {
    header("Location: dashboard.php");
    exit();
}

// Revisar si hay un error de login
$error_msg = "";
if (isset($_GET['error']) && $_GET['error'] == 1) {
    $error_msg = "Usuario o contraseña incorrectos.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar Sesión</title>
    <style>
        body { font-family: sans-serif; display: grid; place-items: center; min-height: 100vh; background: #f4f4f4; }
        form { background: #fff; border: 1px solid #ccc; padding: 25px; border-radius: 8px; }
        div { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="password"] { width: 300px; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { width: 100%; padding: 10px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .error { color: red; font-weight: bold; text-align: center; }
    </style>
</head>
<body>
    <form action="login/login.php" method="POST">
        <h2>Iniciar Sesión</h2>
        <div>
            <label for="usuario">Usuario:</label>
            <input type="text" id="usuario" name="usuario" required>
        </div>
        <div>
            <label for="password">Contraseña:</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <?php if (!empty($error_msg)): ?>
            <p class="error"><?php echo $error_msg; ?></p>
        <?php endif; ?>
        
        <button type="submit">Entrar</button>
    </form>
</body>
</html>