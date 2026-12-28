@php
    $now = now();
    $month = (int) $now->month;
    $day = (int) $now->day;
    $ymd = $now->format('Y-m-d');

    // Preview overrides: ?season=christmas|snow|newyear|independence|ramadhan|imlek|off
    $previewSeason = request()->query('season');
    $allowedSeasons = ['snow', 'christmas', 'newyear', 'independence', 'ramadhan', 'imlek', 'off'];
    if (!in_array($previewSeason, $allowedSeasons, true)) {
        $previewSeason = null;
    }

    // Snow/particle density: 'light' | 'medium' | 'dense' (or ?density=light|medium|dense)
    $density = request()->query('density', 'medium');
    if (!in_array($density, ['light', 'medium', 'dense'], true)) {
        $density = 'medium';
    }

    // Time-of-day override for preview: ?time=morning|day|dusk|night (default: auto from browser clock)
    $timeOverride = request()->query('time', 'auto');
    if (!in_array($timeOverride, ['auto', 'morning', 'day', 'dusk', 'night'], true)) {
        $timeOverride = 'auto';
    }

    // Shifting holidays lookup table (2026-2030) for lunar/hijri dates
    $shiftingHolidays = [
        'ramadhan' => [
            ['2026-03-19', '2026-03-23'], // Idul Fitri 2026
            ['2027-03-08', '2027-03-12'], // Idul Fitri 2027
            ['2028-02-25', '2028-02-29'], // Idul Fitri 2028
            ['2029-02-13', '2029-02-17'], // Idul Fitri 2029
            ['2030-02-03', '2030-02-07'], // Idul Fitri 2030
        ],
        'imlek' => [
            ['2026-02-16', '2026-02-18'],
            ['2027-02-05', '2027-02-07'],
            ['2028-01-25', '2028-01-27'],
            ['2029-02-12', '2029-02-14'],
            ['2030-02-02', '2030-02-04'],
        ],
    ];

    $season = 'none';

    if ($previewSeason !== null) {
        $season = $previewSeason === 'off' ? 'none' : $previewSeason;
    } else {
        foreach ($shiftingHolidays as $key => $ranges) {
            foreach ($ranges as [$start, $end]) {
                if ($ymd >= $start && $ymd <= $end) {
                    $season = $key;
                    break 2;
                }
            }
        }

        if ($season === 'none') {
            if ($month === 12 && $day >= 20 && $day <= 26) {
                $season = 'christmas';
            } elseif (($month === 12 && $day === 31) || ($month === 1 && $day <= 2)) {
                $season = 'newyear';
            } elseif ($month === 8 && $day >= 15 && $day <= 18) {
                $season = 'independence';
            } elseif ($month === 12 || $month === 1 || $month === 2) {
                $season = 'snow';
            }
        }
    }
@endphp

@if($season !== 'none')
<style>
    #seasonal-canvas {
        position: fixed;
        inset: 0;
        width: 100vw;
        height: 100vh;
        height: 100dvh;
        pointer-events: none;
        z-index: 1;
    }
    @if($season === 'snow' || $season === 'christmas')
    /* Frosted crystallization effect on login/SSO white card */
    .mlogin-card {
        position: relative;
        box-shadow:
            0 30px 80px rgba(0, 0, 0, 0.45),
            0 0 0 1.5px rgba(125, 211, 252, 0.55),
            0 0 28px rgba(56, 189, 248, 0.22) !important;
    }
    .mlogin-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, rgba(14,165,233,0.25), rgba(56,189,248,0.85) 30%, rgba(186,230,253,0.95) 50%, rgba(56,189,248,0.85) 70%, rgba(14,165,233,0.25));
        pointer-events: none;
        z-index: 3;
    }
    .mlogin-card::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: inherit;
        pointer-events: none;
        z-index: 3;
        background:
            radial-gradient(150px 100px at 0% 0%, rgba(56, 189, 248, 0.16), transparent 72%),
            radial-gradient(150px 100px at 100% 0%, rgba(56, 189, 248, 0.16), transparent 72%),
            radial-gradient(110px 75px at 0% 100%, rgba(125, 211, 252, 0.12), transparent 70%),
            radial-gradient(110px 75px at 100% 100%, rgba(125, 211, 252, 0.12), transparent 70%);
    }
    .mlogin-frost-corner {
        position: absolute;
        top: 0;
        width: 84px;
        height: 84px;
        pointer-events: none;
        z-index: 4;
        opacity: 0.65;
    }
    .mlogin-frost-corner.left { left: 0; }
    .mlogin-frost-corner.right { right: 0; transform: scaleX(-1); }

    /* Matching frosted crystallization on module selection page */
    .links {
        position: relative;
    }
    .links .link {
        border-color: rgba(125, 211, 252, 0.22);
        box-shadow: inset 0 1px 0 rgba(224, 242, 254, 0.24);
    }
    .profile .avatar {
        box-shadow: 0 0 0 2px rgba(186, 230, 253, 0.38), 0 0 22px rgba(56, 189, 248, 0.35) !important;
    }
    .module-frost-corner {
        position: absolute;
        top: 0;
        width: 68px;
        height: 68px;
        pointer-events: none;
        z-index: 5;
        opacity: 0.72;
    }
    .module-frost-corner.left { left: 0; }
    .module-frost-corner.right { right: 0; transform: scaleX(-1); }
    @media (max-width: 480px) {
        .mlogin-frost-corner {
            width: 56px;
            height: 56px;
            opacity: 0.55;
        }
        .module-frost-corner {
            width: 52px;
            height: 52px;
            opacity: 0.6;
        }
    }
    @endif
    @media (prefers-reduced-motion: reduce) {
        #seasonal-canvas {
            display: none !important;
        }
    }
</style>

<canvas
    id="seasonal-canvas"
    aria-hidden="true"
    data-season="{{ $season }}"
    data-density="{{ $density }}"
    data-time="{{ $timeOverride }}"
></canvas>

<script>
(function () {
    var canvas = document.getElementById('seasonal-canvas');
    if (!canvas || !canvas.getContext) return;

    var season = canvas.getAttribute('data-season') || 'snow';
    var densityMode = canvas.getAttribute('data-density') || 'medium';
    var timeMode = canvas.getAttribute('data-time') || 'auto';

    // Inject delicate frost crystal SVG corners into .mlogin-card (login/SSO) and .links (modules)
    if (season === 'snow' || season === 'christmas') {
        var buildFrostSvg = function (strokeMain, strokeSub) {
            return '<svg viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg">'
                + '<path d="M2 2 L36 22 M2 2 L22 36 M2 2 L50 9 M2 2 L9 50" stroke="' + strokeMain + '" stroke-width="1.25" stroke-linecap="round"/>'
                + '<path d="M19 12 L26 6 M19 12 L15 20 M12 19 L6 26 M12 19 L20 15 M30 18 L38 14 M18 30 L14 38" stroke="' + strokeSub + '" stroke-width="1.0" stroke-linecap="round"/>'
                + '<circle cx="36" cy="22" r="1.6" fill="' + strokeMain + '"/><circle cx="22" cy="36" r="1.6" fill="' + strokeMain + '"/>'
                + '</svg>';
        };

        var card = document.querySelector('.mlogin-card');
        if (card) {
            var whiteCardSvg = buildFrostSvg('#0284c7', '#38bdf8');
            ['left', 'right'].forEach(function (side) {
                var el = document.createElement('span');
                el.className = 'mlogin-frost-corner ' + side;
                el.setAttribute('aria-hidden', 'true');
                el.innerHTML = whiteCardSvg;
                card.appendChild(el);
            });
        }

        var linksWrap = document.querySelector('.links');
        if (linksWrap) {
            var darkCardSvg = buildFrostSvg('#bae6fd', '#7dd3fc');
            ['left', 'right'].forEach(function (side) {
                var el = document.createElement('span');
                el.className = 'module-frost-corner ' + side;
                el.setAttribute('aria-hidden', 'true');
                el.innerHTML = darkCardSvg;
                linksWrap.appendChild(el);
            });
        }
    }

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var ctx = canvas.getContext('2d');
    var width = 0;
    var height = 0;
    var dpr = 1;
    var particles = [];
    var rafId = null;
    var time = 0;
    var pointer = { x: -9999, y: -9999, vx: 0, active: false };

    var isWinter = (season === 'snow' || season === 'christmas');

    // Determine time-of-day lighting phase (winter has later sunrise, dimmer midday, earlier dusk/night)
    function getLightingPhase() {
        if (timeMode !== 'auto') return timeMode;
        var now = new Date();
        var hm = now.getHours() + now.getMinutes() / 60;
        if (isWinter) {
            if (hm >= 7 && hm < 10.5) return 'morning';
            if (hm >= 10.5 && hm < 15.5) return 'day';
            if (hm >= 15.5 && hm < 17.5) return 'dusk';
            return 'night';
        }
        if (hm >= 5 && hm < 11) return 'morning';
        if (hm >= 11 && hm < 16) return 'day';
        if (hm >= 16 && hm < 18.5) return 'dusk';
        return 'night';
    }

    var lightingPhase = getLightingPhase();
    var sunDim = isWinter ? 0.72 : 1.0;

    // Lighting profiles per time of day (winter dims daytime sun & cools twilight)
    var lightingProfiles = {
        morning: {
            skyTop: 'rgba(186, 230, 253, ' + (0.08 * sunDim).toFixed(3) + ')',
            skyBottom: 'rgba(253, 230, 138, ' + (0.055 * sunDim).toFixed(3) + ')',
            alphaBoost: isWinter ? 0.96 : 1.05,
            warmTint: { r: 254, g: 243, b: 199 }
        },
        day: {
            skyTop: 'rgba(224, 242, 254, ' + (0.09 * sunDim).toFixed(3) + ')',
            skyBottom: 'rgba(186, 230, 253, ' + (0.05 * sunDim).toFixed(3) + ')',
            alphaBoost: isWinter ? 0.98 : 1.12,
            warmTint: isWinter ? { r: 226, g: 232, b: 240 } : { r: 240, g: 249, b: 255 }
        },
        dusk: {
            skyTop: 'rgba(56, 189, 248, ' + (0.04 * sunDim).toFixed(3) + ')',
            skyBottom: 'rgba(251, 146, 60, ' + (0.085 * sunDim).toFixed(3) + ')',
            alphaBoost: isWinter ? 0.92 : 0.98,
            warmTint: { r: 254, g: 215, b: 170 }
        },
        night: {
            skyTop: 'rgba(14, 116, 144, 0.04)',
            skyBottom: 'rgba(186, 230, 253, 0.045)',
            alphaBoost: 0.88,
            warmTint: { r: 186, g: 230, b: 253 }
        }
    };

    var light = lightingProfiles[lightingPhase] || lightingProfiles.night;

    var palettes = {
        snow: [
            { r: 255, g: 255, b: 255 },
            { r: 224, g: 242, b: 254 },
            light.warmTint
        ],
        christmas: [
            { r: 255, g: 255, b: 255 },
            { r: 224, g: 242, b: 254 },
            { r: 251, g: 191, b: 36 },
            { r: 52, g: 211, b: 153 },
            { r: 248, g: 113, b: 113 }
        ],
        newyear: [
            { r: 251, g: 191, b: 36 },
            { r: 125, g: 211, b: 252 },
            { r: 255, g: 255, b: 255 }
        ],
        independence: [
            { r: 239, g: 68, b: 68 },
            { r: 255, g: 255, b: 255 }
        ],
        ramadhan: [
            { r: 52, g: 211, b: 153 },
            { r: 251, g: 191, b: 36 },
            { r: 255, g: 255, b: 255 }
        ],
        imlek: [
            { r: 239, g: 68, b: 68 },
            { r: 251, g: 191, b: 36 }
        ]
    };

    function rand(min, max) {
        return Math.random() * (max - min) + min;
    }

    function rgba(c, a) {
        return 'rgba(' + c.r + ',' + c.g + ',' + c.b + ',' + Math.max(0, Math.min(1, a)).toFixed(3) + ')';
    }

    function resize() {
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        width = window.innerWidth;
        height = window.innerHeight;
        canvas.width = Math.floor(width * dpr);
        canvas.height = Math.floor(height * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function createParticle(randomY) {
        var colors = palettes[season] || palettes.snow;
        var isSnowSeason = (season === 'snow' || season === 'christmas');
        var layerRand = Math.random();
        var layer = layerRand < 0.48 ? 0 : (layerRand < 0.84 ? 1 : 2);

        var c;
        if (season === 'christmas' && Math.random() < 0.7) {
            c = colors[Math.floor(Math.random() * 2)];
        } else {
            c = colors[Math.floor(Math.random() * colors.length)];
        }

        var isUpward = (season === 'ramadhan' || season === 'newyear' || season === 'imlek') && Math.random() < 0.55;
        var baseSpeed = layer === 0 ? rand(0.22, 0.46) : (layer === 1 ? rand(0.48, 0.82) : rand(0.78, 1.18));
        var radius = layer === 0 ? rand(0.9, 1.7) : (layer === 1 ? rand(1.8, 3.1) : rand(3.5, 5.5));
        var rawAlpha = layer === 0 ? rand(0.18, 0.36) : (layer === 1 ? rand(0.36, 0.64) : rand(0.22, 0.44));

        return {
            x: rand(-20, width + 20),
            y: randomY ? rand(0, height) : (isUpward ? height + 16 : -16),
            r: radius,
            layer: layer,
            vy: isUpward ? -baseSpeed * 0.7 : baseSpeed,
            vx: rand(-0.12, 0.12),
            swayAmp: layer === 0 ? rand(0.1, 0.25) : rand(0.22, 0.55),
            swayFreq: rand(0.006, 0.015),
            phase: rand(0, Math.PI * 2),
            rot: rand(0, Math.PI * 2),
            rotSpeed: rand(-0.008, 0.008),
            color: c,
            baseAlpha: Math.min(0.85, rawAlpha * light.alphaBoost),
            alpha: 0.4,
            twinkle: !isSnowSeason || (season === 'christmas' && c !== colors[0] && c !== colors[1]) || lightingPhase === 'night',
            isCrystal: isSnowSeason && layer === 1 && Math.random() < 0.18,
            isBokeh: layer === 2
        };
    }

    function initParticles() {
        var densityMap = {
            light: width < 600 ? 22 : 34,
            medium: width < 600 ? 34 : 56,
            dense: width < 600 ? 52 : 90
        };
        var count = densityMap[densityMode] || densityMap.medium;
        particles = [];
        for (var i = 0; i < count; i++) {
            particles.push(createParticle(true));
        }
    }

    // Time-of-day atmospheric lighting wash (subtle, no hard edges)
    function drawTimeLighting() {
        var topGrad = ctx.createLinearGradient(0, 0, 0, height * 0.45);
        topGrad.addColorStop(0, light.skyTop);
        topGrad.addColorStop(1, 'rgba(0, 0, 0, 0)');
        ctx.fillStyle = topGrad;
        ctx.fillRect(0, 0, width, height * 0.45);

        var botGrad = ctx.createLinearGradient(0, height * 0.65, 0, height);
        botGrad.addColorStop(0, 'rgba(0, 0, 0, 0)');
        botGrad.addColorStop(1, light.skyBottom);
        ctx.fillStyle = botGrad;
        ctx.fillRect(0, height * 0.65, width, height * 0.35);
    }

    function drawCrystal(p) {
        ctx.save();
        ctx.translate(p.x, p.y);
        ctx.rotate(p.rot);
        ctx.strokeStyle = rgba(p.color, p.alpha);
        ctx.lineWidth = 0.85;
        ctx.lineCap = 'round';
        var arm = p.r * 1.45;
        for (var i = 0; i < 3; i++) {
            ctx.beginPath();
            ctx.moveTo(-arm, 0);
            ctx.lineTo(arm, 0);
            ctx.stroke();
            ctx.rotate(Math.PI / 3);
        }
        ctx.restore();
    }

    function drawBokeh(p) {
        var grad = ctx.createRadialGradient(p.x, p.y, 0, p.x, p.y, p.r * 2.2);
        grad.addColorStop(0, rgba(p.color, p.alpha));
        grad.addColorStop(0.5, rgba(p.color, p.alpha * 0.35));
        grad.addColorStop(1, rgba(p.color, 0));
        ctx.beginPath();
        ctx.arc(p.x, p.y, p.r * 2.2, 0, Math.PI * 2);
        ctx.fillStyle = grad;
        ctx.fill();
    }

    function step() {
        if (document.hidden) {
            rafId = null;
            return;
        }

        time += 0.01;
        var wind = Math.sin(time * 0.35) * 0.22;

        ctx.clearRect(0, 0, width, height);
        drawTimeLighting();

        for (var i = 0; i < particles.length; i++) {
            var p = particles[i];
            p.phase += p.swayFreq;
            p.rot += p.rotSpeed;

            var breezeX = 0;
            if (pointer.active) {
                var dx = p.x - pointer.x;
                var dy = p.y - pointer.y;
                var distSq = dx * dx + dy * dy;
                if (distSq < 12100 && distSq > 1) {
                    var dist = Math.sqrt(distSq);
                    breezeX = (dx / dist) * (1 - dist / 110) * 0.65 + pointer.vx * 0.035;
                }
            }

            p.x += p.vx + wind * (p.layer + 1) * 0.3 + Math.sin(p.phase) * p.swayAmp + breezeX;
            p.y += p.vy;

            p.alpha = p.twinkle
                ? p.baseAlpha * (0.6 + 0.4 * Math.sin(p.phase * 2.0))
                : p.baseAlpha;

            if (p.y > height + 20 || p.y < -20 || p.x < -28 || p.x > width + 28) {
                particles[i] = createParticle(false);
                continue;
            }

            if (p.isCrystal) {
                drawCrystal(p);
            } else if (p.isBokeh) {
                drawBokeh(p);
            } else {
                ctx.beginPath();
                ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
                ctx.fillStyle = rgba(p.color, p.alpha);
                ctx.fill();
            }
        }

        pointer.vx *= 0.9;
        rafId = window.requestAnimationFrame(step);
    }

    function start() {
        if (!document.hidden && !rafId) {
            rafId = window.requestAnimationFrame(step);
        }
    }

    window.addEventListener('mousemove', function (e) {
        if (pointer.active) {
            pointer.vx = Math.max(-10, Math.min(10, e.clientX - pointer.x));
        }
        pointer.x = e.clientX;
        pointer.y = e.clientY;
        pointer.active = true;
    }, { passive: true });

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            start();
        }
    });

    window.addEventListener('resize', function () {
        var prevW = width;
        resize();
        if (Math.abs(width - prevW) > 20) {
            initParticles();
        }
    });

    resize();
    initParticles();
    start();
})();
</script>
@endif
