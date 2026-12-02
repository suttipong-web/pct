import {
    HOLD_DURATION_MS,
    POSE_SMOOTHING_FRAMES,
    STEPS,
    SUCCESS_DISPLAY_MS,
    averageLandmarks,
    evaluatePose,
    heldLongEnough,
} from './exercise-logic.js';

const $ = (id) => document.getElementById(id);
const video = $('camera');
const canvas = $('overlay');
const context = canvas.getContext('2d');
let step = 0;
let camera = null;
let landmarker = null;
let animation = null;
let holdState = { elapsed: 0, lastMatchedAt: null, gapSince: null };
let poseHistory = [];
let worldPoseHistory = [];
let stepAdvancing = false;
let stepTransitionTimer = null;
let lastFrameAt = null;
let lastVideoTime = -1;
let generation = 0;
let manualCount = 0;
let autoCount = 0;
let loadingCamera = false;
let saving = false;
let saved = false;
let requestId = null;
const completedSteps = [];
const stepLabels = ['ประสานมือ', 'ยกมือ', 'ซ้าย', 'ขวา', 'วางแขน'];
const poseDescriptions = [
    'ประสานมือด้านหน้าลำตัว',
    'ยกมือขึ้นด้านหน้าในระยะที่สบาย',
    'เคลื่อนมือไปทางซ้าย',
    'เคลื่อนมือไปทางขวา',
    'ปล่อยแขนลงแนบลำตัว',
];
const holdInstruction = `เมื่อระบบตรวจพบตำแหน่ง ให้ค้างไว้ ${HOLD_DURATION_MS / 1000} วินาที`;
const armPaths = [
    'M10 15l3 5 3 2 3-2 3-5',
    'M10 15l3 2 3-1 3 1 3-2',
    'M10 15l3 3 5 1 4-2',
    'M10 15l4 2 5 1 3-3',
    'M10 15l-1 7m13-7 1 7',
];

const timeline = $('step-timeline');
STEPS.forEach((_, index) => {
    const node = document.createElement('li');
    node.className = 'timeline-step';
    node.innerHTML = `<span class="timeline-icon"><svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="7" r="3"/><path d="M16 11v12M12 12l-2 3m10-3 2 3M13 25l-1 3m7-3 1 3M12 12h8" /><path d="${armPaths[index]}"/></svg><span class="timeline-check" aria-hidden="true">✓</span></span><span class="timeline-name"></span><span class="timeline-detail"></span>`;
    node.querySelector('.timeline-name').textContent = stepLabels[index];
    timeline.append(node);
});

function renderTimeline() {
    [...timeline.children].forEach((node, index) => {
        const source = completedSteps[index];
        const current = index === step;
        node.classList.toggle('is-complete', Boolean(source));
        node.classList.toggle('is-current', current);
        node.querySelector('.timeline-detail').textContent = source === 'manual' ? 'ยืนยันเอง' : source === 'camera' ? 'กล้องตรวจ' : current ? 'กำลังทำ' : `ขั้น ${index + 1}`;
        node.setAttribute('aria-label', `ขั้น ${index + 1} ${STEPS[index].title}: ${node.querySelector('.timeline-detail').textContent}`);
        if (current) node.setAttribute('aria-current', 'step');
        else node.removeAttribute('aria-current');
    });
}

function setCameraStatus(message, state = 'neutral') {
    $('camera-status').textContent = message;
    $('camera-status').classList.toggle('is-near', state === 'near');
    $('camera-status').classList.toggle('is-passed', state === 'passed');
}

function updateControls() {
    const selected = Boolean($('demo-patient').value);
    const finished = step >= STEPS.length;
    $('demo-patient').disabled = step > 0 || Boolean(camera) || loadingCamera || saving;
    $('start-camera').hidden = Boolean(camera) || finished;
    $('start-camera').disabled = !selected || loadingCamera || saving;
    $('manual-next').hidden = finished;
    $('manual-next').disabled = !selected || loadingCamera || stepAdvancing;
    $('restart').hidden = !finished || !saved;
}

async function saveRound() {
    if (saving || saved || step !== STEPS.length) return;
    saving = true;
    $('retry-save').hidden = true;
    $('save-status').textContent = 'กำลังบันทึกผลทดสอบ...';
    updateControls();
    try {
        if (!requestId) {
            const bytes = new Uint8Array(16);
            crypto.getRandomValues(bytes);
            requestId = [...bytes].map((byte) => byte.toString(16).padStart(2, '0')).join('');
        }
        const response = await fetch(window.demoRoundUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ patient_id: $('demo-patient').value, request_id: requestId, steps: completedSteps }),
        });
        if (!response.ok) throw new Error(`Save failed: HTTP ${response.status}`);
        const result = await response.json();
        if (result.saved !== true) throw new Error('The server did not confirm the save.');
        saved = true;
        $('save-status').textContent = 'บันทึกผลทดสอบ 1 รอบแล้ว รายงานจะอัปเดตอัตโนมัติ';
        $('patient-report').href = `${window.demoReportUrl}/${encodeURIComponent($('demo-patient').value)}`;
        $('patient-report').hidden = false;
    } catch (error) {
        console.error('Demo round save failed:', error);
        $('save-status').textContent = 'บันทึกไม่สำเร็จ กรุณาตรวจสอบการเชื่อมต่อแล้วลองบันทึกอีกครั้ง อย่าเพิ่งปิดหน้านี้';
        $('retry-save').hidden = false;
    } finally {
        saving = false;
        updateControls();
    }
}

function updateStep() {
    const finished = step >= STEPS.length;
    $('step-counter').textContent = finished ? 'สาธิตครบแล้ว' : `ขั้น ${step + 1} / ${STEPS.length}`;
    renderTimeline();
    $('step-index').textContent = finished ? '✓' : String(step + 1).padStart(2, '0');
    $('step-title').textContent = finished ? 'สาธิตครบทุกขั้น' : STEPS[step].title;
    $('pose-example').dataset.step = finished ? 'rest' : STEPS[step].id;
    $('pose-caption').textContent = finished ? 'ตัวอย่างท่าจบชุด' : poseDescriptions[step];
    $('pose-title').textContent = `ภาพตัวอย่างท่า${finished ? 'จบชุด' : STEPS[step].title}`;
    $('step-instruction').textContent = finished
        ? `กล้องช่วยตรวจ ${autoCount} ขั้น · ยืนยันเอง ${manualCount} ขั้น ผลนี้ไม่ใช่การประเมินทางการแพทย์`
        : STEPS[step].instruction;
    $('step-mode').textContent = finished ? 'สรุปการสาธิต' : STEPS[step].mode;
    $('repeat-guidance').hidden = !finished;
    $('feedback').textContent = finished ? 'พักได้ตามต้องการ หากมีอาการผิดปกติให้หยุดและติดต่อทีมรักษา' : (
        camera ? holdInstruction : 'เริ่มกล้อง หรือเลือกยืนยันขั้นด้วยตนเอง'
    );
    holdState = { elapsed: 0, lastMatchedAt: null, gapSince: null };
    poseHistory = [];
    worldPoseHistory = [];
    if (camera) setCameraStatus(finished ? 'จบการสาธิตแล้ว' : 'เตรียมทำขั้นถัดไป');
    updateControls();
}

function advance(source) {
    if (step >= STEPS.length || stepAdvancing || !$('demo-patient').value) return;
    if (source === 'camera') autoCount++; else manualCount++;
    completedSteps[step] = source;
    step++;
    updateStep();
    if (step >= STEPS.length) {
        stopCamera('จบการสาธิตแล้ว · กล้องหยุดทำงาน');
        void saveRound();
    }
}

function stopCamera(message = 'หยุดกล้องแล้ว') {
    generation++;
    if (stepTransitionTimer !== null) clearTimeout(stepTransitionTimer);
    stepTransitionTimer = null;
    stepAdvancing = false;
    if (animation !== null) cancelAnimationFrame(animation);
    animation = null;
    if (camera) camera.getTracks().forEach((track) => track.stop());
    camera = null;
    video.srcObject = null;
    if (landmarker) landmarker.close();
    landmarker = null;
    context.clearRect(0, 0, canvas.width, canvas.height);
    holdState = { elapsed: 0, lastMatchedAt: null, gapSince: null };
    poseHistory = [];
    worldPoseHistory = [];
    lastFrameAt = null;
    lastVideoTime = -1;
    $('placeholder').hidden = false;
    $('camera-stage').style.aspectRatio = '4 / 3';
    $('camera-label').hidden = true;
    $('start-camera').innerHTML = '<span>◎</span> เปิดกล้อง';
    $('stop-camera').hidden = true;
    setCameraStatus(message);
    updateControls();
}

function draw(landmarks, result, visualState) {
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const w = canvas.width;
    const h = canvas.height;
    context.clearRect(0, 0, w, h);
    if (!result.visible) return;
    context.lineWidth = Math.max(3, w / 150);
    context.strokeStyle = visualState === 'passed' ? '#8df4b0' : visualState === 'near' ? '#ffc66e' : '#78ead0';
    context.fillStyle = '#fff';
    for (const [a, b] of [[11, 12], [11, 13], [13, 15], [12, 14], [14, 16]]) {
        context.beginPath();
        context.moveTo(landmarks[a].x * w, landmarks[a].y * h);
        context.lineTo(landmarks[b].x * w, landmarks[b].y * h);
        context.stroke();
    }
    for (const index of [11, 12, 13, 14, 15, 16]) {
        context.beginPath();
        context.arc(landmarks[index].x * w, landmarks[index].y * h, Math.max(4, w / 100), 0, Math.PI * 2);
        context.fill();
    }
    if (['hands', 'left', 'right'].includes(STEPS[step]?.id)) {
        const { target } = result;
        context.beginPath();
        context.strokeStyle = visualState === 'passed' ? '#8df4b0' : '#ffbd82';
        context.setLineDash([8, 6]);
        context.arc(target.x * w, target.y * h, target.radius * w, 0, Math.PI * 2);
        context.stroke();
        context.setLineDash([]);
    }
}

function processFrame(now) {
    if (!camera || !landmarker || stepAdvancing) return;
    try {
        if (video.readyState >= 2 && video.currentTime !== lastVideoTime) {
            if (lastFrameAt !== null && now - lastFrameAt > 500) {
                holdState = { elapsed: 0, lastMatchedAt: null, gapSince: null };
                poseHistory = [];
                worldPoseHistory = [];
            }
            lastFrameAt = now;
            lastVideoTime = video.currentTime;
            const result = landmarker.detectForVideo(video, now);
            const landmarks = result.landmarks[0];
            if (landmarks) {
                poseHistory.push(landmarks);
                if (poseHistory.length > POSE_SMOOTHING_FRAMES) poseHistory.shift();
                const currentWorldLandmarks = result.worldLandmarks?.[0];
                if (currentWorldLandmarks) {
                    worldPoseHistory.push(currentWorldLandmarks);
                    if (worldPoseHistory.length > POSE_SMOOTHING_FRAMES) worldPoseHistory.shift();
                } else {
                    worldPoseHistory = [];
                }
            } else {
                poseHistory = [];
                worldPoseHistory = [];
            }
            const smoothedLandmarks = averageLandmarks(poseHistory);
            const worldLandmarks = averageLandmarks(worldPoseHistory);
            const evaluation = evaluatePose(smoothedLandmarks, STEPS[step]?.id, worldLandmarks);
            const hold = heldLongEnough(evaluation.visible && evaluation.matched, holdState, now);
            holdState = hold.state;
            const visualState = hold.complete ? 'passed' : evaluation.near || hold.holding ? 'near' : 'neutral';
            draw(smoothedLandmarks, evaluation, visualState);

            if (hold.complete) {
                stepAdvancing = true;
                setCameraStatus('✓ ผ่านขั้นแล้ว กำลังไปขั้นถัดไป', 'passed');
                updateControls();
                stepTransitionTimer = setTimeout(() => {
                    stepTransitionTimer = null;
                    if (!camera || !stepAdvancing) return;
                    stepAdvancing = false;
                    advance('camera');
                    if (camera) animation = requestAnimationFrame(processFrame);
                }, SUCCESS_DISPLAY_MS);
            } else if (evaluation.visible && evaluation.matched) {
                setCameraStatus(`ค้างท่านี้ต่ออีก ${hold.remainingSeconds} วินาที`, 'near');
            } else if (hold.holding) {
                const reminder = hold.remainingSeconds > 0
                    ? `ค้างท่าเดิมต่ออีก ${hold.remainingSeconds} วินาที`
                    : 'รอระบบตรวจท่าซ้ำอีกครั้ง';
                setCameraStatus(
                    `ภาพแกว่งชั่วคราว ${reminder}`,
                    'near'
                );
            } else if (evaluation.visible && evaluation.near) {
                setCameraStatus('ใกล้เป้าหมายแล้ว ค่อย ๆ ปรับท่าเล็กน้อย', 'near');
            } else if (evaluation.visible) {
                setCameraStatus(STEPS[step].id === 'lift'
                    ? 'ค่อย ๆ ยกแขนตามคำแนะนำ'
                    : STEPS[step].id === 'rest' ? 'ค่อย ๆ วางแขนลงแนบลำตัว' : 'ค่อย ๆ ขยับมือไปตามวงเป้าหมาย');
            } else {
                setCameraStatus('มองไม่ชัด กรุณาให้กล้องเห็นไหล่ ศอก มือ และสะโพกทั้งสองข้าง');
            }
        } else if (lastFrameAt !== null && now - lastFrameAt > 500) {
            holdState = { elapsed: 0, lastMatchedAt: null, gapSince: null };
            poseHistory = [];
            worldPoseHistory = [];
            context.clearRect(0, 0, canvas.width, canvas.height);
            setCameraStatus('ภาพกล้องหยุดชั่วคราว รอภาพกลับมาก่อนเริ่มนับใหม่');
        }
        if (camera && !stepAdvancing) animation = requestAnimationFrame(processFrame);
    } catch (error) {
        console.error('Pose detection failed:', error);
        stopCamera('ตรวจจับไม่สำเร็จ กรุณาลองเปิดกล้องใหม่ หรือยืนยันขั้นเอง');
    }
}

async function startCamera() {
    if (!$('demo-patient').value || loadingCamera || step >= STEPS.length) return;
    if (!navigator.mediaDevices?.getUserMedia || !window.isSecureContext) {
        setCameraStatus('กล้องต้องใช้ HTTPS หรือ localhost และเบราว์เซอร์ที่รองรับ');
        return;
    }
    const request = ++generation;
    poseHistory = [];
    worldPoseHistory = [];
    holdState = { elapsed: 0, lastMatchedAt: null, gapSince: null };
    loadingCamera = true;
    updateControls();
    $('start-camera').textContent = 'กำลังเตรียมกล้อง...';
    setCameraStatus('กำลังโหลดระบบตรวจจับและขออนุญาตใช้กล้อง');
    try {
        const { FilesetResolver, PoseLandmarker } = await import('@mediapipe/tasks-vision');
        const vision = await FilesetResolver.forVisionTasks(`${window.demoAssetRoot}/vision/wasm`);
        const model = await PoseLandmarker.createFromOptions(vision, {
            baseOptions: { modelAssetPath: `${window.demoAssetRoot}/vision/pose_landmarker_lite.task`, delegate: 'CPU' },
            runningMode: 'VIDEO',
            numPoses: 1,
        });
        if (request !== generation) { model.close(); return; }
        landmarker = model;
        const stream = await navigator.mediaDevices.getUserMedia({ audio: false, video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } } });
        if (request !== generation) { stream.getTracks().forEach((track) => track.stop()); return; }
        camera = stream;
        video.srcObject = camera;
        await video.play();
        if (request !== generation) return;
        $('camera-stage').style.aspectRatio = `${video.videoWidth} / ${video.videoHeight}`;
        camera.getVideoTracks()[0].addEventListener('ended', () => stopCamera('กล้องหยุดทำงาน กรุณาเปิดกล้องใหม่'));
        $('placeholder').hidden = true;
        $('camera-label').hidden = false;
        $('stop-camera').hidden = false;
        $('feedback').textContent = holdInstruction;
        animation = requestAnimationFrame(processFrame);
    } catch (error) {
        if (request !== generation) return;
        console.error('Camera setup failed:', error);
        stopCamera(error.name === 'NotAllowedError'
            ? 'ไม่ได้รับอนุญาตใช้กล้อง กรุณาอนุญาตในเบราว์เซอร์ หรือยืนยันขั้นเอง'
            : 'เปิดกล้องหรือโหลดโมเดลไม่สำเร็จ ตรวจสอบอุปกรณ์และการตั้งค่า หรือยืนยันขั้นเอง');
    } finally {
        loadingCamera = false;
        updateControls();
    }
}

$('demo-patient').addEventListener('change', updateControls);
$('start-camera').addEventListener('click', startCamera);
$('stop-camera').addEventListener('click', () => stopCamera());
$('manual-next').addEventListener('click', () => advance('manual'));
$('retry-save').addEventListener('click', () => void saveRound());
$('restart').addEventListener('click', () => {
    if (!saved) return;
    stopCamera();
    step = 0;
    manualCount = 0;
    autoCount = 0;
    completedSteps.length = 0;
    saved = false;
    requestId = null;
    $('save-status').textContent = '';
    $('patient-report').hidden = true;
    $('retry-save').hidden = true;
    updateStep();
});
window.addEventListener('pagehide', () => stopCamera());
updateStep();
