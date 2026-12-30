/**
 * SK Musyoka — cloud-focused 3D hero scene.
 *
 * A dependency-free real-time 3D scene rendered on a 2D canvas. The centrepiece
 * is a volumetric point-cloud cloud built from eight glowing lobes, wrapped in
 * an architectural wireframe and surrounded by animated orbital rings. Six
 * labelled technology nodes (AWS, n8n, Docker, Linux, APIs, MySQL) orbit the
 * cloud with curved data links and travelling light pulses.
 *
 * Features:
 * - True 3D projection with depth sorting, lighting and gentle pointer parallax
 * - Animated cloud breathing, twinkling particles and pulsing core glow
 * - Curved data links with inbound/outbound pulses for every tech node
 * - Device-pixel-ratio capping, off-screen pause and hidden-tab pause
 * - Static frame for prefers-reduced-motion and a CSS fallback when no canvas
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

    var TAU = Math.PI * 2;
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var palette = {
        sky: '#38bdf8',
        ice: '#bae6fd',
        blue: '#60a5fa',
        indigo: '#818cf8',
        violet: '#a78bfa',
        emerald: '#34d399',
        mint: '#6ee7b7',
        amber: '#fbbf24',
        pink: '#f472b6',
        cyan: '#22d3ee',
        text: '#e6f1ff'
    };

    // Deterministic pseudo-random source so the composition is stable on reload.
    var seed = 20261230;
    function rand() {
        seed = (seed * 1664525 + 1013904223) % 4294967296;
        return seed / 4294967296;
    }

    /* ------------------------------------------------------------------
     * Cloud geometry: eight overlapping spherical lobes
     * ---------------------------------------------------------------- */
    var CLOUD_LOBES = [
        { x: 0.00, y: -0.50, z: 0.02, r: 0.50, count: 82, tone: palette.sky },
        { x: -0.70, y: -0.22, z: 0.10, r: 0.44, count: 72, tone: palette.cyan },
        { x: 0.68, y: -0.24, z: -0.10, r: 0.45, count: 74, tone: palette.indigo },
        { x: -1.09, y: 0.18, z: -0.04, r: 0.42, count: 68, tone: palette.blue },
        { x: 1.07, y: 0.18, z: 0.02, r: 0.43, count: 68, tone: palette.sky },
        { x: -0.42, y: 0.27, z: 0.14, r: 0.56, count: 80, tone: palette.blue },
        { x: 0.40, y: 0.27, z: -0.12, r: 0.56, count: 80, tone: palette.indigo },
        { x: 0.00, y: 0.04, z: 0.00, r: 0.62, count: 94, tone: palette.cyan }
    ];

    // Architectural mesh links between lobe centres (drawn in depth order).
    var CLOUD_LINKS = [
        [7, 0], [7, 1], [7, 2], [7, 5], [7, 6], [7, 3], [7, 4],
        [0, 1], [0, 2], [1, 3], [2, 4], [1, 5], [2, 6], [3, 5], [4, 6], [5, 6]
    ];

    var CLOUD_PARTICLE_TONES = [
        '#e0f2fe', '#bae6fd', '#7dd3fc', '#60a5fa', '#a5b4fc', '#6ee7b7'
    ];

    var CLOUD_PARTICLES = [];
    CLOUD_LOBES.forEach(function (lobe, lobeIndex) {
        var count = lobe.count;
        for (var i = 0; i < count; i++) {
            var y = 1 - ((i + 0.5) / count) * 2;
            var ring = Math.sqrt(Math.max(0, 1 - y * y));
            var theta = Math.PI * (1 + Math.sqrt(5)) * (i + 0.5) + lobeIndex * 0.7;
            var shell = lobe.r * (0.94 + rand() * 0.10);
            var px = lobe.x + Math.cos(theta) * ring * shell;
            var py = lobe.y + y * shell * 0.90;
            var pz = lobe.z + Math.sin(theta) * ring * shell;
            var pick = rand();
            var tone;
            if (pick > 0.88) {
                tone = CLOUD_PARTICLE_TONES[5];
            } else if (pick > 0.66) {
                tone = CLOUD_PARTICLE_TONES[4];
            } else if (pick > 0.40) {
                tone = CLOUD_PARTICLE_TONES[3];
            } else if (pick > 0.18) {
                tone = CLOUD_PARTICLE_TONES[2];
            } else {
                tone = CLOUD_PARTICLE_TONES[Math.floor(rand() * 2)];
            }
            CLOUD_PARTICLES.push({
                x: px,
                y: py,
                z: pz,
                size: 0.7 + rand() * 1.55,
                tone: tone,
                phase: rand() * TAU,
                speed: 0.65 + rand() * 1.1,
                spark: rand() > 0.84
            });
        }
    });

    /* ------------------------------------------------------------------
     * Orbiting technology nodes and orbital rings
     * ---------------------------------------------------------------- */
    var SATELLITES = [
        { label: 'AWS', r: 2.06, speed: 0.31, phase: 0.25, tiltX: -0.30, tiltZ: 0.16, wobble: 0.22, color: palette.sky },
        { label: 'n8n', r: 1.82, speed: -0.39, phase: 2.10, tiltX: 0.42, tiltZ: -0.30, wobble: 0.18, color: palette.emerald },
        { label: 'Docker', r: 2.28, speed: 0.24, phase: 4.05, tiltX: -0.52, tiltZ: -0.34, wobble: 0.24, color: palette.indigo },
        { label: 'Linux', r: 1.74, speed: 0.44, phase: 5.22, tiltX: 0.24, tiltZ: 0.50, wobble: 0.16, color: palette.amber },
        { label: 'APIs', r: 2.04, speed: -0.28, phase: 1.15, tiltX: 0.58, tiltZ: 0.24, wobble: 0.22, color: palette.pink },
        { label: 'MySQL', r: 2.38, speed: 0.19, phase: 3.20, tiltX: -0.14, tiltZ: 0.60, wobble: 0.26, color: palette.cyan }
    ];

    var RINGS = [
        { r: 1.84, tiltX: 1.08, tiltZ: 0.28, spin: 0.10, markerSpeed: 0.32, offset: 0.5, color: palette.sky },
        { r: 2.26, tiltX: -0.52, tiltZ: 0.82, spin: -0.07, markerSpeed: -0.26, offset: 2.4, color: palette.emerald },
        { r: 2.66, tiltX: 0.20, tiltZ: -0.40, spin: 0.05, markerSpeed: 0.21, offset: 4.4, color: palette.indigo }
    ];

    var STARS = [];
    for (var s = 0; s < 96; s++) {
        var starPick = rand();
        STARS.push({
            x: (rand() * 2 - 1) * 3.2,
            y: (rand() * 2 - 1) * 2.2,
            z: (rand() * 2 - 1) * 3.0,
            size: 0.65 + rand() * 1.6,
            alpha: 0.16 + rand() * 0.52,
            speed: 0.03 + rand() * 0.065,
            phase: rand() * TAU,
            tone: starPick > 0.82 ? palette.mint : (starPick > 0.55 ? palette.indigo : palette.ice)
        });
    }

    var width = 0;
    var height = 0;
    var dpr = 1;
    var unit = 100;
    var originX = 0;
    var originY = 0;
    var cam = 5.2;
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
    function clamp(value, min, max) {
        return Math.max(min, Math.min(max, value));
    }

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
        var scale = cam / Math.max(1.6, cam - p.z);
        return {
            x: originX + p.x * unit * scale,
            y: originY + p.y * unit * scale,
            scale: scale,
            z: p.z
        };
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
        return 'rgba(' + ((num >> 16) & 255) + ',' + ((num >> 8) & 255) + ',' + (num & 255) + ',' + alpha.toFixed(3) + ')';
    }

    function drawGlow(x, y, radius, hex, alpha) {
        if (radius <= 0 || alpha <= 0) {
            return;
        }
        var grad = ctx.createRadialGradient(x, y, 0, x, y, radius);
        grad.addColorStop(0, rgba(hex, alpha));
        grad.addColorStop(0.42, rgba(hex, alpha * 0.42));
        grad.addColorStop(1, rgba(hex, 0));
        ctx.fillStyle = grad;
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, TAU);
        ctx.fill();
    }

    function quadPoint(p0, cx, cy, p1, t) {
        var u = 1 - t;
        return {
            x: u * u * p0.x + 2 * u * t * cx + t * t * p1.x,
            y: u * u * p0.y + 2 * u * t * cy + t * t * p1.y
        };
    }

    function satelliteWorld(sat, t) {
        var angle = sat.phase + t * sat.speed;
        var p = {
            x: Math.cos(angle) * sat.r,
            y: Math.sin(angle * 1.25 + sat.phase) * sat.wobble,
            z: Math.sin(angle) * sat.r
        };
        return tiltPoint(p, sat.tiltX + mouseY * 0.07, sat.tiltZ + mouseX * 0.07);
    }

    function resize() {
        var rect = wrap.getBoundingClientRect();
        width = Math.max(260, Math.round(rect.width));
        height = Math.max(260, Math.round(rect.height));
        dpr = Math.min(1.75, window.devicePixelRatio || 1);
        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        unit = Math.min(width, height) * 0.185;
        originX = width / 2;
        originY = height * 0.485;

        if (reduceMotion || !isRunning) {
            draw(elapsed);
        }
    }

    /* ------------------------------------------------------------------
     * Drawing passes
     * ---------------------------------------------------------------- */
    function drawBackdrop(time) {
        ctx.clearRect(0, 0, width, height);

        var glow = ctx.createRadialGradient(originX, originY, unit * 0.2, originX, originY, Math.max(width, height) * 0.74);
        glow.addColorStop(0, 'rgba(56, 189, 248, 0.15)');
        glow.addColorStop(0.36, 'rgba(37, 99, 235, 0.085)');
        glow.addColorStop(0.68, 'rgba(52, 211, 153, 0.035)');
        glow.addColorStop(1, 'rgba(7, 17, 31, 0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, width, height);

        // Two drifting colour accents for depth behind the cloud.
        drawGlow(originX - unit * 1.5 + mouseX * 24, originY - unit * 0.5 + mouseY * 14, unit * 1.6, palette.indigo, 0.09);
        drawGlow(originX + unit * 1.55 + mouseX * -18, originY + unit * 0.75 + mouseY * -12, unit * 1.5, palette.emerald, 0.065);

        // Faint data-floor rings beneath the cloud.
        for (var g = 0; g < 3; g++) {
            var floorRadius = 2.15 + g * 0.55;
            ctx.beginPath();
            for (var a = 0; a <= 72; a++) {
                var angle = (a / 72) * TAU;
                var fp = project({ x: Math.cos(angle) * floorRadius, y: 1.58, z: Math.sin(angle) * floorRadius });
                if (a === 0) {
                    ctx.moveTo(fp.x, fp.y);
                } else {
                    ctx.lineTo(fp.x, fp.y);
                }
            }
            ctx.strokeStyle = 'rgba(125, 211, 252, ' + (0.055 - g * 0.012).toFixed(3) + ')';
            ctx.lineWidth = 1;
            ctx.stroke();
        }

        // 3D star / data-mote field with subtle parallax.
        for (var i = 0; i < STARS.length; i++) {
            var star = STARS[i];
            var starAngle = time * star.speed + mouseX * 0.14;
            var p = rotate({ x: star.x, y: star.y, z: star.z }, starAngle, -0.10 + mouseY * 0.12, 0);
            var scr = project(p);
            if (scr.x < -14 || scr.x > width + 14 || scr.y < -14 || scr.y > height + 14) {
                continue;
            }
            var twinkle = 0.72 + Math.sin(time * 1.35 + star.phase) * 0.28;
            var alpha = clamp(star.alpha * twinkle * (0.55 + scr.scale * 0.45), 0, 0.85);
            var radius = Math.max(0.55, star.size * scr.scale);

            ctx.beginPath();
            ctx.fillStyle = rgba(star.tone, alpha);
            ctx.arc(scr.x, scr.y, radius, 0, TAU);
            ctx.fill();

            if (star.size > 1.95) {
                ctx.beginPath();
                ctx.strokeStyle = rgba(star.tone, alpha * 0.38);
                ctx.lineWidth = 0.8;
                ctx.moveTo(scr.x - radius * 3.1, scr.y);
                ctx.lineTo(scr.x + radius * 3.1, scr.y);
                ctx.moveTo(scr.x, scr.y - radius * 3.1);
                ctx.lineTo(scr.x, scr.y + radius * 3.1);
                ctx.stroke();
            }
        }
    }

    function drawRings(time) {
        for (var r = 0; r < RINGS.length; r++) {
            var ring = RINGS[r];
            var spin = time * ring.spin;

            // Faint orbit path.
            ctx.beginPath();
            for (var i = 0; i <= 96; i++) {
                var a = (i / 96) * TAU + spin;
                var p = tiltPoint({ x: Math.cos(a) * ring.r, y: 0, z: Math.sin(a) * ring.r }, ring.tiltX, ring.tiltZ);
                var scr = project(p);
                if (i === 0) {
                    ctx.moveTo(scr.x, scr.y);
                } else {
                    ctx.lineTo(scr.x, scr.y);
                }
            }
            ctx.strokeStyle = rgba(ring.color, 0.11);
            ctx.lineWidth = 1;
            ctx.stroke();

            // Bright animated arc travelling along the orbit.
            var markerAngle = time * ring.markerSpeed + ring.offset;
            ctx.beginPath();
            for (var j = 0; j <= 22; j++) {
                var arcAngle = markerAngle - 0.34 + (j / 22) * 0.68 + spin;
                var ap = tiltPoint({ x: Math.cos(arcAngle) * ring.r, y: 0, z: Math.sin(arcAngle) * ring.r }, ring.tiltX, ring.tiltZ);
                var ascr = project(ap);
                if (j === 0) {
                    ctx.moveTo(ascr.x, ascr.y);
                } else {
                    ctx.lineTo(ascr.x, ascr.y);
                }
            }
            ctx.strokeStyle = rgba(ring.color, 0.52);
            ctx.lineWidth = 2.2;
            ctx.stroke();

            // Leading beacon with soft glow.
            var markerBase = { x: Math.cos(markerAngle + spin) * ring.r, y: 0, z: Math.sin(markerAngle + spin) * ring.r };
            var marker = project(tiltPoint(markerBase, ring.tiltX, ring.tiltZ));
            var markerRadius = Math.max(1.6, 2.4 * marker.scale);
            drawGlow(marker.x, marker.y, unit * 0.18, ring.color, 0.55);
            ctx.beginPath();
            ctx.fillStyle = rgba(ring.color, 0.96);
            ctx.arc(marker.x, marker.y, markerRadius, 0, TAU);
            ctx.fill();

            // Secondary faint trailing bead.
            var trailAngle = markerAngle - 0.68 + spin;
            var trailBase = { x: Math.cos(trailAngle) * ring.r, y: 0, z: Math.sin(trailAngle) * ring.r };
            var trail = project(tiltPoint(trailBase, ring.tiltX, ring.tiltZ));
            ctx.beginPath();
            ctx.fillStyle = rgba(ring.color, 0.45);
            ctx.arc(trail.x, trail.y, Math.max(1, markerRadius * 0.56), 0, TAU);
            ctx.fill();
        }
    }

    function computeNodes(time) {
        return SATELLITES.map(function (sat, index) {
            var world = satelliteWorld(sat, time);
            return {
                sat: sat,
                index: index,
                world: world,
                scr: project(world)
            };
        });
    }

    function drawLinks(nodes, time) {
        var anchor = { x: originX, y: originY + unit * 0.06 };

        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var sat = node.sat;
            var scr = node.scr;
            var depth = clamp((node.world.z + 2.6) / 5.2, 0, 1);
            var dx = scr.x - anchor.x;
            var dy = scr.y - anchor.y;
            var dist = Math.sqrt(dx * dx + dy * dy) || 1;
            var bend = (node.index % 2 === 0 ? 1 : -1) * Math.min(52, dist * 0.13);
            var cx = anchor.x + dx * 0.5 + (-dy / dist) * bend;
            var cy = anchor.y + dy * 0.5 + (dx / dist) * bend;

            // Curved data link.
            var grad = ctx.createLinearGradient(anchor.x, anchor.y, scr.x, scr.y);
            grad.addColorStop(0, rgba(sat.color, 0.03));
            grad.addColorStop(0.5, rgba(sat.color, 0.12 + depth * 0.10));
            grad.addColorStop(1, rgba(sat.color, 0.40 + depth * 0.16));
            ctx.beginPath();
            ctx.moveTo(anchor.x, anchor.y);
            ctx.quadraticCurveTo(cx, cy, scr.x, scr.y);
            ctx.strokeStyle = grad;
            ctx.lineWidth = 0.85 + depth * 0.55;
            ctx.stroke();

            // Two pulses per link: one inbound from the node, one outbound.
            for (var p = 0; p < 2; p++) {
                var progress = (time * (0.16 + p * 0.035) + node.index * 0.19 + p * 0.47) % 1;
                var t = p === 0 ? 1 - progress : progress;
                var point = quadPoint(anchor, cx, cy, scr, t);
                var travelFade = p === 0 ? clamp(1 - Math.abs(t - 0.08) * 0.8, 0.25, 1) : clamp(1 - t * 0.55, 0.35, 1);
                var pulseRadius = Math.max(1.8, 2.6 * scr.scale);

                drawGlow(point.x, point.y, pulseRadius * 4.2, sat.color, (0.42 + depth * 0.22) * travelFade);
                ctx.beginPath();
                ctx.fillStyle = rgba(sat.color, 0.95 * travelFade);
                ctx.arc(point.x, point.y, pulseRadius, 0, TAU);
                ctx.fill();

                // Short comet tail behind the pulse.
                var tailT = p === 0 ? Math.min(1, t + 0.045) : Math.max(0, t - 0.045);
                var tail = quadPoint(anchor, cx, cy, scr, tailT);
                ctx.beginPath();
                ctx.fillStyle = rgba(sat.color, 0.38 * travelFade);
                ctx.arc(tail.x, tail.y, pulseRadius * 0.62, 0, TAU);
                ctx.fill();
            }
        }
    }

    function drawCloud(time) {
        var yaw = Math.sin(time * 0.20) * 0.26 + mouseX * 0.36;
        var pitch = -0.12 + Math.sin(time * 0.31) * 0.055 + mouseY * 0.20;
        var roll = Math.sin(time * 0.17) * 0.035;
        var breathe = 1 + Math.sin(time * 0.9) * 0.022;
        var pulse = 0.5 + 0.5 * Math.sin(time * 1.15);

        // Outer atmospheric halos.
        drawGlow(originX, originY + unit * 0.08, unit * 2.75, palette.blue, 0.14 + pulse * 0.035);
        drawGlow(originX, originY + unit * 0.02, unit * 1.82, palette.sky, 0.15 + pulse * 0.045);

        // Soft volumetric lobe glow, depth sorted far to near.
        var rotatedLobes = CLOUD_LOBES.map(function (lobe, index) {
            var rp = rotate({ x: lobe.x, y: lobe.y, z: lobe.z }, yaw, pitch, roll);
            return { lobe: lobe, index: index, rp: rp, scr: project(rp) };
        });

        var lobeOrder = rotatedLobes.slice().sort(function (a, b) {
            return a.rp.z - b.rp.z;
        });

        for (var l = 0; l < lobeOrder.length; l++) {
            var item = lobeOrder[l];
            var lobe = item.lobe;
            var lscr = item.scr;
            var depth = clamp((item.rp.z + 1.25) / 2.5, 0, 1);
            var lfo = Math.sin(time * 0.8 + item.index * 1.1) * 0.025;
            var rad = lobe.r * unit * lscr.scale * (0.96 + lfo) * breathe;

            ctx.save();
            ctx.translate(lscr.x, lscr.y);
            ctx.scale(1, 0.86);
            var g = ctx.createRadialGradient(-rad * 0.18, -rad * 0.22, rad * 0.04, 0, 0, rad);
            g.addColorStop(0, 'rgba(224, 242, 254, ' + (0.26 + depth * 0.14).toFixed(3) + ')');
            g.addColorStop(0.34, rgba(lobe.tone, 0.22 + depth * 0.12));
            g.addColorStop(0.72, rgba(palette.blue, 0.15 + depth * 0.08));
            g.addColorStop(0.92, rgba(palette.indigo, 0.08 + depth * 0.05));
            g.addColorStop(1, 'rgba(11, 29, 63, 0)');
            ctx.fillStyle = g;
            ctx.beginPath();
            ctx.arc(0, 0, rad, 0, TAU);
            ctx.fill();

            ctx.beginPath();
            ctx.strokeStyle = 'rgba(147, 197, 253, ' + (0.07 + depth * 0.07).toFixed(3) + ')';
            ctx.lineWidth = 1;
            ctx.arc(0, 0, rad * 0.94, 0, TAU);
            ctx.stroke();

            ctx.beginPath();
            ctx.strokeStyle = 'rgba(186, 230, 253, ' + (0.16 + depth * 0.16).toFixed(3) + ')';
            ctx.lineWidth = Math.max(1.1, rad * 0.018);
            ctx.arc(0, 0, rad * 0.91, Math.PI * 1.04, Math.PI * 1.82);
            ctx.stroke();
            ctx.restore();
        }

        // Internal architecture mesh connecting lobe centres.
        ctx.save();
        ctx.strokeStyle = 'rgba(125, 211, 252, 0.10)';
        ctx.lineWidth = 1;
        for (var c = 0; c < CLOUD_LINKS.length; c++) {
            var a = rotatedLobes[CLOUD_LINKS[c][0]];
            var b = rotatedLobes[CLOUD_LINKS[c][1]];
            ctx.beginPath();
            ctx.moveTo(a.scr.x, a.scr.y);
            ctx.lineTo(b.scr.x, b.scr.y);
            ctx.stroke();
        }
        ctx.restore();

        // Point-cloud shell: the clearest read of the 3D cloud form.
        var points = CLOUD_PARTICLES.map(function (p) {
            var rp = rotate(p, yaw, pitch, roll);
            return { p: p, rp: rp, scr: project(rp) };
        }).sort(function (a, b) {
            return a.rp.z - b.rp.z;
        });

        for (var i = 0; i < points.length; i++) {
            var pt = points[i];
            var p = pt.p;
            var ps = pt.scr;
            var pDepth = clamp((pt.rp.z + 1.25) / 2.5, 0, 1);
            var twinkle = 0.72 + 0.28 * Math.sin(time * p.speed + p.phase);
            var alpha = (0.16 + pDepth * 0.68) * twinkle;
            var radius = Math.max(0.55, p.size * ps.scale * (0.74 + pDepth * 0.55));

            if (p.spark && pDepth > 0.5) {
                ctx.beginPath();
                ctx.fillStyle = rgba(p.tone, 0.11 * pDepth * twinkle);
                ctx.arc(ps.x, ps.y, radius * 3.4, 0, TAU);
                ctx.fill();
            }

            ctx.beginPath();
            ctx.fillStyle = rgba(p.tone, alpha);
            ctx.arc(ps.x, ps.y, radius, 0, TAU);
            ctx.fill();
        }

        // Bright cloud core.
        drawGlow(originX, originY + unit * 0.02, unit * (0.76 + pulse * 0.08), palette.ice, 0.18 + pulse * 0.07);
        drawGlow(originX, originY + unit * 0.02, unit * (0.24 + pulse * 0.045), '#f0f9ff', 0.42 + pulse * 0.12);
    }

    function drawSatellites(nodes, time) {
        var fontBase = Math.max(11, Math.min(12.5, width / 46));

        for (var i = 0; i < nodes.length; i++) {
            var node = nodes[i];
            var sat = node.sat;
            var scr = node.scr;
            var depth = clamp((node.world.z + 2.6) / 5.2, 0, 1);
            var scale = scr.scale;
            var nodeRadius = Math.max(7, 10.5 * scale);
            var beat = 0.5 + 0.5 * Math.sin(time * 1.25 + node.index * 1.41);

            // Halo and dashed orbital ring around the node badge.
            drawGlow(scr.x, scr.y, nodeRadius * (2.7 + beat * 0.8), sat.color, 0.17 + beat * 0.18);

            ctx.save();
            ctx.translate(scr.x, scr.y);
            ctx.rotate(time * 0.42 * (node.index % 2 ? 1 : -1) + node.index);
            if (ctx.setLineDash) {
                ctx.setLineDash([4, 5]);
            }
            ctx.beginPath();
            ctx.arc(0, 0, nodeRadius + 5.5, 0, TAU);
            ctx.strokeStyle = rgba(sat.color, 0.28 + depth * 0.22);
            ctx.lineWidth = 1;
            ctx.stroke();
            if (ctx.setLineDash) {
                ctx.setLineDash([]);
            }
            ctx.restore();

            // Glass node body.
            var bodyGrad = ctx.createRadialGradient(
                scr.x - nodeRadius * 0.32,
                scr.y - nodeRadius * 0.36,
                0,
                scr.x,
                scr.y,
                nodeRadius * 1.12
            );
            bodyGrad.addColorStop(0, 'rgba(22, 46, 82, 0.97)');
            bodyGrad.addColorStop(1, 'rgba(4, 10, 24, 0.97)');
            ctx.beginPath();
            ctx.fillStyle = bodyGrad;
            ctx.arc(scr.x, scr.y, nodeRadius, 0, TAU);
            ctx.fill();
            ctx.strokeStyle = rgba(sat.color, 0.90);
            ctx.lineWidth = 1.6;
            ctx.stroke();

            ctx.beginPath();
            ctx.fillStyle = sat.color;
            ctx.arc(scr.x, scr.y, Math.max(2.2, nodeRadius * 0.34), 0, TAU);
            ctx.fill();
            ctx.beginPath();
            ctx.fillStyle = 'rgba(255, 255, 255, 0.82)';
            ctx.arc(scr.x - nodeRadius * 0.25, scr.y - nodeRadius * 0.28, Math.max(0.8, nodeRadius * 0.10), 0, TAU);
            ctx.fill();

            // Label pill offset away from the cloud.
            var dx = scr.x - originX;
            var dy = scr.y - originY;
            var dist = Math.sqrt(dx * dx + dy * dy) || 1;
            var offset = Math.max(22, 27 * scale);
            var labelX = scr.x + (dx / dist) * offset;
            var labelY = scr.y + (dy / dist) * offset - 1;

            ctx.font = '600 ' + fontBase.toFixed(1) + 'px "Segoe UI", system-ui, -apple-system, sans-serif';
            var textWidth = ctx.measureText(sat.label).width;
            var padX = 9;
            var pillWidth = textWidth + padX * 2 + 12;
            var pillHeight = 25;

            labelX = clamp(labelX, pillWidth / 2 + 4, width - pillWidth / 2 - 4);
            var minLabelY = pillHeight / 2 + 6;
            var maxLabelY = height - pillHeight / 2 - 44;
            if (maxLabelY < minLabelY) {
                maxLabelY = height - pillHeight / 2 - 4;
            }
            labelY = clamp(labelY, minLabelY, maxLabelY);

            ctx.save();
            ctx.globalAlpha = 0.72 + depth * 0.28;

            roundRect(ctx, labelX - pillWidth / 2, labelY - pillHeight / 2, pillWidth, pillHeight, 12.5);
            ctx.fillStyle = 'rgba(5, 13, 29, 0.86)';
            ctx.fill();
            ctx.strokeStyle = rgba(sat.color, 0.34 + depth * 0.30);
            ctx.lineWidth = 1;
            ctx.stroke();

            ctx.beginPath();
            ctx.fillStyle = rgba(sat.color, 0.86);
            ctx.arc(labelX - pillWidth / 2 + padX + 2, labelY, 2.4, 0, TAU);
            ctx.fill();

            ctx.fillStyle = palette.text;
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillText(sat.label, labelX - pillWidth / 2 + padX + 9, labelY + 0.5);
            ctx.restore();
        }
    }

    function draw(time) {
        if (width <= 0 || height <= 0) {
            return;
        }
        ctx.lineJoin = 'round';
        ctx.lineCap = 'round';
        ctx.globalAlpha = 1;
        drawBackdrop(time);
        drawRings(time);
        var nodes = computeNodes(time);
        drawLinks(nodes, time);
        drawCloud(time);
        drawSatellites(nodes, time);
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
        targetX = clamp(((event.clientX - rect.left) / rect.width - 0.5) * 2, -1, 1);
        targetY = clamp(((event.clientY - rect.top) / rect.height - 0.5) * 2, -1, 1);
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
