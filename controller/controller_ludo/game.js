const canvas = document.getElementById("gameCanvas");
const ctx = canvas.getContext("2d");
const pacoStatus = document.getElementById("paco-game-status");
const pacoSprite = new Image();
pacoSprite.src = "../../public/Style_mapa/assets/tito-spritesheet.png?v=3";

// Activador de estilo Pixel Art nítido
ctx.imageSmoothingEnabled = false;

// Control de Música de Fondo
const music = document.getElementById("bgMusic");
let musicEnabled = true;

window.addEventListener("keydown", () => {
    if (music.paused && musicEnabled) {
        music.play().catch(e => console.log("Audio play prevented:", e));
    }
}, { once: true });

function toggleMusic() {
    musicEnabled = !musicEnabled;
    music.muted = !musicEnabled;
    const btn = document.getElementById("musicBtn");
    btn.innerText = musicEnabled ? "🔊 Silenciar Música" : "🔇 Activar Música";
}

// Variables del juego
let level = 1;
let maxLevel = 5;
let gameOver = false;
let winGame = false;
let levelCleared = false; 
let estrellasGanadas = 0;

let shakeDuration = 0;
let shakeIntensity = 6;
let damageCooldown = 0;

let player = {
    x: 100,
    y: 250,
    radius: 16,
    speed: 4.8,
    hp: 3,
    angle: 0 
};

let suministrosRecogidos = 0;
let metaSuministros = 0;
let inventarioTotalSuministros = 0; 
let herramientasTotalesRecogidas = 0; 
let nivelesConHerramientaAzar = [];   
let pacoReaction = null;

function mostrarReaccionPaco(tipo, linea1, linea2) {
    pacoReaction = { tipo, linea1, linea2, inicio: Date.now() };
    if (pacoStatus) pacoStatus.textContent = `${linea1} ${linea2}`;
}

let suministros = [];
let herramientaReparacion = null; 
let obstaculos = [];
let zonaMeta = null; 

// --- MAPAS Y NIVELES (Alta Dificultad) ---
const mapasNiveles = [
    {
        id: 1,
        nombre: "Sector 1: Zona Urbana Afectada",
        spawn: { x: 100, y: 280 },
        meta: { x: 700, y: 220, width: 60, height: 100 },
        tramosRuta: [
            { x: 50, y: 180, width: canvas.width - 100, height: 200 }
        ],
        obstaculosDef: [
            { x: 380, y: 200, width: 40, height: 40, tipo: "fijo" },
            { x: 600, y: 300, width: 40, height: 40, tipo: "fijo" },
            { x: 500, y: 230, width: 35, height: 35, tipo: "movilH", min: 450, max: 650, velocidad: 2.5 }
        ],
        suministrosDef: [
            { x: 220, y: 220 },
            { x: 320, y: 310 },
            { x: 480, y: 200 },
            { x: 680, y: 280 },
            { x: 850, y: 240 }
        ],
        herramientaPos: { x: 300, y: 210, tipo: "🔧" }
    },
    {
        id: 2,
        nombre: "Sector 2: Av. Principal (Escombros)",
        spawn: { x: 100, y: 200 },
        meta: { x: canvas.width - 250, y: 460, width: 90, height: 60 },
        tramosRuta: [
            { x: 50, y: 130, width: canvas.width - 250, height: 160 },
            { x: canvas.width - 300, y: 130, width: 160, height: canvas.height - 200 }
        ],
        obstaculosDef: [
            { x: 250, y: 180, width: 40, height: 40, tipo: "fijo" },
            { x: 500, y: 190, width: 40, height: 40, tipo: "fijo" },
            { x: canvas.width - 240, y: 250, width: 40, height: 40, tipo: "fijo" },
            { x: canvas.width - 240, y: 400, width: 40, height: 40, tipo: "movilV", min: 200, max: 450, velocidad: 3 }
        ],
        suministrosDef: [
            { x: 180, y: 160 },
            { x: 380, y: 220 },
            { x: 580, y: 160 },
            { x: canvas.width - 220, y: 180 },
            { x: canvas.width - 220, y: 350 },
            { x: canvas.width - 220, y: 500 }
        ],
        herramientaPos: { x: 450, y: 200, tipo: "⚙️" }
    },
    {
        id: 3,
        nombre: "Sector 3: Rutas Alternas (Serpentina)",
        spawn: { x: 100, y: 160 },
        meta: { x: 200, y: 380, width: 80, height: 60 },
        tramosRuta: [
            { x: 50, y: 110, width: canvas.width - 300, height: 150 },
            { x: canvas.width - 350, y: 110, width: 150, height: 380 },
            { x: 150, y: 340, width: canvas.width - 450, height: 150 }
        ],
        obstaculosDef: [
            { x: 250, y: 150, width: 35, height: 35, tipo: "fijo" },
            { x: 500, y: 180, width: 35, height: 35, tipo: "fijo" },
            { x: canvas.width - 290, y: 200, width: 40, height: 40, tipo: "movilV", min: 130, max: 380, velocidad: 3.5 },
            { x: 300, y: 400, width: 40, height: 40, tipo: "movilH", min: 200, max: 600, velocidad: 3 }
        ],
        suministrosDef: [
            { x: 200, y: 140 },
            { x: 420, y: 190 },
            { x: canvas.width - 280, y: 150 },
            { x: canvas.width - 280, y: 300 },
            { x: 300, y: 410 },
            { x: 600, y: 410 },
            { x: 750, y: 410 }
        ],
        herramientaPos: { x: 500, y: 410, tipo: "🔩" }
    },
    {
        id: 4,
        nombre: "Sector 4: Puente de Enlace",
        spawn: { x: 100, y: 400 },
        meta: { x: canvas.width - 220, y: 150, width: 80, height: 80 },
        tramosRuta: [
            { x: 50, y: 120, width: 280, height: 380 },
            { x: 280, y: 260, width: canvas.width - 560, height: 160 },
            { x: canvas.width - 330, y: 120, width: 280, height: 380 }
        ],
        obstaculosDef: [
            { x: 120, y: 200, width: 35, height: 35, tipo: "fijo" },
            { x: 180, y: 350, width: 35, height: 35, tipo: "fijo" },
            { x: 450, y: 290, width: 40, height: 40, tipo: "movilH", min: 320, max: canvas.width - 450, velocidad: 3.5 },
            { x: canvas.width - 200, y: 220, width: 40, height: 40, tipo: "fijo" },
            { x: canvas.width - 200, y: 380, width: 40, height: 40, tipo: "movilV", min: 140, max: 450, velocidad: 3 }
        ],
        suministrosDef: [
            { x: 140, y: 150 },
            { x: 140, y: 300 },
            { x: 140, y: 440 },
            { x: 450, y: 320 },
            { x: canvas.width - 180, y: 180 },
            { x: canvas.width - 180, y: 320 },
            { x: canvas.width - 180, y: 450 }
        ],
        herramientaPos: { x: 160, y: 220, tipo: "🔧" }
    },
    {
        id: 5,
        nombre: "Centro de Acopio Principal (Spawn B)",
        spawn: { x: 80, y: 250 },
        meta: { x: canvas.width - 220, y: 200, width: 140, height: 120 }, 
        tramosRuta: [
            { x: 50, y: 180, width: 400, height: 160 },
            { x: 400, y: 80, width: 180, height: 450 },
            { x: 530, y: 180, width: canvas.width - 580, height: 160 }
        ],
        obstaculosDef: [
            { x: 150, y: 240, width: 35, height: 35, tipo: "fijo" },
            { x: 300, y: 200, width: 35, height: 35, tipo: "fijo" },
            { x: 470, y: 150, width: 40, height: 40, tipo: "movilV", min: 90, max: 400, velocidad: 4 },
            { x: 470, y: 350, width: 40, height: 40, tipo: "movilV", min: 150, max: 480, velocidad: 3.5 },
            { x: 650, y: 240, width: 40, height: 40, tipo: "movilH", min: 560, max: canvas.width - 150, velocidad: 3.8 }
        ],
        suministrosDef: [
            { x: 120, y: 240 },
            { x: 280, y: 240 },
            { x: 470, y: 120 },
            { x: 470, y: 300 },
            { x: 470, y: 480 },
            { x: canvas.width - 250, y: 200 },
            { x: canvas.width - 250, y: 300 },
            { x: canvas.width - 100, y: 240 }
        ],
        herramientaPos: { x: 470, y: 220, tipo: "⚙️" }
    }
];

let keys = {};
window.addEventListener("keydown", (e) => { keys[e.key] = true; });
window.addEventListener("keyup", (e) => { keys[e.key] = false; });

function estaEnRuta(x, y, radius) {
    let configNivel = mapasNiveles[level - 1] || mapasNiveles[0];
    for (let tramo of configNivel.tramosRuta) {
        if (x - radius >= tramo.x && x + radius <= tramo.x + tramo.width &&
            y - radius >= tramo.y && y + radius <= tramo.y + tramo.height) {
            return true;
        }
    }
    return false;
}

function iniciarNivel() {
    suministrosRecogidos = 0;
    levelCleared = false;
    
    let configNivel = mapasNiveles[level - 1] || mapasNiveles[0];

    player.x = configNivel.spawn.x;
    player.y = configNivel.spawn.y;
    player.angle = 0;

    obstaculos = configNivel.obstaculosDef.map(obs => ({
        ...obs,
        actualPos: obs.min || 0,
        dir: 1
    }));

    suministros = configNivel.suministrosDef.map(s => ({ x: s.x, y: s.y, radius: 16, recolectado: false }));
    metaSuministros = suministros.length;

    if (herramientasTotalesRecogidas < 3 && nivelesConHerramientaAzar.includes(level - 1)) {
        herramientaReparacion = { 
            x: configNivel.herramientaPos.x, 
            y: configNivel.herramientaPos.y, 
            tipo: configNivel.herramientaPos.tipo, 
            radius: 16 
        };
    } else {
        herramientaReparacion = null;
    }

    zonaMeta = configNivel.meta;

    let infoElem = document.getElementById("nivelInfo");
    if (infoElem) {
        infoElem.innerText = `Simulacro Sísmico: ${configNivel.nombre} (Nivel ${level} / ${maxLevel})`;
    }
}

function reiniciarJuego() {
    level = 1;
    player.hp = 3;
    inventarioTotalSuministros = 0;
    herramientasTotalesRecogidas = 0;
    gameOver = false;
    winGame = false;
    levelCleared = false;
    pacoReaction = null;
    if (pacoStatus) pacoStatus.textContent = "";

    let indices = [0, 1, 2, 3, 4];
    indices.sort(() => Math.random() - 0.5);
    nivelesConHerramientaAzar = indices.slice(0, 3);

    let retryBtn = document.getElementById("retryBtn");
    if (retryBtn) retryBtn.style.display = "none";
    iniciarNivel();
}

function avanzarSiguienteNivel() {
    if (level < maxLevel) {
        level++;
        iniciarNivel();
        mostrarReaccionPaco("nivel", `¡Nivel ${level}!`, "Vamos por el siguiente.");
    } else {
        winGame = true;
        mostrarReaccionPaco("completo", "¡Juego completado!", "Gran trabajo en la misión.");
        let retryBtn = document.getElementById("retryBtn");
        if (retryBtn) retryBtn.style.display = "block";
    }
}

function update() {
    if (gameOver || winGame || levelCleared) return;

    let nextX = player.x;
    let nextY = player.y;

    if (keys["w"] || keys["W"] || keys["ArrowUp"]) {
        nextY -= player.speed;
        player.angle = -Math.PI / 2;
    }
    if (keys["s"] || keys["S"] || keys["ArrowDown"]) {
        nextY += player.speed;
        player.angle = Math.PI / 2;
    }
    if (keys["a"] || keys["A"] || keys["ArrowLeft"]) {
        nextX -= player.speed;
        player.angle = Math.PI;
    }
    if (keys["d"] || keys["D"] || keys["ArrowRight"]) {
        nextX += player.speed;
        player.angle = 0;
    }

    if (estaEnRuta(nextX, player.y, player.radius)) {
        player.x = nextX;
    }
    if (estaEnRuta(player.x, nextY, player.radius)) {
        player.y = nextY;
    }

    if (damageCooldown > 0) damageCooldown--;

    for (let obs of obstaculos) {
        if (obs.tipo === "movilV") {
            obs.y += obs.velocidad * obs.dir;
            if (obs.y <= obs.min || obs.y >= obs.max) obs.dir *= -1;
        } else if (obs.tipo === "movilH") {
            obs.x += obs.velocidad * obs.dir;
            if (obs.x <= obs.min || obs.x >= obs.max) obs.dir *= -1;
        }
    }

    // 1. Suministros
    for (let s of suministros) {
        if (!s.recolectado && Math.hypot(player.x - s.x, player.y - s.y) < player.radius + s.radius) {
            s.recolectado = true;
            suministrosRecogidos++;
            inventarioTotalSuministros++;
        }
    }

    // 2. Herramienta
    if (herramientaReparacion && Math.hypot(player.x - herramientaReparacion.x, player.y - herramientaReparacion.y) < player.radius + herramientaReparacion.radius) {
        if (player.hp < 3) player.hp++;
        herramientasTotalesRecogidas++;
        herramientaReparacion = null;
    }

    // 3. Obstáculos
    for (let obs of obstaculos) {
        let closestX = Math.max(obs.x, Math.min(player.x, obs.x + obs.width));
        let closestY = Math.max(obs.y, Math.min(player.y, obs.y + obs.height));
        let distanceX = player.x - closestX;
        let distanceY = player.y - closestY;

        if ((distanceX * distanceX + distanceY * distanceY) < ((player.radius - 2) * (player.radius - 2))) {
            if (damageCooldown === 0) {
                player.hp--;
                shakeDuration = 20;
                damageCooldown = 50;

                if (player.hp <= 0) {
                    gameOver = true;
                    mostrarReaccionPaco("perdio", "¡No te rindas!", "Puedes intentarlo otra vez.");
                    let retryBtn = document.getElementById("retryBtn");
                    if (retryBtn) retryBtn.style.display = "block";
                }
            }
            break;
        }
    }

    // 4. Meta
    if (suministrosRecogidos >= metaSuministros && zonaMeta) {
        if (player.x >= zonaMeta.x && player.x <= zonaMeta.x + zonaMeta.width &&
            player.y >= zonaMeta.y && player.y <= zonaMeta.y + zonaMeta.height) {
            
            estrellasGanadas = (player.hp === 3) ? 3 : (player.hp === 2 ? 2 : 1);
            levelCleared = true; 
            mostrarReaccionPaco("nivel", "¡Sector superado!", "Buen trabajo. Sigue cuando quieras.");
        }
    }

    if (shakeDuration > 0) shakeDuration--;
}

// --- DIBUJO DE EDIFICIOS URBANO PIXEL ART (Fondo exterior) ---
function drawCiudadPixelArt() {
    // Bloques de edificios decorativos alrededor de la zona verde
    const edificios = [
        { x: 20, y: 20, w: 90, h: 120, color: "#34495e", roof: "#2c3e50" },
        { x: 130, y: 10, w: 110, h: 100, color: "#2c3e50", roof: "#1a252f" },
        { x: 260, y: 20, w: 80, h: 130, color: "#415b76", roof: "#2c3e50" },
        { x: 750, y: 15, w: 120, h: 110, color: "#34495e", roof: "#1a252f" },
        { x: 890, y: 20, w: 90, h: 125, color: "#2c3e50", roof: "#2c3e50" },
        
        { x: 15, y: 410, w: 100, h: 100, color: "#2c3e50", roof: "#1a252f" },
        { x: 135, y: 430, w: 80, h: 80, color: "#34495e", roof: "#2c3e50" },
        { x: 740, y: 420, w: 110, h: 90, color: "#415b76", roof: "#2c3e50" },
        { x: 870, y: 400, w: 110, h: 110, color: "#2c3e50", roof: "#1a252f" }
    ];

    for (let b of edificios) {
        // Estructura principal del edificio
        ctx.fillStyle = b.color;
        ctx.fillRect(b.x, b.y, b.w, b.h);
        ctx.strokeStyle = "#111";
        ctx.lineWidth = 2;
        ctx.strokeRect(b.x, b.y, b.w, b.h);

        // Tejado
        ctx.fillStyle = b.roof;
        ctx.fillRect(b.x - 4, b.y - 8, b.w + 8, 10);

        // Ventanas pixeladas iluminadas
        ctx.fillStyle = "#f1c40f";
        let cols = Math.floor(b.w / 20);
        let rows = Math.floor((b.h - 20) / 25);
        for (let r = 0; r < rows; r++) {
            for (let c = 0; c < cols; c++) {
                ctx.fillRect(b.x + 8 + (c * 18), b.y + 12 + (r * 22), 8, 12);
            }
        }
    }
}

// --- RENDER PIXEL ART RETRO ---
function drawCamion(x, y, angle) {
    ctx.save();
    ctx.translate(x, y);
    ctx.rotate(angle); 

    ctx.fillStyle = "rgba(0,0,0,0.4)";
    ctx.fillRect(-16, -12, 32, 24);

    ctx.fillStyle = "#e74c3c"; 
    ctx.fillRect(-12, -12, 14, 24);
    ctx.fillStyle = "#f1c40f";
    ctx.fillRect(-10, -10, 10, 8); 

    ctx.fillStyle = "#ecf0f1"; 
    ctx.fillRect(2, -14, 16, 28);
    ctx.strokeStyle = "#bdc3c7";
    ctx.lineWidth = 2;
    ctx.strokeRect(2, -14, 16, 28);

    ctx.fillStyle = "#e74c3c";
    ctx.fillRect(8, -4, 4, 8);
    ctx.fillRect(6, -2, 8, 4);

    ctx.fillStyle = "#111";
    ctx.fillRect(-8, -16, 5, 4);
    ctx.fillRect(4, -16, 5, 4);
    ctx.fillRect(-8, 12, 5, 4);
    ctx.fillRect(4, 12, 5, 4);

    ctx.restore();
}

function drawSuministro(x, y) {
    ctx.save();
    ctx.translate(x, y);
    ctx.fillStyle = "#baaf9d";
    ctx.fillRect(-12, -12, 24, 24);
    ctx.strokeStyle = "#8e8272";
    ctx.lineWidth = 2;
    ctx.strokeRect(-12, -12, 24, 24);
    
    ctx.fillStyle = "#ffffff";
    ctx.fillRect(-10, -3, 20, 6);
    ctx.fillRect(-3, -10, 6, 20);
    ctx.restore();
}

function drawHerramientaReparacion(x, y, tipo) {
    ctx.save();
    ctx.translate(x, y);
    ctx.fillStyle = "#2ecc71"; 
    ctx.beginPath();
    ctx.arc(0, 0, 14, 0, Math.PI * 2);
    ctx.fill();
    ctx.strokeStyle = "#27ae60";
    ctx.lineWidth = 2;
    ctx.stroke();

    ctx.fillStyle = "#ffffff";
    ctx.font = "bold 14px monospace";
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    ctx.fillText(tipo, 0, 1);
    ctx.restore();
}

function drawEscombro(x, y, w, h) {
    ctx.save();
    ctx.fillStyle = "#7f8c8d"; 
    ctx.fillRect(x, y, w, h);
    ctx.strokeStyle = "#2c3e50";
    ctx.lineWidth = 2;
    ctx.strokeRect(x, y, w, h);

    ctx.fillStyle = "#95a5a6";
    ctx.fillRect(x + 5, y + 5, w - 10, 6);
    ctx.fillRect(x + 5, y + h - 11, w - 10, 6);
    ctx.restore();
}

function drawCentroAcopio(z, listo) {
    ctx.save();
    ctx.fillStyle = listo ? "rgba(46, 204, 113, 0.35)" : "rgba(231, 76, 60, 0.25)";
    ctx.fillRect(z.x, z.y, z.width, z.height);

    ctx.strokeStyle = listo ? "#2ecc71" : "#e74c3c";
    ctx.lineWidth = 3;
    ctx.setLineDash([8, 6]);
    ctx.strokeRect(z.x, z.y, z.width, z.height);

    ctx.fillStyle = "#ffffff";
    ctx.font = "bold 11px monospace";
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    if (listo) {
        ctx.fillText("¡CENTRO DE", z.x + z.width / 2, z.y + z.height / 2 - 8);
        ctx.fillText("ACOPIO (B)!", z.x + z.width / 2, z.y + z.height / 2 + 8);
    } else {
        ctx.fillText("¡FALTAN", z.x + z.width / 2, z.y + z.height / 2 - 8);
        ctx.fillText("SUMINISTROS!", z.x + z.width / 2, z.y + z.height / 2 + 8);
    }
    ctx.restore();
}

function dibujarReaccionPaco() {
    if (!pacoReaction || !pacoSprite.complete || !pacoSprite.naturalWidth) return;

    const elapsed = Date.now() - pacoReaction.inicio;
    if (pacoReaction.tipo === "nivel" && !levelCleared && elapsed > 5000) {
        pacoReaction = null;
        if (pacoStatus) pacoStatus.textContent = "";
        return;
    }

    const rowByReaction = { nivel: 2, completo: 3, perdio: 0 };
    const row = rowByReaction[pacoReaction.tipo] ?? 0;
    const frame = pacoReaction.tipo === "nivel"
        ? Math.floor(elapsed / 380) % 2
        : Math.floor(elapsed / 190) % 4;
    const sourceSize = pacoSprite.width / 4;
    const characterSize = 112;
    const characterX = canvas.width - characterSize - 12;
    const characterY = canvas.height - characterSize - 12;
    const bubbleX = canvas.width - 465;
    const bubbleY = canvas.height - 88;
    const bubbleWidth = 335;
    const bubbleHeight = 68;

    ctx.save();
    if (pacoReaction.tipo === "perdio") {
        ctx.save();
        ctx.translate(characterX + characterSize / 2, characterY + characterSize / 2);
        ctx.rotate(-0.09);
        ctx.filter = "grayscale(0.35)";
        ctx.drawImage(pacoSprite, frame * sourceSize, row * sourceSize, sourceSize, sourceSize,
            -characterSize / 2, -characterSize / 2 + 5, characterSize, characterSize);
        ctx.filter = "none";
        ctx.fillStyle = "#9ed7ee";
        ctx.fillRect(32, -characterSize / 2 + 28, 6, 9);
        ctx.restore();
    } else {
        ctx.drawImage(pacoSprite, frame * sourceSize, row * sourceSize, sourceSize, sourceSize,
            characterX, characterY, characterSize, characterSize);
    }

    ctx.fillStyle = "rgba(255, 255, 255, .97)";
    ctx.fillRect(bubbleX, bubbleY, bubbleWidth, bubbleHeight);
    ctx.strokeStyle = "#939c81";
    ctx.lineWidth = 3;
    ctx.strokeRect(bubbleX, bubbleY, bubbleWidth, bubbleHeight);
    ctx.fillStyle = "#343a35";
    ctx.textAlign = "center";
    ctx.textBaseline = "middle";
    ctx.font = "bold 17px monospace";
    ctx.fillText(pacoReaction.linea1, bubbleX + bubbleWidth / 2, bubbleY + 25, bubbleWidth - 18);
    ctx.font = "14px monospace";
    ctx.fillText(pacoReaction.linea2, bubbleX + bubbleWidth / 2, bubbleY + 48, bubbleWidth - 18);
    ctx.restore();
}

function draw() {
    ctx.save();
    
    if (shakeDuration > 0) {
        let offsetX = (Math.random() - 0.5) * shakeIntensity * 2;
        let offsetY = (Math.random() - 0.5) * shakeIntensity * 2;
        ctx.translate(offsetX, offsetY);
    }

    ctx.clearRect(0, 0, canvas.width, canvas.height);

    if (gameOver) {
        ctx.fillStyle = "rgba(0, 0, 0, 0.9)";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = "#ff4444";
        ctx.font = "bold 30px monospace";
        ctx.textAlign = "center";
        ctx.fillText("DAÑO ESTRUCTURAL - MISIÓN FALLIDA", canvas.width / 2, canvas.height / 2 - 30);
        ctx.fillStyle = "#ffffff";
        ctx.font = "16px monospace";
        ctx.fillText("El camión de ayuda quedó inhabilitado por los escombros.", canvas.width / 2, canvas.height / 2 + 15);
        dibujarReaccionPaco();
        ctx.restore();
        return;
    }

    if (winGame) {
        ctx.fillStyle = "rgba(0, 0, 0, 0.9)";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.fillStyle = "#00ffcc";
        ctx.font = "bold 28px monospace";
        ctx.textAlign = "center";
        ctx.fillText("¡MISIÓN DE ENTREGA COMPLETADA!", canvas.width / 2, canvas.height / 2 - 30);
        ctx.fillStyle = "#ffffff";
        ctx.font = "15px monospace";
        ctx.fillText(`Entregaste con éxito ${inventarioTotalSuministros} cajas de ayuda en el Centro de Acopio Principal.`, canvas.width / 2, canvas.height / 2 + 15);
        dibujarReaccionPaco();
        ctx.restore();
        return;
    }

    if (levelCleared) {
        ctx.fillStyle = "rgba(0, 0, 0, 0.85)";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        
        ctx.fillStyle = "#f1c40f";
        ctx.font = "bold 32px monospace";
        ctx.textAlign = "center";
        ctx.fillText(`¡SECTOR ${level} ASEGURADO!`, canvas.width / 2, canvas.height / 2 - 60);

        let estrellasTexto = "⭐".repeat(estrellasGanadas) + "☆".repeat(3 - estrellasGanadas);
        ctx.font = "40px sans-serif";
        ctx.fillText(estrellasTexto, canvas.width / 2, canvas.height / 2 - 10);

        ctx.fillStyle = "#ffffff";
        ctx.font = "16px monospace";
        ctx.fillText(`Suministros entregados: ${suministrosRecogidos}/${metaSuministros}`, canvas.width / 2, canvas.height / 2 + 35);
        ctx.fillText("Presiona ESPACIO o haz clic para continuar", canvas.width / 2, canvas.height / 2 + 75);

        dibujarReaccionPaco();
        ctx.restore();
        return;
    }

    // 1. Fondo base de césped
    ctx.fillStyle = "#728363";
    ctx.fillRect(0, 0, canvas.width, canvas.height);

    // 1.1. Dibujar edificios urbanos en Pixel Art en la zona exterior
    drawCiudadPixelArt();

    // 2. Pistas de Asfalto
    let configNivel = mapasNiveles[level - 1] || mapasNiveles[0];
    for (let tramo of configNivel.tramosRuta) {
        ctx.fillStyle = "rgba(52, 58, 53, 0.35)";
        ctx.fillRect(tramo.x + 6, tramo.y + 6, tramo.width, tramo.height);

        ctx.fillStyle = "#69716b";
        ctx.fillRect(tramo.x, tramo.y, tramo.width, tramo.height);

        ctx.strokeStyle = "#b8bd9f";
        ctx.lineWidth = 4;
        ctx.strokeRect(tramo.x, tramo.y, tramo.width, tramo.height);
    }

    // 3. Centro de Acopio / Meta
    if (zonaMeta) {
        drawCentroAcopio(zonaMeta, suministrosRecogidos >= metaSuministros);
    }

    // 4. Escombros / Obstáculos
    for (let obs of obstaculos) {
        drawEscombro(obs.x, obs.y, obs.width, obs.height);
    }

    // 5. Suministros
    for (let s of suministros) {
        if (!s.recolectado) {
            drawSuministro(s.x, s.y);
        }
    }

    // 6. Herramienta
    if (herramientaReparacion) {
        drawHerramientaReparacion(herramientaReparacion.x, herramientaReparacion.y, herramientaReparacion.tipo);
    }

    // 7. Camión
    if (damageCooldown % 10 < 5) {
        drawCamion(player.x, player.y, player.angle);
    }

    // 8. HUD
    ctx.fillStyle = "rgba(52, 58, 53, 0.9)";
    ctx.fillRect(15, 10, canvas.width - 30, 40);
    ctx.strokeStyle = "#939c81";
    ctx.lineWidth = 2;
    ctx.strokeRect(15, 10, canvas.width - 30, 40);

    ctx.fillStyle = "#ffffff";
    ctx.font = "bold 13px monospace";
    ctx.textAlign = "left";
    ctx.textBaseline = "middle";
    ctx.fillText(`🚨 Nivel: ${level}/${maxLevel}`, 25, 30);
    ctx.fillText(`🛻 Salud: ${"❤️".repeat(player.hp)}`, 160, 30);
    ctx.fillText(`📦 Cajas: ${suministrosRecogidos}/${metaSuministros}`, 340, 30);
    
    let estadoMeta = suministrosRecogidos >= metaSuministros ? "🎯 ¡Llega al Acopio!" : "💊 Recoge Suministros";
    ctx.fillText(estadoMeta, 480, 30);
    ctx.fillText(`🔧 Herramientas: ${herramientasTotalesRecogidas}/3`, 660, 30);

    dibujarReaccionPaco();

    ctx.restore();
}

window.addEventListener("keydown", (e) => {
    if (levelCleared && (e.code === "Space" || e.code === "Enter")) {
        avanzarSiguienteNivel();
    }
});

canvas.addEventListener("click", () => {
    if (levelCleared) {
        avanzarSiguienteNivel();
    }
});

function loop() {
    update();
    draw();
    requestAnimationFrame(loop);
}

let indices = [0, 1, 2, 3, 4];
indices.sort(() => Math.random() - 0.5);
nivelesConHerramientaAzar = indices.slice(0, 3);

iniciarNivel();
loop();
