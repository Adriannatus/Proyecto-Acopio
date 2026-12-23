(function () {
    const status = document.getElementById('map-status');
    const list = document.getElementById('event-list');
    const count = document.getElementById('event-count');
    const mapElement = document.getElementById('quake-map');
    const terrainToggle = document.getElementById('terrain-toggle');
    const feedLink = document.getElementById('usgs-feed-link');
    const titoCharacter = document.getElementById('tito-toggle');
    const titoWidget = document.querySelector('.companion-widget');
    const titoBubble = document.getElementById('tito-bubble');
    const titoMessage = document.getElementById('tito-message');
    const titoClose = document.getElementById('tito-close');
    const titoPositionStorageKey = 'alerta-tierra-tito-posicion-v1';
    let titoSpeechTimer = null;
    let suppressTitoClick = false;

    function showTitoMessage(message, mood) {
        if (titoSpeechTimer) window.clearTimeout(titoSpeechTimer);
        titoMessage.textContent = message;
        titoBubble.hidden = false;
        positionTitoBubble();
        titoCharacter.setAttribute('aria-expanded', 'true');
        titoCharacter.classList.remove('is-idle', 'is-walking', 'is-waving', 'is-happy', 'is-worried', 'is-speaking');
        titoCharacter.classList.add(mood ? 'is-' + mood : 'is-idle', 'is-speaking');
        const speechDuration = Math.max(1000, Math.min(2600, message.length * 34));
        titoSpeechTimer = window.setTimeout(function () {
            titoCharacter.classList.remove('is-speaking');
            titoSpeechTimer = null;
        }, speechDuration);
    }

    function hideTitoMessage() {
        if (titoSpeechTimer) window.clearTimeout(titoSpeechTimer);
        titoSpeechTimer = null;
        titoBubble.hidden = true;
        titoCharacter.setAttribute('aria-expanded', 'false');
        titoCharacter.classList.remove('is-waving', 'is-walking', 'is-happy', 'is-worried', 'is-speaking');
        titoCharacter.classList.add('is-idle');
    }

    function positionTitoBubble() {
        const characterRect = titoCharacter.getBoundingClientRect();
        const bubbleHeight = titoBubble.offsetHeight;
        const bubbleWidth = titoBubble.offsetWidth;
        const fitsRight = characterRect.left + bubbleWidth <= window.innerWidth;
        const fitsLeft = characterRect.right - bubbleWidth >= 0;
        titoWidget.classList.toggle('is-left-side', fitsRight || !fitsLeft);
        titoWidget.classList.toggle('is-top-side', characterRect.top < bubbleHeight + 16);
    }

    try {
        const savedPosition = JSON.parse(localStorage.getItem(titoPositionStorageKey) || '{"x":0,"y":0}');
        if (Number.isFinite(savedPosition.x) && Number.isFinite(savedPosition.y)) {
            titoWidget.style.setProperty('--tito-x', savedPosition.x + 'px');
            titoWidget.style.setProperty('--tito-y', savedPosition.y + 'px');
            titoWidget.dataset.x = String(savedPosition.x);
            titoWidget.dataset.y = String(savedPosition.y);
        }
    } catch (error) { /* Se mantiene la posición y el equipo predeterminados. */ }

    let dragStart = null;
    titoCharacter.addEventListener('pointerdown', function (event) {
        if (event.button !== undefined && event.button !== 0) return;
        const rect = titoWidget.getBoundingClientRect();
        const offsetX = Number(titoWidget.dataset.x || 0);
        const offsetY = Number(titoWidget.dataset.y || 0);
        dragStart = {
            pointerId: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            offsetX: offsetX,
            offsetY: offsetY,
            baseLeft: rect.left - offsetX,
            baseRight: rect.right - offsetX,
            baseTop: rect.top - offsetY,
            baseBottom: rect.bottom - offsetY,
            moved: false
        };
        titoCharacter.setPointerCapture(event.pointerId);
    });
    titoCharacter.addEventListener('pointermove', function (event) {
        if (!dragStart || dragStart.pointerId !== event.pointerId) return;
        const deltaX = event.clientX - dragStart.x;
        const deltaY = event.clientY - dragStart.y;
        if (Math.abs(deltaX) + Math.abs(deltaY) > 6) dragStart.moved = true;
        if (!dragStart.moved) return;
        const x = Math.max(-dragStart.baseLeft, Math.min(dragStart.offsetX + deltaX, window.innerWidth - dragStart.baseRight));
        const y = Math.max(-dragStart.baseTop, Math.min(dragStart.offsetY + deltaY, window.innerHeight - dragStart.baseBottom));
        titoWidget.style.setProperty('--tito-x', x + 'px');
        titoWidget.style.setProperty('--tito-y', y + 'px');
        titoWidget.dataset.x = String(x);
        titoWidget.dataset.y = String(y);
        positionTitoBubble();
        if (deltaX < -4) titoCharacter.classList.add('is-facing-left');
        else if (deltaX > 4) titoCharacter.classList.remove('is-facing-left');
    });
    function finishTitoDrag(event) {
        if (!dragStart || dragStart.pointerId !== event.pointerId) return;
        suppressTitoClick = dragStart.moved;
        if (dragStart.moved) window.setTimeout(function () { suppressTitoClick = false; }, 250);
        if (dragStart.moved) {
            try { localStorage.setItem(titoPositionStorageKey, JSON.stringify({ x: Number(titoWidget.dataset.x), y: Number(titoWidget.dataset.y) })); } catch (error) { /* La posición se conserva hasta cerrar esta pestaña. */ }
        }
        dragStart = null;
    }
    titoCharacter.addEventListener('pointerup', finishTitoDrag);
    titoCharacter.addEventListener('pointercancel', finishTitoDrag);

    titoCharacter.addEventListener('click', function () {
        if (suppressTitoClick) { suppressTitoClick = false; return; }
        const open = titoBubble.hidden;
        if (open) {
            showTitoMessage('¡Hola! Explora los sismos o elige una actividad para prepararte.', 'waving');
        } else hideTitoMessage();
    });
    titoClose.addEventListener('click', hideTitoMessage);
    showTitoMessage(titoMessage.textContent, 'waving');
    window.addEventListener('resize', positionTitoBubble);

    if (!mapElement || typeof maplibregl === 'undefined') {
        status.textContent = 'No se pudo iniciar el mapa 3D. Revisa tu conexión e inténtalo de nuevo.';
        return;
    }

    const map = new maplibregl.Map({
        container: mapElement,
        center: [-66.5, 8.0],
        zoom: 4.8,
        pitch: 58,
        bearing: -12,
        maxPitch: 80,
        style: {
            version: 8,
            sources: {
                osm: {
                    type: 'raster',
                    tiles: ['https://a.tile.openstreetmap.org/{z}/{x}/{y}.png'],
                    tileSize: 256,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                    maxzoom: 19
                },
                terrainSource: {
                    type: 'raster-dem',
                    url: 'https://tiles.mapterhorn.com/tilejson.json',
                    tileSize: 256
                },
                hillshadeSource: {
                    type: 'raster-dem',
                    url: 'https://tiles.mapterhorn.com/tilejson.json',
                    tileSize: 256
                }
            },
            layers: [
                { id: 'osm-base', type: 'raster', source: 'osm' },
                {
                    id: 'terrain-shade',
                    type: 'hillshade',
                    source: 'hillshadeSource',
                    paint: {
                        'hillshade-shadow-color': '#65705f',
                        'hillshade-highlight-color': '#f1f0e8',
                        'hillshade-accent-color': '#8a927e',
                        'hillshade-illumination-direction': 315
                    }
                }
            ],
            terrain: { source: 'terrainSource', exaggeration: 1.25 },
            sky: { 'sky-color': '#dce5e5', 'horizon-color': '#f1f0e8' }
        },
        attributionControl: true
    });

    map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }), 'top-left');
    map.addControl(new maplibregl.ScaleControl({ maxWidth: 100, unit: 'metric' }), 'bottom-left');

    terrainToggle.addEventListener('click', function () {
        const is3d = terrainToggle.getAttribute('aria-pressed') === 'true';
        if (is3d) {
            map.setTerrain(null);
            map.easeTo({ pitch: 0, bearing: 0, duration: 700 });
            terrainToggle.setAttribute('aria-pressed', 'false');
            terrainToggle.innerHTML = 'Vista 2D <span aria-hidden="true">↗</span>';
        } else {
            map.setTerrain({ source: 'terrainSource', exaggeration: 1.25 });
            map.easeTo({ pitch: 58, bearing: -12, duration: 700 });
            terrainToggle.setAttribute('aria-pressed', 'true');
            terrainToggle.innerHTML = 'Vista 3D <span aria-hidden="true">↗</span>';
        }
        showTitoMessage(is3d ? 'Vista 2D activada. El terreno se ve desde arriba.' : '¡Vista 3D activada! Observa el relieve.', is3d ? 'walking' : 'happy');
    });

    function formatDate(timestamp) {
        return new Intl.DateTimeFormat('es-VE', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
            .format(new Date(timestamp));
    }

    function translatePlace(place) {
        const directions = {
            N: 'norte', NNE: 'norte-noreste', NE: 'noreste', ENE: 'este-noreste',
            E: 'este', ESE: 'este-sureste', SE: 'sureste', SSE: 'sur-sureste',
            S: 'sur', SSW: 'sur-suroeste', SW: 'suroeste', WSW: 'oeste-suroeste',
            W: 'oeste', WNW: 'oeste-noroeste', NW: 'noroeste', NNW: 'norte-noroeste'
        };
        const match = place.match(/^(\d+(?:\.\d+)?\s*km)\s+(NNE|ENE|ESE|SSE|SSW|WSW|WNW|NNW|NE|SE|SW|NW|N|E|S|W)\s+of\s+(.+)$/i);
        if (match) {
            const direction = match[2].toUpperCase();
            return match[1] + ' al ' + directions[direction] + ' de ' + match[3];
        }
        return place.replace(/^Off the coast of\s+/i, 'Frente a las costas de ')
            .replace(/^Near the coast of\s+/i, 'Cerca de la costa de ');
    }

    let shouldFitBounds = true;
    let lastCheckedAt = null;
    let refreshSequence = 0;

    function addEarthquakeLayer(events) {
        const features = events.map(function (event) {
            return {
                type: 'Feature',
                geometry: event.geometry,
                properties: {
                    magnitude: event.properties.mag === null ? -1 : Number(event.properties.mag || 0),
                    place: translatePlace(event.properties.place || 'Ubicación no especificada'),
                    time: event.properties.time,
                    depth: event.properties.depth || ''
                }
            };
        });

        const collection = { type: 'FeatureCollection', features: features };
        if (map.getSource('earthquakes')) {
            map.getSource('earthquakes').setData(collection);
            return;
        }
        map.addSource('earthquakes', { type: 'geojson', data: collection });
        map.addLayer({
            id: 'earthquake-points', type: 'circle', source: 'earthquakes',
            paint: {
                'circle-radius': ['interpolate', ['linear'], ['get', 'magnitude'], 0, 5, 2, 7, 4, 10, 7, 15],
                'circle-color': '#78876a', 'circle-stroke-color': '#ffffff',
                'circle-stroke-width': 2, 'circle-opacity': 0.9
            }
        });

        map.on('click', 'earthquake-points', function (event) {
            const feature = event.features[0];
            const coordinates = feature.geometry.coordinates.slice();
            const magnitude = feature.properties.magnitude < 0
                ? 'sin magnitud disponible'
                : 'de magnitud ' + Number(feature.properties.magnitude).toFixed(1);
            showTitoMessage('Este evento ' + magnitude + ' ocurrió en ' + feature.properties.place + '.', 'walking');
            const place = document.createElement('div');
            place.className = 'popup-title';
            place.textContent = feature.properties.magnitude < 0
                ? 'Magnitud no disponible'
                : 'Magnitud ' + Number(feature.properties.magnitude).toFixed(1);
            const details = document.createElement('div');
            details.className = 'popup-meta';
            details.textContent = feature.properties.place + ' · ' + formatDate(Number(feature.properties.time)) +
                (feature.properties.depth ? ' · Profundidad ' + feature.properties.depth : '');
            const content = document.createElement('div');
            content.append(place, details);
            new maplibregl.Popup({ closeButton: true, offset: 12 }).setLngLat(coordinates).setDOMContent(content).addTo(map);
        });
        map.on('mouseenter', 'earthquake-points', function () { map.getCanvas().style.cursor = 'pointer'; });
        map.on('mouseleave', 'earthquake-points', function () { map.getCanvas().style.cursor = ''; });
    }

    function renderEvents(events) {
        count.textContent = String(events.length);
        list.replaceChildren();
        if (!events.length) {
            const message = document.createElement('p');
            message.className = 'small text-secondary py-2';
            message.textContent = 'No hay sismos recientes de Venezuela disponibles en este momento.';
            list.appendChild(message);
            return;
        }
        events.forEach(function (event) {
            const properties = event.properties;
            const button = document.createElement('button');
            button.type = 'button'; button.className = 'event-item';
            const place = document.createElement('span');
            place.className = 'event-place';
            place.textContent = translatePlace(properties.place || 'Ubicación no especificada');
            const meta = document.createElement('span'); meta.className = 'event-meta';
            const magnitude = document.createElement('span'); magnitude.className = 'magnitude';
            magnitude.textContent = properties.mag === null || properties.mag === undefined
                ? 'Magnitud no disponible'
                : 'M ' + Number(properties.mag).toFixed(1);
            const date = document.createElement('span'); date.textContent = formatDate(properties.time);
            const depth = document.createElement('span');
            depth.textContent = properties.depth ? 'Profundidad: ' + properties.depth : '';
            meta.append(magnitude, date, depth); button.append(place, meta);
            button.addEventListener('click', function () {
                const c = event.geometry.coordinates;
                showTitoMessage('Vamos a ubicar este evento en el mapa: ' + translatePlace(properties.place || 'ubicación no especificada') + '.', 'walking');
                map.flyTo({ center: [c[0], c[1]], zoom: 8, pitch: 58, speed: 1.1 });
            });
            list.appendChild(button);
        });
    }

    async function refreshEarthquakes() {
        const currentSequence = ++refreshSequence;
        try {
            const feedUrl = 'sismos.php';
            const response = await fetch(feedUrl, { cache: 'no-store' });
            if (!response.ok) throw new Error('Feed no disponible');
            const data = await response.json();
            if (currentSequence !== refreshSequence) return;
            const venezuelanBounds = [
                [-73.4, 9.0], [-72.4, 8.3], [-71.4, 7.0], [-70.0, 6.5], [-68.8, 6.0],
                [-67.7, 5.5], [-66.3, 4.7], [-64.8, 4.0], [-63.5, 3.5], [-61.8, 3.5],
                [-60.0, 4.5], [-59.7, 7.0], [-60.0, 8.8], [-61.2, 10.0], [-62.3, 10.8],
                [-64.2, 10.9], [-66.0, 11.0], [-68.0, 11.8], [-70.0, 12.2], [-71.6, 12.2],
                [-72.4, 11.5], [-73.0, 10.5]
            ];
            function isInsideVenezuela(longitude, latitude) {
                let inside = false;
                for (let i = 0, j = venezuelanBounds.length - 1; i < venezuelanBounds.length; j = i++) {
                    const xi = venezuelanBounds[i][0], yi = venezuelanBounds[i][1];
                    const xj = venezuelanBounds[j][0], yj = venezuelanBounds[j][1];
                    const intersects = ((yi > latitude) !== (yj > latitude)) &&
                        (longitude < ((xj - xi) * (latitude - yi)) / ((yj - yi) || Number.EPSILON) + xi);
                    if (intersects) inside = !inside;
                }
                return inside;
            }
            const events = (data.features || []).map(function (feature) {
                const coordinates = feature.geometry && feature.geometry.coordinates || [];
                const properties = feature.properties || {};
                const dateParts = String(properties.date || '').split('-').map(Number);
                const timeParts = String(properties.time || '00:00').split(':').map(Number);
                const timestamp = dateParts.length === 3
                    ? new Date(dateParts[2], dateParts[1] - 1, dateParts[0], timeParts[0] || 0, timeParts[1] || 0).getTime()
                    : NaN;
                return {
                    type: 'Feature',
                    geometry: { type: 'Point', coordinates: [Number(coordinates[0]), Number(coordinates[1])] },
                    properties: {
                        mag: Number(properties.value),
                        time: timestamp,
                        place: properties.addressFormatted || 'Ubicación no especificada',
                        depth: properties.depth || '',
                        country: properties.country || ''
                    }
                };
            }).filter(function (event) {
                const c = event.geometry.coordinates;
                return event.properties.country.toLowerCase() === 'venezuela' &&
                    Number.isFinite(c[0]) && Number.isFinite(c[1]) &&
                    Number.isFinite(event.properties.time) && isInsideVenezuela(c[0], c[1]);
            }).sort(function (a, b) { return b.properties.time - a.properties.time; }).slice(0, 20);

            addEarthquakeLayer(events);
            renderEvents(events);
            lastCheckedAt = Date.now();
            status.textContent = 'Selecciona un evento para ubicarlo en el mapa. Datos atribuidos a FUNVISIS; consulta actualizada ' + formatDate(lastCheckedAt) + '.';
            if (shouldFitBounds && events.length) {
                const bounds = events.reduce(function (result, event) {
                    return result.extend(event.geometry.coordinates.slice(0, 2));
                }, new maplibregl.LngLatBounds());
                map.fitBounds(bounds, { padding: 70, maxZoom: 7, duration: 900 });
            }
            shouldFitBounds = false;
        } catch (error) {
            if (currentSequence !== refreshSequence) return;
            status.textContent = lastCheckedAt
                ? 'No se pudo actualizar. Última consulta exitosa: ' + formatDate(lastCheckedAt) + '.'
                : 'No se pudo consultar el feed sísmico. Inténtalo más tarde.';
        }
    }

    map.on('load', function () {
        refreshEarthquakes();
        window.setInterval(function () {
            if (!document.hidden) refreshEarthquakes();
        }, 60000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) refreshEarthquakes();
        });
    });

    const activityTabs = Array.from(document.querySelectorAll('[data-activity]'));
    const activityPanels = Array.from(document.querySelectorAll('[data-panel]'));

    function activateActivity(tab) {
        activityTabs.forEach(function (item) {
            const active = item === tab;
            item.classList.toggle('is-active', active);
            item.setAttribute('aria-selected', String(active));
            item.setAttribute('tabindex', active ? '0' : '-1');
        });
        activityPanels.forEach(function (panel) {
            panel.hidden = panel.dataset.panel !== tab.dataset.activity;
        });
        const messages = {
            explorar: ['¡Vamos a explorar! Selecciona un punto o un sismo reciente.', 'walking'],
            reto: ['¡A jugar! Elige qué harías en cada situación y te doy una pista.', 'waving'],
            mochila: ['Revisemos juntos qué artículos ya tienes listos.', 'idle']
        };
        showTitoMessage(messages[tab.dataset.activity][0], messages[tab.dataset.activity][1]);
    }

    activityTabs.forEach(function (tab, index) {
        tab.addEventListener('click', function () { activateActivity(tab); });
        tab.addEventListener('keydown', function (event) {
            let nextIndex = index;
            if (event.key === 'ArrowRight') nextIndex = (index + 1) % activityTabs.length;
            else if (event.key === 'ArrowLeft') nextIndex = (index - 1 + activityTabs.length) % activityTabs.length;
            else if (event.key === 'Home') nextIndex = 0;
            else if (event.key === 'End') nextIndex = activityTabs.length - 1;
            else return;
            event.preventDefault();
            activityTabs[nextIndex].focus();
            activateActivity(activityTabs[nextIndex]);
        });
    });

    document.querySelector('[data-go-map]').addEventListener('click', function () {
        showTitoMessage('¡Sígueme al mapa! Toca un punto para conocer el evento.', 'walking');
        mapElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
        mapElement.focus({ preventScroll: true });
    });

    const quiz = [
        {
            question: 'Empieza a temblar mientras estás en casa. ¿Qué haces primero?',
            answers: [
                { text: 'Me agacho, me cubro y me agarro de algo firme.', correct: true, feedback: 'Correcto. Protégete bajo un mueble resistente y cuida tu cabeza y cuello.' },
                { text: 'Corro hacia las escaleras o el ascensor.', correct: false, feedback: 'Durante el movimiento, correr y usar el ascensor puede exponerte a caídas.' },
                { text: 'Me acerco a una ventana para ver qué ocurre.', correct: false, feedback: 'Aléjate de ventanas y objetos que puedan caer o romperse.' }
            ]
        },
        {
            question: 'El sismo te sorprende en la calle. ¿Dónde buscas protección?',
            answers: [
                { text: 'Junto a la fachada de un edificio.', correct: false, feedback: 'Aléjate de fachadas, postes, cables y elementos que puedan desprenderse.' },
                { text: 'En un espacio abierto, lejos de edificios y cables.', correct: true, feedback: 'Bien. Mantente en un lugar abierto hasta que termine el movimiento.' },
                { text: 'Debajo de un balcón para cubrirme.', correct: false, feedback: 'Los balcones y cornisas pueden desprenderse; busca un espacio despejado.' }
            ]
        },
        {
            question: 'Terminó el movimiento principal. ¿Qué haces después?',
            answers: [
                { text: 'Regreso de inmediato a buscar cosas.', correct: false, feedback: 'Espera indicaciones y evita entrar en edificaciones que puedan estar dañadas.' },
                { text: 'Uso el ascensor para bajar rápido.', correct: false, feedback: 'Evita ascensores; sigue las rutas seguras y las instrucciones locales.' },
                { text: 'Me alejo de estructuras dañadas y sigo las indicaciones oficiales.', correct: true, feedback: 'Correcto. Mantente atento a réplicas y a las instrucciones de las autoridades.' }
            ]
        }
    ];
    const quizProgress = document.getElementById('quiz-progress');
    const quizQuestion = document.getElementById('quiz-question');
    const quizOptions = document.getElementById('quiz-options');
    const quizFeedback = document.getElementById('quiz-feedback');
    const quizNext = document.getElementById('quiz-next');
    let quizIndex = 0;
    let quizScore = 0;

    function showQuizQuestion() {
        const item = quiz[quizIndex];
        quizProgress.textContent = 'Situación ' + (quizIndex + 1) + ' de ' + quiz.length;
        quizQuestion.textContent = item.question;
        quizFeedback.textContent = '';
        quizNext.hidden = true;
        quizNext.textContent = quizIndex === quiz.length - 1 ? 'Ver resultado' : 'Continuar';
        quizOptions.replaceChildren();
        item.answers.forEach(function (answer) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'quiz-option';
            button.textContent = answer.text;
            button.addEventListener('click', function () {
                if (answer.correct) quizScore += 1;
                Array.from(quizOptions.children).forEach(function (option) { option.disabled = true; });
                button.classList.add(answer.correct ? 'is-correct' : 'is-incorrect');
                quizFeedback.textContent = answer.feedback;
                showTitoMessage(answer.correct
                    ? '¡Muy bien! Esa decisión te ayuda a cuidarte.'
                    : 'No pasa nada: aprendemos juntos. ' + answer.feedback, answer.correct ? 'happy' : 'worried');
                quizNext.hidden = false;
            });
            quizOptions.appendChild(button);
        });
    }

    function showQuizResult() {
        quizProgress.textContent = 'Reto completado';
        quizQuestion.textContent = 'Obtuviste ' + quizScore + ' de ' + quiz.length + ' respuestas correctas.';
        quizOptions.replaceChildren();
        quizFeedback.textContent = quizScore === quiz.length
            ? '¡Excelente! Sigue conversando con tu familia sobre cómo prepararse.'
            : 'Puedes intentarlo otra vez y conversar estas recomendaciones en familia.';
        showTitoMessage(quizScore === quiz.length
            ? '¡Reto superado! Ya tienes buenas ideas para compartir.'
            : '¡Buen intento! Practicar también es prepararse.', quizScore === quiz.length ? 'happy' : 'worried');
        quizNext.textContent = 'Intentarlo otra vez';
        quizNext.hidden = false;
        quizNext.dataset.restart = 'true';
    }

    showQuizQuestion();
    quizNext.addEventListener('click', function () {
        if (quizNext.dataset.restart === 'true') {
            delete quizNext.dataset.restart;
            quizIndex = 0;
            quizScore = 0;
            showQuizQuestion();
            showTitoMessage('¡Empezamos de nuevo! Lee la situación y elige tu respuesta.', 'waving');
            return;
        }
        quizIndex += 1;
        if (quizIndex < quiz.length) {
            showQuizQuestion();
            showTitoMessage('Vamos con la siguiente situación. ¡Tú puedes!', 'walking');
        }
        else showQuizResult();
    });

    const kitStorageKey = 'alerta-tierra-mochila-modulo1-v1';
    const kitCheckboxes = Array.from(document.querySelectorAll('[data-kit-item]'));
    const kitProgressText = document.getElementById('kit-progress-text');
    const kitProgressPercent = document.getElementById('kit-progress-percent');
    const kitProgressBar = document.getElementById('kit-progress-bar');
    const kitProgressTrack = document.querySelector('.kit-progress-track[role="progressbar"]');
    const kitCompleteMessage = document.getElementById('kit-complete-message');
    let kitInitialized = false;

    try {
        const savedKit = JSON.parse(localStorage.getItem(kitStorageKey) || '{}');
        kitCheckboxes.forEach(function (checkbox) {
            checkbox.checked = savedKit[checkbox.dataset.kitItem] === true;
        });
    } catch (error) {
        // La lista sigue funcionando durante esta visita aunque el navegador bloquee el almacenamiento.
    }

    function updateKitProgress() {
        const ready = kitCheckboxes.filter(function (checkbox) { return checkbox.checked; }).length;
        const percent = Math.round((ready / kitCheckboxes.length) * 100);
        kitProgressText.textContent = ready + ' de ' + kitCheckboxes.length + ' artículos listos';
        kitProgressPercent.textContent = percent + '%';
        kitProgressBar.style.width = percent + '%';
        kitProgressTrack.setAttribute('aria-valuenow', String(ready));
        kitCompleteMessage.hidden = ready !== kitCheckboxes.length;
        if (kitInitialized) {
            showTitoMessage(ready === kitCheckboxes.length
                ? '¡Mochila lista! Recuerda revisar los vencimientos y personalizarla.'
                : 'Mochila: ya tienes ' + ready + ' de ' + kitCheckboxes.length + ' artículos listos.', ready === kitCheckboxes.length ? 'happy' : 'idle');
        }
        const state = {};
        kitCheckboxes.forEach(function (checkbox) { state[checkbox.dataset.kitItem] = checkbox.checked; });
        try { localStorage.setItem(kitStorageKey, JSON.stringify(state)); } catch (error) { /* El progreso permanece en pantalla. */ }
    }

    kitCheckboxes.forEach(function (checkbox) { checkbox.addEventListener('change', updateKitProgress); });
    updateKitProgress();
    kitInitialized = true;
}());
