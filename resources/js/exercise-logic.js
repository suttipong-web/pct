export const STEPS = [
    { id: 'hands', title: 'ประสานมือ', instruction: 'ค่อย ๆ นำมือมาอยู่ใกล้กันด้านหน้าลำตัว', mode: 'กล้องช่วยตรวจตำแหน่งมือ' },
    { id: 'lift', title: 'ยกมือประมาณ 40 องศา', instruction: 'ค่อย ๆ ยกมือที่ประสานไปด้านหน้าในระยะที่สบาย ตามคำแนะนำของผู้รักษา', mode: 'กล้องประมาณมุม · ไม่ใช่ค่าทางคลินิก' },
    { id: 'left', title: 'หมุนไปทางซ้าย', instruction: 'เคลื่อนมือช้า ๆ ไปตามเป้าหมายด้านซ้ายของจอ', mode: 'กล้องช่วยตรวจตำแหน่งมือ' },
    { id: 'right', title: 'หมุนไปทางขวา', instruction: 'เคลื่อนมือช้า ๆ ไปตามเป้าหมายด้านขวาของจอ', mode: 'กล้องช่วยตรวจตำแหน่งมือ' },
    { id: 'rest', title: 'ปล่อยแขนแนบลำตัว', instruction: 'ค่อย ๆ วางมือและปล่อยแขนลงแนบลำตัว', mode: 'กล้องช่วยตรวจตำแหน่งแขน' },
];

export const HOLD_DURATION_MS = 2000;
export const MATCH_GRACE_MS = 250;
export const POSE_SMOOTHING_FRAMES = 3;
export const SUCCESS_DISPLAY_MS = 1000;

const REQUIRED = [11, 12, 13, 14, 15, 16];
const VISIBILITY = 0.6;

function angleAtShoulder(shoulder, elbow, hip) {
    const arm = ['x', 'y', 'z'].map((axis) => elbow[axis] - shoulder[axis]);
    const torso = ['x', 'y', 'z'].map((axis) => hip[axis] - shoulder[axis]);
    const length = Math.hypot(...arm) * Math.hypot(...torso);
    if (length < 0.0001) return null;
    const cosine = arm.reduce((sum, value, index) => sum + value * torso[index], 0) / length;
    return Math.acos(Math.max(-1, Math.min(1, cosine))) * 180 / Math.PI;
}

export function averageLandmarks(frames) {
    const usableFrames = frames.filter(Array.isArray);
    if (usableFrames.length === 0) return null;

    return usableFrames[0].map((_, index) => {
        const point = {};
        for (const axis of ['x', 'y', 'z', 'visibility', 'presence']) {
            const values = usableFrames
                .map((frame) => frame[index]?.[axis])
                .filter(Number.isFinite);
            if (values.length > 0) {
                point[axis] = values.reduce((sum, value) => sum + value, 0) / values.length;
            }
        }
        return point;
    });
}

export function evaluatePose(landmarks, step, worldLandmarks) {
    const needsTorso = step === 'lift' || step === 'rest';
    const required = needsTorso ? [...REQUIRED, 23, 24] : REQUIRED;
    if (!landmarks || required.some((index) => {
        const point = landmarks[index];
        return !point || !Number.isFinite(point.x) || !Number.isFinite(point.y) || !Number.isFinite(point.visibility) || point.visibility < VISIBILITY;
    })) {
        return { visible: false, matched: false, near: false };
    }
    if (needsTorso && [11, 12, 13, 14, 23, 24].some((index) =>
        !worldLandmarks?.[index] || ['x', 'y', 'z'].some((axis) => !Number.isFinite(worldLandmarks[index][axis]))
    )) return { visible: false, matched: false, near: false };

    const [leftShoulder, rightShoulder, leftWrist, rightWrist] = [landmarks[11], landmarks[12], landmarks[15], landmarks[16]];
    const width = Math.hypot(leftShoulder.x - rightShoulder.x, leftShoulder.y - rightShoulder.y);
    if (width < 0.08) return { visible: false, matched: false, near: false };

    const center = { x: (leftShoulder.x + rightShoulder.x) / 2, y: (leftShoulder.y + rightShoulder.y) / 2 };
    const hands = { x: (leftWrist.x + rightWrist.x) / 2, y: (leftWrist.y + rightWrist.y) / 2 };
    const handDistance = Math.hypot(leftWrist.x - rightWrist.x, leftWrist.y - rightWrist.y);
    const together = handDistance <= width * 0.55;
    // The preview is mirrored, so screen-left corresponds to increasing camera x.
    const offset = step === 'left' ? 0.65 : step === 'right' ? -0.65 : 0;
    const target = { x: center.x + width * offset, y: hands.y, radius: width * 0.38 };
    let matched = ['hands', 'left', 'right'].includes(step) && together && Math.abs(hands.x - target.x) <= target.radius;
    let near = ['hands', 'left', 'right'].includes(step)
        && handDistance <= width * 0.75
        && Math.abs(hands.x - target.x) <= target.radius * 1.35;
    if (needsTorso) {
        const angles = [[11, 13, 23], [12, 14, 24]].map(([shoulder, elbow, hip]) =>
            angleAtShoulder(worldLandmarks[shoulder], worldLandmarks[elbow], worldLandmarks[hip])
        );
        if (angles.some((angle) => angle === null)) return { visible: false, matched: false, near: false };
        if (step === 'lift') {
            matched = together && angles.every((angle) => angle >= 30 && angle <= 50);
            near = handDistance <= width * 0.75 && angles.every((angle) => angle >= 20 && angle <= 60);
        } else {
            matched = angles.every((angle) => angle <= 20)
                && landmarks[15].y > landmarks[13].y && landmarks[16].y > landmarks[14].y
                && Math.abs(landmarks[15].x - leftShoulder.x) < width * 0.5
                && Math.abs(landmarks[16].x - rightShoulder.x) < width * 0.5;
            near = angles.every((angle) => angle <= 30)
                && landmarks[15].y > landmarks[13].y && landmarks[16].y > landmarks[14].y
                && Math.abs(landmarks[15].x - leftShoulder.x) < width * 0.7
                && Math.abs(landmarks[16].x - rightShoulder.x) < width * 0.7;
        }
    }
    return { visible: true, matched, near: near || matched, target, together };
}

export function heldLongEnough(matched, previousState, now, duration = HOLD_DURATION_MS, grace = MATCH_GRACE_MS) {
    let state = previousState ?? { elapsed: 0, lastMatchedAt: null, gapSince: null };

    if (matched) {
        if (state.lastMatchedAt === null || (state.gapSince !== null && now - state.gapSince > grace)) {
            state = { elapsed: 0, lastMatchedAt: now, gapSince: null };
        } else if (state.gapSince !== null) {
            state = { ...state, lastMatchedAt: now, gapSince: null };
        } else {
            state = { ...state, elapsed: state.elapsed + Math.max(0, now - state.lastMatchedAt), lastMatchedAt: now };
        }
    } else if (state.lastMatchedAt !== null) {
        if (state.gapSince === null) {
            state = {
                ...state,
                elapsed: state.elapsed + Math.max(0, now - state.lastMatchedAt),
                lastMatchedAt: now,
                gapSince: now,
            };
        }
        if (now - state.gapSince > grace) {
            state = { elapsed: 0, lastMatchedAt: null, gapSince: null };
        }
    }

    const remaining = state.lastMatchedAt === null ? null : Math.max(0, duration - state.elapsed);
    return {
        state,
        complete: matched && remaining === 0,
        remainingSeconds: remaining === null ? null : Math.ceil(remaining / 1000),
        holding: state.lastMatchedAt !== null,
    };
}
