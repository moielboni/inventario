<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Acceso Denegado</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
    .error-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        text-align: center;
        padding: 2rem;
    }
    .error-icon {
        font-size: 4rem;
        color: #dc3545;
        margin-bottom: 1rem;
    }
    .error-title {
        font-size: 2rem;
        margin-bottom: 1rem;
        color: var(--dark);
    }
    .error-message {
        color: var(--muted);
        margin-bottom: 2rem;
    }
    </style>
</head>
<body>
    <div class="error-container">
        <i class="bi bi-shield-lock error-icon"></i>
        <h1 class="error-title">Acceso Denegado</h1>
        <p class="error-message">No tienes permiso para acceder a esta página.</p>
        <a href="index.php" class="btn">
            <i class="bi bi-house"></i> Ir al inicio
        </a>
    </div>
</body>
</html>