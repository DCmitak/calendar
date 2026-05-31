(() => {
  const canvas = document.getElementById("snow-canvas");
  if (!canvas) return;

  /* Force overlay */
  canvas.style.position = "fixed";
  canvas.style.inset = "0";
  canvas.style.width = "100vw";
  canvas.style.height = "100vh";
  canvas.style.pointerEvents = "none";
  canvas.style.zIndex = "2147483647";
  canvas.style.opacity = "0.30"; // visible on 32"
  canvas.style.display = "block";

  const ctx = canvas.getContext("2d", { alpha: true });

  let w = 0, h = 0;
  let flakes = [];
  let lastTime = performance.now();

  // === Raspberry Pi tuned ===
  const FLAKES = 90;          // increase to 90 if still smooth
  const SPEED_MIN = 20;       // px/sec
  const SPEED_MAX = 55;
  const WIND = 12;            // px/sec
  const DPR = 1;              // VERY IMPORTANT for Pi

  function rand(min, max) {
    return min + Math.random() * (max - min);
  }

  function resize() {
    w = window.innerWidth;
    h = window.innerHeight;
    canvas.width = w * DPR;
    canvas.height = h * DPR;
    ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
  }

  // Load PNG snowflake
  const flakeImg = new Image();
  flakeImg.src = "img/snowflake.png";

  flakeImg.onload = () => init();

  function makeFlake(spawnTop = true) {
    const size = rand(14, 34); // BIG flakes for 32"
    return {
      x: rand(0, w),
      y: spawnTop ? rand(-h * 0.2, 0) : rand(0, h),
      size,
      vy: rand(SPEED_MIN, SPEED_MAX),
      vx: rand(-WIND, WIND),
      rot: rand(0, Math.PI * 2),
      rotSpeed: rand(-0.6, 0.6),
      wobble: rand(0, Math.PI * 2),
      wobbleSpeed: rand(0.6, 2.0),
      wobbleAmp: rand(6, 18),
      op: rand(0.35, 0.75)
    };
  }

  function init() {
    flakes = Array.from({ length: FLAKES }, () => makeFlake(false));
  }

  function animate(now) {
    if (window.__SNOW_OFF) {
      ctx.clearRect(0, 0, w, h);
      requestAnimationFrame(animate);
      return;
    }

    const dt = Math.min((now - lastTime) / 1000, 0.05);
    lastTime = now;

    ctx.clearRect(0, 0, w, h);

    for (let i = 0; i < flakes.length; i++) {
      const f = flakes[i];

      f.wobble += f.wobbleSpeed * dt;
      f.x += f.vx * dt + Math.sin(f.wobble) * f.wobbleAmp * dt;
      f.y += f.vy * dt;
      f.rot += f.rotSpeed * dt;

      ctx.globalAlpha = f.op;
      ctx.save();
      ctx.translate(f.x, f.y);
      ctx.rotate(f.rot);
      ctx.drawImage(flakeImg, -f.size / 2, -f.size / 2, f.size, f.size);
      ctx.restore();

      if (f.y > h + 50 || f.x < -80 || f.x > w + 80) {
        flakes[i] = makeFlake(true);
        flakes[i].y = -40;
      }
    }

    ctx.globalAlpha = 1;
    requestAnimationFrame(animate);
  }

  window.addEventListener("resize", () => {
    resize();
    init();
  });

  resize();
  requestAnimationFrame(animate);
})();
