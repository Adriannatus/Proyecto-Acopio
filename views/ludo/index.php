<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Aprende a responder ante un sismo con un simulacro interactivo de movimiento, búsqueda de suministros y rescate.">
    <title>Aprende y practica | Grupo IEH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../public/Style_ludo/style.css?v=<?= filemtime(__DIR__ . '/../../public/Style_ludo/style.css') ?>">
    <link rel="stylesheet" href="../../public/Style_general/footer.css">
</head>
<body>
    <?php include __DIR__ . '/../componentes_grupales/navbarludo.php'; ?>
    <main id="inicio" class="ludo-main">
        <header class="module-heading">
            <p class="module-eyebrow">GRUPO IEH · FORMACIÓN CIUDADANA</p>
            <h1>Aprende y practica</h1>
            <p>Prepárate para responder ante un sismo con un simulacro interactivo de movimiento, búsqueda de suministros y rescate.</p>
        </header>

        <section class="game-panel" aria-labelledby="nivelInfo">
            <div class="game-panel-heading">
                <div>
                    <p class="module-eyebrow">SIMULACRO INTERACTIVO</p>
                    <h2 id="nivelInfo">Módulo 3: Operación Rescate - Nivel 1</h2>
                </div>
            </div>
            <p class="game-instructions">Usa las teclas <b>WASD</b> o las <b>flechas del teclado</b> para moverte, recoger suministros y esquivar escombros.</p>
    
            <audio id="bgMusic" loop>
                <source src="musica.mp3" type="audio/mpeg">
                Tu navegador no soporta audio.
            </audio>

            <p id="paco-game-status" class="visually-hidden" aria-live="polite" aria-atomic="true"></p>
            <canvas id="gameCanvas" width="1100" height="700"></canvas>
    
            <div class="controles-menu">
                <button id="retryBtn" class="btn-estilizado" onclick="reiniciarJuego()">🔄 Reintentar Juego</button>
                <button id="musicBtn" class="btn-estilizado" onclick="toggleMusic()">🔊 Silenciar Música</button>
            </div>
        </section>
    </main>
    <?php include __DIR__ . '/../componentes_grupales/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../../controller/controller_ludo/game.js?v=<?= filemtime(__DIR__ . '/../../controller/controller_ludo/game.js') ?>"></script>
</body>
</html>
