
// Lightweight Perlin noise (3D) so we don't need external libs
function createPerlin3(seed=1337){
  // seeded PRNG
  function xorshift32(s){return ()=> (s ^= s<<13, s ^= s>>>17, s ^= s<<5) >>> 0;}
  const rnd = xorshift32(seed>>>0 || 1);
  const p = new Uint8Array(512);
  const perm = new Uint8Array(256);
  for (let i=0;i<256;i++) perm[i]=i;
  for (let i=255;i>0;i--){ const j = rnd()% (i+1); const t=perm[i]; perm[i]=perm[j]; perm[j]=t; }
  for (let i=0;i<512;i++) p[i]=perm[i&255];

  function fade(t){ return t*t*t*(t*(t*6-15)+10); }
  function lerp(a,b,t){ return a + t*(b-a); }
  function grad(h, x,y,z){
    h &= 15;
    const u = h<8 ? x : y;
    const v = h<4 ? y : h===12||h===14 ? x : z;
    return ((h&1)?-u:u) + ((h&2)?-v:v);
  }
  return function noise(x,y,z){
    const X = Math.floor(x)&255, Y = Math.floor(y)&255, Z = Math.floor(z)&255;
    x -= Math.floor(x); y -= Math.floor(y); z -= Math.floor(z);
    const u=fade(x), v=fade(y), w=fade(z);

    const A = p[X]+Y,  AA = p[A]+Z,  AB = p[A+1]+Z;
    const B = p[X+1]+Y, BA = p[B]+Z, BB = p[B+1]+Z;

    const res = lerp(
      lerp(
        lerp(grad(p[AA], x  , y  , z  ), grad(p[BA], x-1, y  , z  ), u),
        lerp(grad(p[AB], x  , y-1, z  ), grad(p[BB], x-1, y-1, z  ), u),
      v),
      lerp(
        lerp(grad(p[AA+1], x  , y  , z-1), grad(p[BA+1], x-1, y  , z-1), u),
        lerp(grad(p[AB+1], x  , y-1, z-1), grad(p[BB+1], x-1, y-1, z-1), u),
      v),
    w);
    // Normalize to [-1,1]
    return res;
  }
}

(function(){
  const optsDefault = {
    colors: ["#43aac9","#2a7a9f","#00307a","#7ec8e3"],
    waveWidth: 35,
    blur: 15,
    speed: "fast",       // "slow" | "fast"
    waveOpacity: 0.4,
    seed: 2025
  };

  function isSafari(){
    if (typeof navigator === "undefined") return false;
    const ua = navigator.userAgent;
    return /Safari/.test(ua) && !/Chrome|CriOS|Android/.test(ua);
  }

  function getSpeed(s){ return s === "slow" ? 0.001 : 0.002; }
  function gradientOffset(t){
    const pan = 0.00007;
    return 0.5 + 0.5 * Math.sin(t * pan * 2 * Math.PI);
  }

  window.initWavyBackground = function(options={}){
    const opts = Object.assign({}, optsDefault, options);
    const noise = createPerlin3(opts.seed);

    // Create or reuse canvas
    let canvas = document.getElementById("wavy-canvas");
    if (!canvas){
      canvas = document.createElement("canvas");
      canvas.id = "wavy-canvas";
      document.body.prepend(canvas);
    }
    const ctx = canvas.getContext("2d");
    const dpr = Math.max(1, Math.min(2, window.devicePixelRatio || 1));

    // Safari blur like the Vue demo (others look good without)
    if (isSafari()) canvas.style.filter = `blur(${opts.blur}px)`;
    else canvas.style.filter = "";

    let w=0, h=0, t=0, rafId=null;
    const speed = getSpeed(opts.speed);
    const reducedMotion = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    function resize(){
      w = canvas.width  = Math.floor((window.innerWidth) * dpr);
      h = canvas.height = Math.floor((window.innerHeight) * dpr);
      canvas.style.width = window.innerWidth + "px";
      canvas.style.height= window.innerHeight + "px";
      ctx.setTransform(dpr,0,0,dpr,0,0); // scale drawing space to CSS pixels
    }
    resize(); window.addEventListener("resize", resize);

    function drawWave(n){
      t += speed;
      ctx.globalAlpha = opts.waveOpacity;
      for (let i=0; i<n; i++){
        ctx.beginPath();
        ctx.lineWidth = opts.waveWidth;
        ctx.strokeStyle = opts.colors[i % opts.colors.length];
        for (let x=0; x<w/dpr; x+=5){
          const y = noise(x/800, 0.3*i, t) * 100; // [-1..1] * amplitude
          if (x===0) ctx.moveTo(x, y + (h/dpr)*0.5);
          else ctx.lineTo(x, y + (h/dpr)*0.5);
        }
        ctx.stroke();
        ctx.closePath();
      }
      ctx.globalAlpha = 1;
    }

    function frame(time=0){
      // gradient background that slowly pans vertically, like your example
      const off = gradientOffset(time);
      const g = ctx.createLinearGradient(0, -(h/dpr)*off, 0, (h/dpr)*(1-off));
      g.addColorStop(0, "#43aac9");
      g.addColorStop(1, "#f9fafc");
      ctx.fillStyle = g;
      ctx.fillRect(0,0,w/dpr,h/dpr);

      drawWave(10);
      rafId = requestAnimationFrame(frame);
    }

    // One static frame for reduced motion; else animate
    if (reducedMotion){ frame(0); }
    else { rafId = requestAnimationFrame(frame); }

    // Cleanup helper if you ever need it
    return {
      destroy(){
        if (rafId) cancelAnimationFrame(rafId);
        window.removeEventListener("resize", resize);
        ctx.clearRect(0,0,w,h);
      }
    };
  };
})();
