<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>وردة ساحرة ← قلب فضائي</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #05030a;
            overflow: hidden;
            height: 100vh;
            width: 100vw;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
        }

        #canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            display: block;
            z-index: 2;
        }

        /* خلفية ساحرة فضائية مع توهج */
        .space-bg {
            position: fixed;
            inset: 0;
            z-index: 0;
            background:
                radial-gradient(ellipse at 30% 20%, rgba(80, 0, 120, 0.25) 0%, transparent 50%),
                radial-gradient(ellipse at 70% 80%, rgba(0, 60, 120, 0.2) 0%, transparent 50%),
                radial-gradient(ellipse at 50% 50%, rgba(20, 0, 40, 0.5) 0%, #05030a 100%);
        }

        .glow-bg {
            position: fixed;
            width: 70vmin;
            height: 70vmin;
            left: 50%;
            top: 45%;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            background:
                radial-gradient(circle, rgba(200, 30, 80, 0.25), rgba(120, 0, 60, 0.08) 50%, transparent 75%);
            filter: blur(60px);
            z-index: 1;
            animation: pulseGlow 4s infinite ease-in-out;
            pointer-events: none;
        }

        .glow-bg2 {
            position: fixed;
            width: 50vmin;
            height: 50vmin;
            left: 30%;
            top: 60%;
            transform: translate(-50%, -50%);
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 150, 255, 0.12), transparent 70%);
            filter: blur(70px);
            z-index: 0;
            animation: floatGlow 8s infinite alternate ease-in-out;
            pointer-events: none;
        }

        @keyframes pulseGlow {
            0%,
            100% {
                transform: translate(-50%, -50%) scale(0.9);
                opacity: 0.6;
            }
            50% {
                transform: translate(-50%, -50%) scale(1.2);
                opacity: 1;
            }
        }

        @keyframes floatGlow {
            0% {
                transform: translate(-50%, -50%) translate(0, 0) scale(1);
            }
            100% {
                transform: translate(-50%, -50%) translate(40px, -30px) scale(1.3);
            }
        }

        .title {
            position: fixed;
            top: 5%;
            left: 0;
            width: 100%;
            z-index: 10;
            text-align: center;
            pointer-events: none;
            color: rgba(255, 255, 255, 0.75);
            font-weight: 300;
            letter-spacing: 4px;
            text-shadow: 0 0 40px rgba(200, 40, 100, 0.4), 0 0 80px rgba(100, 0, 200, 0.2);
        }
        .title h1 {
            font-size: clamp(2rem, 5.5vw, 4.5rem);
            font-weight: 300;
            background: linear-gradient(135deg, #ff6b8a, #ff3b6f, #c084fc);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            filter: drop-shadow(0 0 30px rgba(255, 50, 100, 0.3));
        }
        .title h1 span {
            background: linear-gradient(135deg, #f97316, #ef4444, #ec4899);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
        }
        .title .sub {
            font-size: clamp(0.65rem, 1.2vw, 1rem);
            letter-spacing: 10px;
            color: rgba(255, 255, 255, 0.35);
            margin-top: 8px;
            text-shadow: 0 0 20px rgba(200, 100, 255, 0.2);
        }

        .controls {
            position: fixed;
            bottom: 5%;
            left: 50%;
            transform: translateX(-50%);
            z-index: 20;
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
            justify-content: center;
        }
        .controls button {
            background: rgba(15, 8, 25, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: #f0e8ec;
            padding: 12px 32px;
            border-radius: 60px;
            font-size: 0.85rem;
            font-weight: 400;
            letter-spacing: 1.5px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.8);
            border-image: linear-gradient(135deg, rgba(255, 50, 100, 0.3), rgba(150, 0, 255, 0.2)) 1;
        }
        .controls button.primary {
            background: linear-gradient(145deg, rgba(200, 20, 70, 0.7), rgba(100, 0, 60, 0.8));
            border-color: rgba(255, 80, 150, 0.4);
            box-shadow: 0 0 40px rgba(200, 30, 80, 0.2);
        }
        .controls button:hover {
            transform: translateY(-3px) scale(1.02);
            background: rgba(200, 30, 80, 0.6);
            border-color: #ff4d8a;
            box-shadow: 0 0 50px rgba(255, 30, 80, 0.3);
        }

        @media (max-width: 600px) {
            .controls button {
                padding: 10px 18px;
                font-size: 0.7rem;
            }
            .title {
                top: 4%;
            }
        }
    </style>
</head>
<body>

    <div class="space-bg"></div>
    <div class="glow-bg"></div>
    <div class="glow-bg2"></div>
    <canvas id="canvas"></canvas>

    <div class="title">
        <div class="sub">✦ سحر الفضاء ✦</div>
        <h1>وردة <span>ساحرة</span> ← قلب <span>فضائي</span></h1>
    </div>

    <div class="controls">
        <button class="primary" id="startBtn">✦ إبدأ الرحلة</button>
        <button id="replayBtn">↻ إعادة العرض</button>
    </div>

    <script>
        (function() {
            // ===== الكنفاس =====
            const canvas = document.getElementById('canvas');
            const ctx = canvas.getContext('2d');
            let W, H, dpr;

            function resize() {
                dpr = Math.min(window.devicePixelRatio || 1, 2);
                W = window.innerWidth;
                H = window.innerHeight;
                canvas.width = W * dpr;
                canvas.height = H * dpr;
                canvas.style.width = W + 'px';
                canvas.style.height = H + 'px';
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            }
            window.addEventListener('resize', resize);
            resize();

            // ===== أدوات =====
            const rand = (min, max) => Math.random() * (max - min) + min;
            const randInt = (min, max) => Math.floor(rand(min, max + 1));
            const lerp = (a, b, t) => a + (b - a) * t;
            const clamp = (v, min, max) => Math.min(max, Math.max(min, v));
            const choose = arr => arr[Math.floor(Math.random() * arr.length)];

            // ===== ألوان =====
            const roseGradients = [
                ['#5a0015', '#cc0033'],
                ['#7a001d', '#e6003a'],
                ['#3f000d', '#b3002d'],
                ['#920024', '#ff1a4a'],
                ['#2e0008', '#990025'],
            ];

            // ===== رسم البتلات =====
            function drawPetal(x, y, angle, size, color1, color2, curve = 0.7, rotation = 0, time = 0) {
                ctx.save();
                ctx.translate(x, y);
                ctx.rotate(angle + rotation);
                const w = size * 0.85;
                const h = size * 1.25;
                const grad = ctx.createRadialGradient(0, -h * 0.2, 2, 0, 0, h);
                grad.addColorStop(0, color2);
                grad.addColorStop(0.6, color1);
                grad.addColorStop(1, '#1a0008');
                ctx.fillStyle = grad;
                // توهج ديناميكي
                const glowIntensity = 15 + 10 * Math.sin(time * 0.005 + x + y);
                ctx.shadowColor = `rgba(255,40,80,${0.2 + 0.1 * Math.sin(time * 0.003 + x)})`;
                ctx.shadowBlur = glowIntensity;

                ctx.beginPath();
                ctx.moveTo(0, 0);
                ctx.bezierCurveTo(-w * 0.5, -h * 0.2, -w * 0.7, -h * 0.6, -w * 0.25, -h);
                ctx.quadraticCurveTo(0, -h * 0.9 - 3, w * 0.25, -h);
                ctx.bezierCurveTo(w * 0.7, -h * 0.6, w * 0.5, -h * 0.2, 0, 0);
                ctx.fill();

                // حافة مضيئة
                ctx.shadowBlur = 30;
                ctx.shadowColor = `rgba(255,100,150,${0.08 + 0.05 * Math.sin(time * 0.004 + y)})`;
                ctx.strokeStyle = `rgba(255,200,220,${0.08 + 0.06 * Math.sin(time * 0.003 + x)})`;
                ctx.lineWidth = 1.5;
                ctx.stroke();
                ctx.restore();
            }

            function drawLeaf(x, y, angle, size, color1, color2, time) {
                ctx.save();
                ctx.translate(x, y);
                ctx.rotate(angle);
                const grad = ctx.createLinearGradient(0, -size, 0, size);
                grad.addColorStop(0, color2);
                grad.addColorStop(0.5, color1);
                grad.addColorStop(1, '#0a2a0a');
                ctx.fillStyle = grad;
                ctx.shadowColor = `rgba(0,200,100,${0.1 + 0.05 * Math.sin(time * 0.003 + x)})`;
                ctx.shadowBlur = 18;
                ctx.beginPath();
                ctx.moveTo(0, -size);
                ctx.bezierCurveTo(-size * 0.7, -size * 0.3, -size * 0.6, size * 0.3, 0, size * 0.7);
                ctx.bezierCurveTo(size * 0.6, size * 0.3, size * 0.7, -size * 0.3, 0, -size);
                ctx.fill();
                ctx.restore();
            }

            // ===== نجوم متلألئة (خلفية) =====
            class Star {
                constructor() {
                    this.x = rand(0, W);
                    this.y = rand(0, H);
                    this.size = rand(0.3, 1.8);
                    this.speed = rand(0.1, 0.6);
                    this.alpha = rand(0.2, 0.9);
                    this.twinkleSpeed = rand(0.005, 0.025);
                    this.phase = rand(0, Math.PI * 2);
                }
                update(time) {
                    this.y += this.speed * 0.15;
                    if (this.y > H + 10) {
                        this.y = -10;
                        this.x = rand(0, W);
                    }
                    this.alpha = 0.4 + 0.6 * (0.5 + 0.5 * Math.sin(time * this.twinkleSpeed + this.phase));
                }
                draw() {
                    ctx.save();
                    ctx.globalAlpha = this.alpha * 0.7;
                    ctx.fillStyle = `rgba(255,255,255,${0.3 + 0.7 * this.alpha})`;
                    ctx.shadowBlur = 8;
                    ctx.shadowColor = `rgba(200,200,255,${this.alpha * 0.3})`;
                    ctx.beginPath();
                    ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                }
            }

            // ===== سحب غبار كوني =====
            class NebulaParticle {
                constructor() {
                    this.x = rand(0, W);
                    this.y = rand(0, H);
                    this.size = rand(2, 8);
                    this.speedX = rand(-0.2, 0.2);
                    this.speedY = rand(-0.1, 0.1);
                    this.alpha = rand(0.02, 0.08);
                    this.hue = rand(200, 320);
                }
                update() {
                    this.x += this.speedX * 0.3;
                    this.y += this.speedY * 0.3;
                    if (this.x < -50) this.x = W + 50;
                    if (this.x > W + 50) this.x = -50;
                    if (this.y < -50) this.y = H + 50;
                    if (this.y > H + 50) this.y = -50;
                }
                draw() {
                    ctx.save();
                    ctx.globalAlpha = this.alpha;
                    ctx.fillStyle = `hsla(${this.hue}, 70%, 60%, ${this.alpha})`;
                    ctx.shadowBlur = 40;
                    ctx.shadowColor = `hsla(${this.hue}, 80%, 70%, 0.2)`;
                    ctx.beginPath();
                    ctx.arc(this.x, this.y, this.size, 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                }
            }

            // ===== بتلات الوردة =====
            class Petal {
                constructor(index, total) {
                    this.index = index;
                    const ratio = index / total;
                    if (ratio < 0.08) {
                        this.type = 'stem';
                        this.size = rand(30, 55);
                        this.angle = rand(-0.4, 0.4);
                        this.x = W / 2 + rand(-40, 40);
                        this.y = H / 2 + 80 + rand(20, 90);
                        this.color1 = '#0a4a0a';
                        this.color2 = '#2a8a2a';
                        this.curve = 0.5;
                        this.phase = rand(0, Math.PI * 2);
                    } else if (ratio < 0.38) {
                        this.type = 'outer';
                        const layer = Math.floor((ratio - 0.08) / 0.3 * 5);
                        this.layer = layer;
                        const angleOffset = index * 0.9 + layer * 1.4;
                        this.angle = angleOffset;
                        this.size = rand(48, 78) - layer * 5;
                        this.dist = 65 + layer * 16 + rand(-10, 10);
                        this.curve = rand(0.5, 0.95);
                        this.rot = rand(-0.25, 0.25);
                        const col = choose(roseGradients);
                        this.color1 = col[0];
                        this.color2 = col[1];
                        this.phase = rand(0, 10);
                    } else if (ratio < 0.68) {
                        this.type = 'mid';
                        const layer = Math.floor((ratio - 0.38) / 0.3 * 4);
                        this.layer = layer + 5;
                        const angleOffset = index * 0.6 + layer * 1.0;
                        this.angle = angleOffset;
                        this.size = rand(28, 48) - layer * 3;
                        this.dist = 28 + layer * 14 + rand(-6, 6);
                        this.curve = rand(0.4, 0.85);
                        this.rot = rand(-0.15, 0.25);
                        const col = choose(roseGradients.slice(1));
                        this.color1 = col[0];
                        this.color2 = col[1];
                        this.phase = rand(0, 10);
                    } else {
                        this.type = 'center';
                        const layer = Math.floor((ratio - 0.68) / 0.32 * 6);
                        this.layer = layer + 9;
                        const angleOffset = index * 0.35 + layer * 0.7;
                        this.angle = angleOffset;
                        this.size = rand(9, 24) - layer * 1.8;
                        this.dist = 7 + layer * 7 + rand(-4, 4);
                        this.curve = rand(0.3, 0.65);
                        this.rot = rand(-0.35, 0.35);
                        const col = choose([
                            ['#2f0008', '#6d0018'],
                            ['#3d000a', '#8a0020'],
                            ['#1f0005', '#4a0010']
                        ]);
                        this.color1 = col[0];
                        this.color2 = col[1];
                        this.phase = rand(0, 10);
                    }
                    this.startX = rand(0, W);
                    this.startY = rand(0, H);
                    this.tx = this.x;
                    this.ty = this.y;
                    this.vx = rand(-0.5, 0.5);
                    this.vy = rand(-0.5, 0.5);
                    this.alive = true;
                    this.scale = 0;
                }

                getTarget(centerX, centerY, time) {
                    const t = this.index / 3000;
                    if (this.type === 'stem') {
                        const stemY = centerY + 75 + (t - 0.08) / 0.08 * 200;
                        const curveX = Math.sin((t - 0.08) / 0.08 * Math.PI * 0.7) * 45;
                        this.tx = centerX + curveX + this.angle * 25;
                        this.ty = Math.min(stemY, centerY + 230);
                        return;
                    }
                    const angle = this.angle + time * 0.00015;
                    const radius = this.dist + Math.sin(time * 0.003 + this.phase) * 3;
                    const xOff = Math.cos(angle) * radius;
                    const yOff = Math.sin(angle) * radius * 0.55;
                    this.tx = centerX + xOff;
                    this.ty = centerY + yOff - 25;
                }

                update(time) {
                    const dx = this.tx - this.x;
                    const dy = this.ty - this.y;
                    // سرعة استجابة أسرع للحركة الطبيعية
                    const ease = 0.065 + (time > 10000 ? 0.08 : 0);
                    this.vx = this.vx * 0.7 + dx * ease * 0.3;
                    this.vy = this.vy * 0.7 + dy * ease * 0.3;
                    this.x += this.vx + Math.sin(time * 0.003 + this.index) * 0.12;
                    this.y += this.vy + Math.cos(time * 0.0027 + this.index * 0.7) * 0.12;
                    // تدرج الظهور
                    if (time < 800) this.scale = Math.min(1, time / 800);
                    else this.scale = 1;
                }

                draw(time, isHeart) {
                    if (!this.alive || this.scale < 0.02) return;
                    if (this.type === 'stem') {
                        ctx.save();
                        ctx.globalAlpha = 0.9 * this.scale;
                        ctx.shadowBlur = 12;
                        ctx.shadowColor = 'rgba(0,100,30,0.2)';
                        ctx.strokeStyle = this.color1;
                        ctx.lineWidth = 7;
                        ctx.beginPath();
                        ctx.moveTo(this.x, this.y);
                        ctx.lineTo(this.x + 14, this.y + 45);
                        ctx.stroke();
                        drawLeaf(this.x + 7, this.y + 28, -0.6, 20, '#2a7a2a', '#0d3d0d', time);
                        drawLeaf(this.x - 5, this.y + 40, 0.8, 17, '#2a7a2a', '#0d3d0d', time);
                        ctx.restore();
                        return;
                    }
                    const rot = this.rot + Math.sin(time * 0.003 + this.phase) * 0.04;
                    const sz = this.size * this.scale * (1 + Math.sin(time * 0.004 + this.phase) * 0.03);
                    let alpha = this.scale;
                    if (time > 11000 && time < 13000) alpha = this.scale * (1 - (time - 11000) / 2000 * 0.3);
                    if (time > 13000) alpha = this.scale * (0.5 + 0.5 * Math.sin(time * 0.008 + this.index) * 0.5 + 0.5);
                    ctx.globalAlpha = alpha;

                    const col1 = isHeart ? `hsl(${180 + this.index % 40}, 85%, 65%)` : this.color1;
                    const col2 = isHeart ? `hsl(${190 + this.index % 30}, 95%, 75%)` : this.color2;
                    drawPetal(this.x, this.y, this.angle + rot, sz, col1, col2, this.curve || 0.6, rot * 0.4, time);
                }
            }

            // ===== جزيئات متوهجة للقلب والانتقال =====
            class GlowParticle {
                constructor() {
                    this.reset();
                }
                reset() {
                    this.x = rand(0, W);
                    this.y = rand(0, H);
                    this.size = rand(1.5, 4.5);
                    this.speedX = rand(-0.6, 0.6);
                    this.speedY = rand(-0.6, 0.6);
                    this.life = rand(0.5, 1);
                    this.phase = rand(0, 10);
                    this.hue = rand(280, 360);
                }
                update(centerX, centerY, time) {
                    const dx = centerX - this.x;
                    const dy = centerY - this.y;
                    const dist = Math.sqrt(dx * dx + dy * dy);
                    if (dist > 5) {
                        this.x += dx * 0.02 + this.speedX * 0.3;
                        this.y += dy * 0.02 + this.speedY * 0.3;
                    }
                    this.x += Math.sin(time * 0.005 + this.phase) * 0.3;
                    this.y += Math.cos(time * 0.0045 + this.phase * 1.2) * 0.3;
                    if (this.x < -30 || this.x > W + 30 || this.y < -30 || this.y > H + 30) this.reset();
                }
                draw(ctx, color, time) {
                    const alpha = 0.5 + 0.5 * (0.5 + 0.5 * Math.sin(time * 0.008 + this.phase));
                    ctx.save();
                    ctx.globalAlpha = alpha * 0.6;
                    ctx.shadowBlur = 35;
                    ctx.shadowColor = color;
                    ctx.fillStyle = color;
                    ctx.beginPath();
                    ctx.arc(this.x, this.y, this.size * (0.5 + 0.5 * Math.sin(time * 0.006 + this.phase)), 0, Math.PI * 2);
                    ctx.fill();
                    ctx.restore();
                }
            }

            // ===== بناء المشهد =====
            const PETAL_COUNT = 850;
            let petals = [];
            let glowParticles = [];
            let stars = [];
            let nebula = [];
            let heartMode = false;
            let animId = null;
            let running = false;
            let startTime = 0;
            let centerX = W / 2;
            let centerY = H / 2 - 30;

            function buildScene() {
                petals = [];
                for (let i = 0; i < PETAL_COUNT; i++) {
                    petals.push(new Petal(i, PETAL_COUNT));
                }
                glowParticles = [];
                for (let i = 0; i < 180; i++) {
                    const gp = new GlowParticle();
                    gp.x = rand(0, W);
                    gp.y = rand(0, H);
                    glowParticles.push(gp);
                }
                stars = [];
                for (let i = 0; i < 350; i++) {
                    stars.push(new Star());
                }
                nebula = [];
                for (let i = 0; i < 60; i++) {
                    nebula.push(new NebulaParticle());
                }
            }

            function resetPositions() {
                petals.forEach(p => {
                    p.x = rand(0, W);
                    p.y = rand(0, H);
                    p.vx = rand(-0.8, 0.8);
                    p.vy = rand(-0.8, 0.8);
                    p.alive = true;
                    p.scale = 0;
                });
                glowParticles.forEach(g => g.reset());
                heartMode = false;
            }

            // ===== بدء التجربة =====
            function startExperience() {
                if (animId) cancelAnimationFrame(animId);
                buildScene();
                resetPositions();
                centerX = W / 2;
                centerY = H / 2 - 25;
                startTime = performance.now();
                running = true;
                heartMode = false;
                animate(startTime);
            }

            // ===== حلقة الرسم =====
            function animate(now) {
                if (!running) return;
                const elapsed = now - startTime;

                centerX = W / 2 + Math.sin(elapsed * 0.0005) * 5;
                centerY = H / 2 - 25 + Math.sin(elapsed * 0.0006 + 1) * 4;

                // مسح الخلفية بشفافية للحفاظ على التوهج
                ctx.clearRect(0, 0, W, H);
                ctx.fillStyle = 'rgba(5,3,10,0.15)';
                ctx.fillRect(0, 0, W, H);

                // سحب غبار كوني
                nebula.forEach(n => { n.update();
                    n.draw(); });

                // نجوم متلألئة
                stars.forEach(s => { s.update(elapsed);
                    s.draw(); });

                // توهج مركزي متحرك
                const pulse = 1 + Math.sin(elapsed * 0.005) * 0.08;
                const glowSize = 400 * pulse;
                const grad = ctx.createRadialGradient(centerX, centerY - 10, 10, centerX, centerY - 10, glowSize);
                grad.addColorStop(0, `rgba(200,30,80,${0.06 + 0.03 * Math.sin(elapsed * 0.003)})`);
                grad.addColorStop(0.4, `rgba(120,0,60,${0.04 + 0.02 * Math.sin(elapsed * 0.004 + 1)})`);
                grad.addColorStop(0.7, `rgba(40,0,80,${0.03})`);
                grad.addColorStop(1, 'rgba(0,0,0,0)');
                ctx.fillStyle = grad;
                ctx.fillRect(0, 0, W, H);

                // تحديث أهداف البتلات
                petals.forEach(p => p.getTarget(centerX, centerY, elapsed));

                // تحول إلى قلب بعد 10 ثوانٍ (أسرع)
                if (elapsed > 10000 && !heartMode) {
                    heartMode = true;
                }

                // رسم البتلات
                petals.forEach(p => {
                    p.update(elapsed);
                    p.draw(elapsed, heartMode);
                });

                // جزيئات متوهجة
                const heartColor = `hsl(${330 + Math.sin(elapsed * 0.006) * 25}, 90%, 65%)`;
                glowParticles.forEach(g => {
                    if (heartMode) {
                        const cx = centerX + Math.sin(elapsed * 0.005 + g.phase) * 40;
                        const cy = centerY - 20 + Math.cos(elapsed * 0.0045 + g.phase * 1.3) * 30;
                        g.update(cx, cy, elapsed);
                    } else {
                        g.update(centerX, centerY - 10, elapsed);
                    }
                    g.draw(ctx, heartMode ? heartColor : '#ff5a8a', elapsed);
                });

                // نبض القلب - خطوط ضوئية
                if (heartMode) {
                    const beat = 1 + Math.sin(elapsed * 0.012) * 0.06;
                    ctx.save();
                    for (let i = 0; i < 30; i++) {
                        const ang = i / 30 * Math.PI * 2 + elapsed * 0.0008;
                        const r = 130 + 35 * Math.sin(elapsed * 0.007 + i * 0.5);
                        const x = centerX + Math.cos(ang) * r * beat;
                        const y = centerY - 10 + Math.sin(ang) * r * 0.65 * beat;
                        const alpha = 0.08 + 0.07 * Math.sin(elapsed * 0.01 + i);
                        ctx.shadowBlur = 50;
                        ctx.shadowColor = `rgba(255,80,150,${alpha * 0.5})`;
                        ctx.fillStyle = `rgba(255,100,180,${alpha})`;
                        ctx.beginPath();
                        ctx.arc(x, y, 3 + 2 * Math.sin(elapsed * 0.012 + i), 0, Math.PI * 2);
                        ctx.fill();
                    }
                    ctx.restore();

                    // توهج قلب مركزي
                    const heartGlow = ctx.createRadialGradient(centerX, centerY - 10, 10, centerX, centerY - 10, 250);
                    heartGlow.addColorStop(0, `rgba(255,50,100,${0.08 + 0.04 * Math.sin(elapsed * 0.005)})`);
                    heartGlow.addColorStop(0.5, `rgba(200,20,80,${0.05})`);
                    heartGlow.addColorStop(1, 'rgba(0,0,0,0)');
                    ctx.fillStyle = heartGlow;
                    ctx.fillRect(0, 0, W, H);
                }

                animId = requestAnimationFrame(animate);
            }

            // ===== أزرار =====
            document.getElementById('startBtn').addEventListener('click', startExperience);
            document.getElementById('replayBtn').addEventListener('click', startExperience);

            window.addEventListener('load', () => {
                setTimeout(startExperience, 500);
            });

            window.addEventListener('resize', () => {
                resize();
            });

        })();
    </script>
</body>
</html>