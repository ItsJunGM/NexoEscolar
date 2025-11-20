<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuenta en Revisión - Nexo Escolar</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login-style.css"> <style>
        body {
            background-color: #f0f2f5;
            display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0;
            font-family: 'Poppins', sans-serif;
        }
        .card {
            background: white; padding: 40px; border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1); text-align: center; max-width: 500px;
        }
        .icon { font-size: 4rem; color: #ffc107; margin-bottom: 20px; }
        h1 { color: #333; margin-bottom: 15px; }
        p { color: #666; line-height: 1.6; margin-bottom: 30px; }
        .btn-back {
            display: inline-block; text-decoration: none; background: #6a11cb; color: white;
            padding: 10px 25px; border-radius: 5px; font-weight: 600; transition: 0.3s;
        }
        .btn-back:hover { background: #2575fc; }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

    <div class="card">
        <div class="icon"><i class="fa-solid fa-clock"></i></div>
        <h1>Solicitud en Revisión</h1>
        <p>
            ¡Gracias por registrarte como Tutor en Nexo Escolar! <br>
            Tu perfil ha sido creado, pero <strong>aún debe ser aprobado por un administrador</strong> para verificar tus credenciales.
        </p>
        <p>
            Por favor, intenta iniciar sesión más tarde.
        </p>
        <a href="logout.php" class="btn-back">Volver al Inicio</a>
    </div>

</body>
</html>