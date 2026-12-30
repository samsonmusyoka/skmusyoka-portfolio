/**
 * SK Musyoka — custom "cloud constellation" 3D hero scene.
 *
 * A dependency-free 3D engine rendered on a 2D canvas: a rotating wireframe
 * icosahedron core, three orbital rings, six labelled service nodes (AWS, n8n,
 * Docker, Linux, APIs, MySQL), depth-sorted faces and particles, plus subtle
 * pointer parallax. Honours prefers-reduced-motion, pauses off-screen and when
 * the tab is hidden, and caps device pixel ratio for performance.
 */
(function () {
    'use strict';

    var canvas = document.getElementById('hero-scene');
    if (!canvas) {
        return;
    }
    var wrap = canvas.closest('[data-scene-wrap]') || canvas.parentElement;
    var ctx = canvas.getContext ? canvas.getContext('2d') : null;
    if (!ctx || !wrap) {
        return;
    }

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var palette = {
        sky: '#38bdf8',
        blue: '#60a5fa',
        indigo: '#818cf8',
        emerald: '#34d399',
        amber: '#fbbf24',
        pink: '#f472b6',
        cyan: '#22d3ee',
        text: '#e6f1ff'
    };

    /* ------------------------------------------------------------------
     * Geometry: a regular icosahedron
     * ---------------------------------------------------------------- */
    var PHI = (1 + Math.sqrt(5)) / 2;
    var RAW_VERTS = [
        [-1, PHI, 0], [1, PHI, 0], [-1, -PHI, 0], [1, -PHI, 0],
        [0, -1, PHI], [0, 1, PHI], [0, -1, -PHI], [0, 1, -PHI],
        [PHI, 0, -1], [PHI, 0, 1], [-PHI, 0, -1], [-PHI, 0, 1]
    ];
    var VERTS = RAW_VERTS.map(function (v) {
        var len = Math.sqrt(v[0] * v[0] + v[1] * v[1] + v[2] * v[2]) || 1;
        return { x: v[0] / len, y: v[1] / len, z: v[2] / len };
    });
    var FACES = [
        [0, 11, 5], [0, 5, 1], [0, 1, 7], [0, 7, 10], [0, 10, 11],
        [1, 5, 9], [5, 11, 4], [11, 10, 2], [10, 7, 6], [7, 1, 8],
        [3, 9, 4], [3, 4, 2], [3, 2, 6], [3, 6, 8], [3, 8, 9],
        [4, 9, 5], [2, 4, 11], [6, 2, 10], [8, 6, 7], [9, 8, 1]
    ];
    var EDGE_MAP = {};
    var EDGES = [];
    FACES.forEach(function (face) {
        for (var i = 0; i < 3; i++) {
            var a = face[i];
            var b = face[(i + 1) % 3];
            var key = a < b ? a + '-' + b : b + '-' + a;
            if (!EDGE_MAP[key]) {
                EDGE_MAP[key] = true;
                EDGES.push([a, b]);
            }
        }
    });

    /* ------------------------------------------------------------------
     * Orbiting service nodes and decorative rings
     * ---------------------------------------------------------------- */
    var SATELLITES = [
        { label: 'AWS', r: 2.12, speed: 0.33, phase: 0.25, tiltX: -0.34, tiltZ: 0.16, wobble: 0.26, color: palette.sky },
        { label: 'n8n', r: 1.86, speed: -0.41, phase: 2.10, tiltX: 0.42, tiltZ: -0.30, wobble: 0.20, color: palette.emerald },
        { label: 'Docker', r: 2.34, speed: 0.25, phase: 4.05, tiltX: -0.52, tiltZ: -0.34, wobble: 0.28, color: palette.indigo },
        { label: 'Linux', r: 1.72, speed: 0.46, phase: 5.22, tiltX: 0.24, tiltZ: 0.50, wobble: 0.18, color: palette.amber },
        { label: 'APIs', r: 2.05, speed: -0.30, phase: 1.15, tiltX: 0.58, tiltZ: 0.24, wobble: 0.24, color: palette.pink },
        { label: 'MySQL', r: 2.44, speed: 0.21, phase: 3.20, tiltX: -0.14, tiltZ: 0.60, wobble: 0.30, color: palette.cyan }
    ];

    var RINGS = [
        { r: 1.72, tiltX: 1.08, tiltZ: 0.28, spin: 0.10 },
        { r: 2.18, tiltX: -0.52, tiltZ: 0.82, spin: -0.07 },
        { r: 2.62, tiltX: 0.20, tiltZ: -0.40, spin: 0.05 }
    ];

    // Deterministic pseudo-random generator for background particles.
    var seed = 20260118;
    function rand() {
        seed = (seed * 1664525 + 1013904223) % 4294967296;
        return seed / 4294967296;
    }
    var STARS = [];
    for (var s = 0; s < 64; s++) {
        STARS.push({
            x: (rand() * 2 - 1) * 3.1,
            y: (rand() * 2 - 1) * 2.1,
            z: (rand() * 2 - 1) * 2.8,
            size: 0.7 + rand() * 1.5,
            alpha: 0.18 + rand() * 0.55,
            speed: 0.03 + rand() * 0.07
        });
    }

    var width = 0;
    var height = 0;
    var dpr = 1;
    var unit = 100;
    var cam = 4.8;
    var mouseX = 0;
    var mouseY = 0;
    var targetX = 0;
    var targetY = 0;
    var elapsed = 0;
    var rafId = 0;
    var lastTime = 0;
    var isVisible = true;
    var isRunning = false;
    var started = false;

    /* ------------------------------------------------------------------
     * Math helpers
     * ---------------------------------------------------------------- */
    function rotate(p, yaw, pitch, roll) {
        var cy = Math.cos(yaw), sy = Math.sin(yaw);
        var cx = Math.cos(pitch), sx = Math.sin(pitch);
        var cz = Math.cos(roll || 0), sz = Math.sin(roll || 0);

        var x1 = p.x * cy - p.z * sy;
        var z1 = p.x * sy + p.z * cy;
        var y2 = p.y * cx - z1 * sx;
        var z2 = p.y * sx + z1 * cx;
        var x3 = x1 * cz - y2 * sz;
        var y3 = x1 * sz + y2 * cz;

        return { x: x3, y: y3, z: z2 };
    }

    function tiltPoint(p, tiltX, tiltZ) {
        var cx = Math.cos(tiltX), sx = Math.sin(tiltX);
        var y1 = p.y * cx - p.z * sx;
        var z1 = p.y * sx + p.z * cx;
        var cz = Math.cos(tiltZ), sz = Math.sin(tiltZ);
        return {
            x: p.x * cz - y1 * sz,
            y: p.x * sz + y1 * cz,
            z: z1
        };
    }

    function project(p) {
        var scale = cam / Math.max(1.4, cam - p.z);
        return {
            x: width / 2 + p.x * unit * scale,
            y: height / 2 + p.y * unit * scale,
            scale: scale,
            z: p.z
        };
    }

    function satelliteWorld(sat, t) {
        var angle = sat.phase + t * sat.speed;
        var p = {
            x: Math.cos(angle) * sat.r,
            y: Math.sin(angle * 1.25 + sat.phase) * sat.wobble,
            z: Math.sin(angle) * sat.r
        };
        return tiltPoint(p, sat.tiltX, sat.tiltZ);
    }

    function roundRect(context, x, y, w, h, r) {
        var radius = Math.min(r, w / 2, h / 2);
        context.beginPath();
        context.moveTo(x + radius, y);
        context.arcTo(x + w, y, x + w, y + h, radius);
        context.arcTo(x + w, y + h, x, y + h, radius);
        context.arcTo(x, y + h, x, y, radius);
        context.arcTo(x, y, x + w, y, radius);
        context.closePath();
    }

    function rgba(hex, alpha) {
        var clean = hex.replace('#', '');
        if (clean.length === 3) {
            clean = clean[0] + clean[0] + clean[1] + clean[1] + clean[2] + clean[2];
        }
        var num = parseInt(clean, 16);
        return 'rgba(' + ((num >> 16) & 255) + ',' + ((num >> 8) & 255) + ',' + (num & 255) + ',' + alpha + ')';
    }

    function resize() {
        var rect = wrap.getBoundingClientRect();
        width = Math.max(260, Math.round(rect.width));
        height = Math.max(260, Math.round(rect.height));
        dpr = Math.min(2, window.devicePixelRatio || 1);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        unit = Math.min(width, height) * 0.185;

        if (reduceMotion || !isRunning) {
            draw(elapsed);
        }
    }

    /* ------------------------------------------------------------------
     * Drawing passes
     * ---------------------------------------------------------------- */
    function drawBackdrop(time) {
        ctx.clearRect(0, 0, width, height);

        var cx = width / 2;
        var cy = height / 2;
        var glow = ctx.createRadialGradient(cx, cy, unit * 0.1, cx, cy, Math.max(width, height) * 0.72);
        glow.addColorStop(0, 'rgba(56, 189, 248, 0.16)');
        glow.addColorStop(0.42, 'rgba(37, 99, 235, 0.07)');
        glow.addColorStop(0.72, 'rgba(52, 211, 153, 0.03)');
        glow.addColorStop(1, 'rgba(7, 17, 31, 0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, width, height);

        // Star field in 3D, slowly rotating with gentle parallax.
        for (var i = 0; i < STARS.length; i++) {
            var star = STARS[i];
            var angle = time * star.speed + mouseX * 0.18;
            var p = rotate({ x: star.x, y: star.y, z: star.z }, angle, -0.12 + mouseY * 0.12, 0);
            var scr = project(p);
            if (scr.x < -10 || scr.x > width + 10 || scr.y < -10 || scr.y > height + 10) {
                continue;
            }
            var twinkle = 0.72 + Math.sin(time * 1.4 + i * 1.7) * 0.28;
            ctx.beginPath();
            ctx.fillStyle = 'rgba(186, 230, 253, ' + (star.alpha * twinkle).toFixed(3) + ')';
            ctx.arc(scr.x, scr.y, star.size * scr.scale, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    function drawRings(time) {
        for (var r = 0; r < RINGS.length; r++) {
            var ring = RINGS[r];
            var spin = time * ring.spin;
            ctx.beginPath();
            for (var i = 0; i <= 84; i++) {
                var a = (i / 84) * Math.PI * 2;
                var base = { x: Math.cos(a + spin) * ring.r, y: 0, z: Math.sin(a + spin) * ring.r };
                var p = tiltPoint(base, ring.tiltX, ring.tiltZ);
                var scr = project(p);
                if (i === 0) {
                    ctx.moveTo(scr.x, scr.y);
                } else {
                    ctx.lineTo(scr.x, scr.y);
                }
            }
            ctx.strokeStyle = 'rgba(125, 211, 252, 0.11)';
            ctx.lineWidth = 1;
            ctx.stroke();

            // A bright travelling marker on each ring.
            var markerAngle = time * (0.35 + r * 0.08) + r * 2.1;
            var markerBase = { x: Math.cos(markerAngle) * ring.r, y: 0, z: Math.sin(markerAngle) * ring.r };
            var marker = project(tiltPoint(markerBase, ring.tiltX, ring.tiltZ));
            var markerRadius = Math.max(1.4, 2.2 * marker.scale);
            ctx.beginPath();
            ctx.fillStyle = rgba(r === 1 ? palette.emerald : palette.sky, 0.75);
            ctx.arc(marker.x, marker.y, markerRadius, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    function drawCore(time) {
        var yaw = time * 0.26 + mouseX * 0.42;
        var pitch = -0.34 + Math.sin(time * 0.37) * 0.11 + mouseY * 0.24;
        var roll = Math.sin(time * 0.19) * 0.10;

        var rotated = VERTS.map(function (v) {
            return rotate(v, yaw, pitch, roll);
        });
        var projected = rotated.map(project);

        // Soft core halo.
        var halo = ctx.createRadialGradient(width / 2, height / 2, 0, width / 2, height / 2, unit * 1.95);
        halo.addColorStop(0, 'rgba(56, 189, 248, 0.22)');
        halo.addColorStop(0.5, 'rgba(59, 130, 246, 0.08)');
        halo.addColorStop(1, 'rgba(56, 189, 248, 0)');
        ctx.fillStyle = halo;
        ctx.beginPath();
        ctx.arc(width / 2, height / 2, unit * 1.95, 0, Math.PI * 2);
        ctx.fill();

        // Depth-sorted faces: far to near.
        var faces = FACES.map(function (face, index) {
            var z = (rotated[face[0]].z + rotated[face[1]].z + rotated[face[2]].z) / 3;
            return { face: face, z: z, index: index };
        }).sort(function (a, b) { return a.z - b.z; });

        for (var f = 0; f < faces.length; f++) {
            var item = faces[f];
            var depth = Math.max(0, Math.min(1, (item.z + 1) / 2));
            var a0 = projected[item.face[0]];
            var a1 = projected[item.face[1]];
            var a2 = projected[item.face[2]];

            ctx.beginPath();
            ctx.moveTo(a0.x, a0.y);
            ctx.lineTo(a1.x, a1.y);
            ctx.lineTo(a2.x, a2.y);
            ctx.closePath();

            var faceColor = item.index % 3 === 0 ? palette.indigo : palette.sky;
            ctx.fillStyle = rgba(faceColor, 0.025 + depth * 0.085);
            ctx.fill();
        }

        // Depth-sorted edges.
        var edges = EDGES.map(function (edge) {
            return {
                a: edge[0],
                b: edge[1],
                z: (rotated[edge[0]].z + rotated[edge[1]].z) / 2
            };
        }).sort(function (a, b) { return a.z - b.z; });

        for (var e = 0; e < edges.length; e++) {
            var edge = edges[e];
            var pa = projected[edge.a];
            var pb = projected[edge.b];
            var front = Math.max(0, Math.min(1, (edge.z + 1) / 2));

            ctx.beginPath();
            ctx.moveTo(pa.x, pa.y);
            ctx.lineTo(pb.x, pb.y);
            ctx.strokeStyle = edge.z > 0
                ? 'rgba(125, 211, 252, ' + (0.28 + front * 0.42).toFixed(3) + ')'
                : 'rgba(96, 165, 250, ' + (0.10 + front * 0.16).toFixed(3) + ')';
            ctx.lineWidth = edge.z > 0 ? 1.25 : 0.9;
            ctx.stroke();
        }

        // Vertex beacons on the front of the core.
        for (var v = 0; v < projected.length; v++) {
            if (rotated[v].z <= 0.05) {
                continue;
            }
            var pv = projected[v];
            var radius = Math.max(1.2, 2.1 * pv.scale);
            ctx.beginPath();
            ctx.fillStyle = 'rgba(224, 242, 254, 0.9)';
            ctx.arc(pv.x, pv.y, radius, 0, Math.PI * 2);
            ctx.fill();

            ctx.beginPath();
            ctx.fillStyle = 'rgba(56, 189, 248, 0.16)';
            ctx.arc(pv.x, pv.y, radius * 3.2, 0, Math.PI * 2);
            ctx.fill();
        }
    }

    function drawSatellites(time) {
        var centre = project({ x: 0, y: 0, z: 0 });
        var fontBase = Math.max(11, Math.min(12.5, width / 46));

        var nodes = SATELLITES.map(function (sat, index) {
            var world = satelliteWorld(sat, time);
            return {
                sat: sat,
                index: index,
                world: world,
                scr: project(world)
            };
        }).sort(function (a, b) { return a.world.z - b.world.z; });

        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var sat = node.sat;
            var scr = node.scr;
            var depth = Math.max(0, Math.min(1, (node.world.z + 2.5) / 5));

            // Connection line with a travelling pulse.
            var lineGrad = ctx.createLinearGradient(centre.x, centre.y, scr.x, scr.y);
            lineGrad.addColorStop(0, rgba(sat.color, 0.05));
            lineGrad.addColorStop(0.55, rgba(sat.color, 0.18 + depth * 0.18));
            lineGrad.addColorStop(1, rgba(sat.color, 0.48));
            ctx.beginPath();
            ctx.moveTo(centre.x, centre.y);
            ctx.lineTo(scr.x, scr.y);
            ctx.strokeStyle = lineGrad;
            ctx.lineWidth = 1;
            ctx.stroke();

            var pulse = (time * 0.22 + node.index * 0.173) % 1;
            var px = centre.x + (scr.x - centre.x) * pulse;
            var py = centre.y + (scr.y - centre.y) * pulse;
            ctx.beginPath();
            ctx.fillStyle = rgba(sat.color, 0.9 * (1 - Math.abs(pulse - 0.5)));
            ctx.arc(px, py, 2.1 + (1 - depth) * 0.5, 0, Math.PI * 2);
            ctx.fill();

            // Label pill offset away from the core.
            var dx = scr.x - centre.x;
            var dy = scr.y - centre.y;
            var dist = Math.sqrt(dx * dx + dy * dy) || 1;
            var offset = Math.max(22, 26 * scr.scale);
            var labelX = scr.x + (dx / dist) * offset;
            var labelY = scr.y + (dy / dist) * offset - 1;

            ctx.font = '600 ' + fontBase.toFixed(1) + 'px "Segoe UI", system-ui, -apple-system, sans-serif';
            var textWidth = ctx.measureText(sat.label).width;
            var padX = 9;
            var pillWidth = textWidth + padX * 2 + 11;
            var pillHeight = 25;
            labelX = Math.max(pillWidth / 2 + 4, Math.min(width - pillWidth / 2 - 4, labelX));
            labelY = Math.max(pillHeight / 2 + 4, Math.min(height - pillHeight / 2 - 4, labelY));

            roundRect(ctx, labelX - pillWidth / 2, labelY - pillHeight / 2, pillWidth, pillHeight, 12.5);
            ctx.fillStyle = 'rgba(7, 17, 31, 0.80)';
            ctx.fill();
            ctx.strokeStyle = rgba(sat.color, 0.34 + depth * 0.26);
            ctx.lineWidth = 1;
            ctx.stroke();

            ctx.beginPath();
            ctx.fillStyle = rgba(sat.color, 0.2 + depth * 0.24);
            ctx.arc(labelX - pillWidth / 2 + padX + 2.5, labelY, 2.3, 0, Math.PI * 2);
            ctx.fill();
            ctx.fillStyle = palette.text;
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillText(sat.label, labelX - pillWidth / 2 + padX + 10, labelY + 0.5);

            // Node marker.
            var nodeRadius = Math.max(7, 10.5 * scr.scale);
            var nodeGlow = ctx.createRadialGradient(scr.x, scr.y, 0, scr.x, scr.y, nodeRadius * 2.8);
            nodeGlow.addColorStop(0, rgba(sat.color, 0.32));
            nodeGlow.addColorStop(1, rgba(sat.color, 0));
            ctx.beginPath();
            ctx.fillStyle = nodeGlow;
            ctx.arc(scr.x, scr.y, nodeRadius * 2.8, 0, Math.PI * 2);
            ctx.fill();

            ctx.beginPath();
            ctx.fillStyle = 'rgba(7, 17, 31, 0.88)';
            ctx.arc(scr.x, scr.y, nodeRadius, 0, Math.PI * 2);
            ctx.fill();
            ctx.strokeStyle = rgba(sat.color, 0.9);
            ctx.lineWidth = 1.6;
            ctx.stroke();

            ctx.beginPath();
            ctx.fillStyle = sat.color;
            ctx.arc(scr.x, scr.y, Math.max(2.1, nodeRadius * 0.34), 0, Math.PI * 2);
            ctx.fill();
        }
    }

    function draw(time) {
        if (width <= 0 || height <= 0) {
            return;
        }
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        drawBackdrop(time);
        drawRings(time);
        drawCore(time);
        drawSatellites(time);
    }

    /* ------------------------------------------------------------------
     * Animation lifecycle
     * ---------------------------------------------------------------- */
    function frame(now) {
        if (!isRunning) {
            return;
        }
        if (!lastTime) {
            lastTime = now;
        }
        var dt = Math.min(50, now - lastTime) / 1000;
        lastTime = now;
        elapsed += dt;

        mouseX += (targetX - mouseX) * 0.055;
        mouseY += (targetY - mouseY) * 0.055;

        draw(elapsed);
        rafId = window.requestAnimationFrame(frame);
    }

    function start() {
        if (reduceMotion || isRunning || !isVisible || document.hidden) {
            return;
        }
        isRunning = true;
        lastTime = 0;
        rafId = window.requestAnimationFrame(frame);
    }

    function stop() {
        isRunning = false;
        if (rafId) {
            window.cancelAnimationFrame(rafId);
            rafId = 0;
        }
    }

    function markReady() {
        if (started) {
            return;
        }
        started = true;
        wrap.classList.add('has-canvas');
    }

    wrap.addEventListener('pointermove', function (event) {
        if (event.pointerType === 'touch' || reduceMotion) {
            return;
        }
        var rect = wrap.getBoundingClientRect();
        if (rect.width <= 0 || rect.height <= 0) {
            return;
        }
        targetX = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width - 0.5) * 2));
        targetY = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height - 0.5) * 2));
    }, { passive: true });

    wrap.addEventListener('pointerleave', function () {
        targetX = 0;
        targetY = 0;
    }, { passive: true });

    resize();
    draw(0);
    markReady();

    if (reduceMotion) {
        window.addEventListener('resize', resize, { passive: true });
        return;
    }

    if ('ResizeObserver' in window) {
        var ro = new ResizeObserver(function () {
            resize();
        });
        ro.observe(wrap);
    } else {
        window.addEventListener('resize', resize, { passive: true });
    }

    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                isVisible = entry.isIntersecting;
                if (isVisible) {
                    start();
                } else {
                    stop();
                }
            });
        }, { threshold: 0.05 });
        io.observe(wrap);
    } else {
        isVisible = true;
        start();
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });
})();
