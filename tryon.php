<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Virtual Try-On</title>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<?php
session_start();
require 'includes/db.php';

if (!isset($_GET['id'])) { header("Location: index.php"); exit(); }

$id      = mysqli_real_escape_string($conn, $_GET['id']);
$result  = mysqli_query($conn, "SELECT * FROM product WHERE P_id='$id'");
$product = mysqli_fetch_assoc($result);
if (!$product) { header("Location: index.php"); exit(); }

$bagSrc = !empty($product['TryOnImage']) ? $product['TryOnImage'] : $product['Thumbnail'];
?>

<style>
* { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: "Segoe UI", sans-serif;
    background: linear-gradient(135deg, #fdfdfd, #ececec);
    user-select: none;
    overflow: hidden;
}

.tryon-wrapper { display: flex; height: 100vh; }

/* ── LEFT: model stage ── */
.model-area {
    position: relative;
    width: 70%;
    display: flex;
    justify-content: center;
    align-items: center;
    background: radial-gradient(circle at center, #f8f8f8, #e2e2e2);
    overflow: hidden;
}

#model {
    height: 540px;
    opacity: 0.95;
    transform-origin: center bottom;
    transition: transform 0.25s ease;
    pointer-events: none;
}

/* Bag canvas — no white bg, floats over model */
#bag-canvas {
    position: absolute;
    top: 220px;
    left: 50%;
    transform: translateX(-50%);
    width: 190px;
    cursor: grab;
    z-index: 5;
    filter: drop-shadow(0 20px 35px rgba(0,0,0,0.28));
}
#bag-canvas:active { cursor: grabbing; }

/* close */
.close-btn {
    position: absolute;
    top: 15px; left: 15px;
    font-size: 20px;
    cursor: pointer;
    z-index: 10;
    background: rgba(255,255,255,0.75);
    border-radius: 50%;
    width: 36px; height: 36px;
    display: flex; align-items: center; justify-content: center;
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
    transition: background 0.2s;
}
.close-btn:hover { background: #fff; }

/* ── RIGHT: controls ── */
.controls {
    width: 30%;
    padding: 36px 32px;
    background: rgba(255,255,255,0.92);
    backdrop-filter: blur(12px);
    box-shadow: -8px 0 28px rgba(0,0,0,0.06);
    display: flex;
    flex-direction: column;
    gap: 26px;
    overflow-y: auto;
}

.controls h2 {
    font-size: 20px; font-weight: 600;
    color: #1a1a1a; letter-spacing: 0.01em;
}

.ctrl-group { display: flex; flex-direction: column; gap: 10px; }

.ctrl-label {
    font-size: 11px; font-weight: 600;
    letter-spacing: 0.1em; text-transform: uppercase; color: #888;
}

/* Model type toggle */
.toggle { display: flex; gap: 8px; }
.toggle button {
    flex: 1; padding: 10px;
    border-radius: 8px; border: 1.5px solid #ddd;
    background: #f5f5f5; color: #555;
    font-size: 13px; font-weight: 500;
    cursor: pointer; transition: all 0.2s;
}
.toggle button.active { background: #1a1a1a; color: #fff; border-color: #1a1a1a; }

/* Slider row */
.slider-row { display: flex; align-items: center; gap: 10px; }
.slider-row input[type=range] {
    flex: 1; accent-color: #1a1a1a; height: 4px; cursor: pointer;
}
.slider-val {
    min-width: 52px; text-align: right;
    font-size: 13px; font-weight: 600; color: #1a1a1a;
}

.hint { font-size: 11px; color: #bbb; }

/* Zoom buttons */
.zoom-btns { display: flex; gap: 8px; }
.zoom-btns button {
    flex: 1; padding: 10px;
    border: none; border-radius: 8px;
    background: #1a1a1a; color: #fff;
    font-size: 20px; font-weight: 300;
    cursor: pointer; transition: background 0.2s;
}
.zoom-btns button:hover { background: #333; }
</style>
</head>
<body>

<div class="close-btn" onclick="window.history.back()">✖</div>

<div class="tryon-wrapper">

    <!-- ── LEFT ── -->
    <div class="model-area" id="modelArea">
        <img src="image/model_tryon.png" id="model" draggable="false">

        <!-- Canvas renders bag with background fully removed -->
        <canvas id="bag-canvas"></canvas>

        <!-- Hidden source image for pixel processing -->
        <img id="bag-src-img"
             src="image/<?php echo htmlspecialchars($bagSrc); ?>"
             crossorigin="anonymous"
             style="display:none;"
             draggable="false">
    </div>

    <!-- ── RIGHT ── -->
    <div class="controls">
        <h2>Virtual Try-On</h2>

        <!-- Model Type -->
        <div class="ctrl-group">
            <span class="ctrl-label">Model Type</span>
            <div class="toggle">
                <button id="femaleBtn" class="active">Female</button>
                <button id="maleBtn">Male</button>
            </div>
        </div>

        <!-- Model Height (feet) -->
        <div class="ctrl-group">
            <span class="ctrl-label">Model Height</span>
            <div class="slider-row">
                <input type="range" id="height-range" min="4.5" max="6.5" step="0.1" value="5.5">
                <span class="slider-val" id="height-val">5.5 ft</span>
            </div>
        </div>

        <!-- Model Weight (kg → scales model width) -->
        <div class="ctrl-group">
            <span class="ctrl-label">Model Weight</span>
            <div class="slider-row">
                <input type="range" id="weight-range" min="40" max="120" step="1" value="60">
                <span class="slider-val" id="weight-val">60 kg</span>
            </div>
        </div>

        <!-- Zoom Bag -->
        <div class="ctrl-group">
            <span class="ctrl-label">Zoom Bag</span>
            <div class="zoom-btns">
                <button id="zoom-in">+</button>
                <button id="zoom-out">−</button>
            </div>
        </div>

    </div>
</div>

<script>
/* ══════════════════════════════════════════════════
   STATE
══════════════════════════════════════════════════ */
const MIN_BAG_ZOOM = 0.4, MAX_BAG_ZOOM = 3.5;
const BASE_MODEL_H  = 540;   // px at modelSize = 5
const SIZE_STEP_H   = 30;    // px added per size unit above 5

let modelScaleY = 1;   // from height slider (feet)
let bagZoom    = 1;

let canvasDisplayW = 190;
let canvasDisplayH = 0;

/* ══════════════════════════════════════════════════
   FULL BACKGROUND REMOVAL (flood-fill from corners)
   Uses a combination of corner-seeded flood fill
   + global near-white/light-grey fallback so it
   works on white, off-white and light grey bgs.
══════════════════════════════════════════════════ */
const bagSrcImg = document.getElementById('bag-src-img');
const canvas    = document.getElementById('bag-canvas');
const ctx       = canvas.getContext('2d');

function removeBackground(data, w, h) {
    /* ── 1. Global pass: wipe near-white & very-light pixels ── */
    for (let i = 0; i < data.length; i += 4) {
        const r = data[i], g = data[i+1], b = data[i+2];
        /* near-white: all channels > 220 AND low saturation */
        if (r > 220 && g > 220 && b > 220) {
            data[i+3] = 0;
        }
        /* light grey / off-white: within ±15 of each other AND > 200 */
        else {
            const mn = Math.min(r,g,b), mx = Math.max(r,g,b);
            if (mn > 200 && (mx - mn) < 20) data[i+3] = 0;
        }
    }

    /* ── 2. Flood-fill from all 4 corners to catch remaining bg ── */
    const visited  = new Uint8Array(w * h);
    const queue    = [];
    const TOLERANCE = 35;

    /* Seed pixels: 4 corners + midpoints of each edge */
    const seeds = [
        [0,0],[w-1,0],[0,h-1],[w-1,h-1],
        [Math.floor(w/2),0],[Math.floor(w/2),h-1],
        [0,Math.floor(h/2)],[w-1,Math.floor(h/2)]
    ];

    function idx(x,y){ return (y*w + x)*4; }

    seeds.forEach(([sx,sy]) => {
        const si = idx(sx,sy);
        if (data[si+3] === 0) return; /* already transparent */
        queue.push([sx,sy]);
    });

    const seedColor = []; /* capture seed colors for comparison */
    seeds.forEach(([sx,sy]) => {
        const si = idx(sx,sy);
        seedColor.push([data[si], data[si+1], data[si+2]]);
    });

    while (queue.length) {
        const [x,y] = queue.pop();
        if (x < 0 || x >= w || y < 0 || y >= h) continue;
        const pi = y*w + x;
        if (visited[pi]) continue;
        visited[pi] = 1;

        const di = pi*4;
        if (data[di+3] === 0) continue; /* already transparent */

        /* Check if pixel is "close" to ANY seed color */
        const r = data[di], g = data[di+1], b = data[di+2];
        let match = false;
        for (const [sr,sg,sb] of seedColor) {
            if (Math.abs(r-sr)+Math.abs(g-sg)+Math.abs(b-sb) < TOLERANCE*3) {
                match = true; break;
            }
        }
        if (!match) continue;

        data[di+3] = 0; /* erase */
        queue.push([x-1,y],[x+1,y],[x,y-1],[x,y+1]);
    }
}

function renderBagToCanvas() {
    if (!bagSrcImg.complete || bagSrcImg.naturalWidth === 0) return;

    const nw = bagSrcImg.naturalWidth;
    const nh = bagSrcImg.naturalHeight;

    canvas.width  = nw;
    canvas.height = nh;

    ctx.clearRect(0,0,nw,nh);
    ctx.drawImage(bagSrcImg, 0, 0, nw, nh);

    const imgData = ctx.getImageData(0,0,nw,nh);
    removeBackground(imgData.data, nw, nh);
    ctx.putImageData(imgData, 0, 0);

    updateCanvasDisplaySize();
}

function updateCanvasDisplaySize() {
    const nw = bagSrcImg.naturalWidth  || 1;
    const nh = bagSrcImg.naturalHeight || 1;
    canvasDisplayW = 190 * bagZoom;
    canvasDisplayH = canvasDisplayW * (nh / nw);
    canvas.style.width  = canvasDisplayW + 'px';
    canvas.style.height = canvasDisplayH + 'px';
}

bagSrcImg.onload = renderBagToCanvas;
if (bagSrcImg.complete) renderBagToCanvas();

/* ══════════════════════════════════════════════════
   MODEL TOGGLE
══════════════════════════════════════════════════ */
$("#femaleBtn").click(function(){
    $("#model").attr("src","image/model_tryon.png");
    $(".toggle button").removeClass("active"); $(this).addClass("active");
});
$("#maleBtn").click(function(){
    $("#model").attr("src","image/male_tryon.png");
    $(".toggle button").removeClass("active"); $(this).addClass("active");
});

/* ══════════════════════════════════════════════════
   MODEL HEIGHT  (feet → scaleY)
   4.5 ft → 0.80   |   6.5 ft → 1.35
══════════════════════════════════════════════════ */


$("#height-range").on("input", function(){
    const ft = parseFloat($(this).val());
    $("#height-val").text(ft.toFixed(1) + " ft");
    modelScaleY = 0.85 + ((ft - 4.5) / 2.0) * 0.33;
    applyModelTransform();
});

/* ══════════════════════════════════════════════════
   MODEL WEIGHT  (kg → scaleX / body width)
   40 kg → 0.75  |  80 kg → 1.0  |  120 kg → 1.45
══════════════════════════════════════════════════ */
let modelScaleX = 1;

function applyModelTransform() {
    $("#model").css("transform",
        "scale(" + modelScaleX + ", " + modelScaleY + ")"
    );
}

$("#weight-range").on("input", function(){
    const kg = parseInt($(this).val());
    $("#weight-val").text(kg + " kg");
    /* linear map: 40kg → 0.75, 120kg → 1.45 */
    modelScaleX = 0.50 + ((kg - 40) / 80) * 1.70;
    applyModelTransform();
});

/* ══════════════════════════════════════════════════
   ZOOM BAG
══════════════════════════════════════════════════ */
$("#zoom-in").click(function(){
    bagZoom = Math.min(MAX_BAG_ZOOM, +(bagZoom+0.1).toFixed(2));
    updateCanvasDisplaySize();
});
$("#zoom-out").click(function(){
    bagZoom = Math.max(MIN_BAG_ZOOM, +(bagZoom-0.1).toFixed(2));
    updateCanvasDisplaySize();
});

/* ══════════════════════════════════════════════════
   DRAG BAG (pointer events)
══════════════════════════════════════════════════ */
let dragging = false, offX = 0, offY = 0;

canvas.addEventListener('pointerdown', function(e){
    e.preventDefault();
    dragging = true;
    canvas.setPointerCapture(e.pointerId);

    /* Convert from transform-centred to absolute left/top on first drag */
    const area    = document.getElementById('modelArea').getBoundingClientRect();
    const canRect = canvas.getBoundingClientRect();
    canvas.style.transform = 'none';
    canvas.style.left = (canRect.left - area.left) + 'px';
    canvas.style.top  = (canRect.top  - area.top)  + 'px';

    offX = e.clientX - area.left - parseFloat(canvas.style.left);
    offY = e.clientY - area.top  - parseFloat(canvas.style.top);
    canvas.style.cursor = 'grabbing';
});

canvas.addEventListener('pointermove', function(e){
    if (!dragging) return;
    e.preventDefault();
    const area = document.getElementById('modelArea').getBoundingClientRect();
    let x = e.clientX - area.left - offX;
    let y = e.clientY - area.top  - offY;
    x = Math.max(0, Math.min(area.width  - canvasDisplayW, x));
    y = Math.max(0, Math.min(area.height - canvasDisplayH, y));
    canvas.style.left = x + 'px';
    canvas.style.top  = y + 'px';
});

canvas.addEventListener('pointerup',     function(){ dragging=false; canvas.style.cursor='grab'; });
canvas.addEventListener('pointercancel', function(){ dragging=false; canvas.style.cursor='grab'; });
</script>
</body>
</html>