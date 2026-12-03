export const STEPS = [
    { id: 'hands', title: 'ประสานมือ', instruction: 'ค่อย ๆ นำมือมาอยู่ใกล้กันด้านหน้าลำตัว', mode: 'กล้องช่วยตรวจตำแหน่งมือ' },
    { id: 'lift', title: 'ยกมือประมาณ 40 องศา', instruction: 'ค่อย ๆ ยกมือที่ประสานไปด้านหน้าในระยะที่สบาย ตามคำแนะนำของผู้รักษา', mode: 'กล้องประมาณมุม · ไม่ใช่ค่าทางคลินิก' },
    { id: 'left', title: 'หมุนไปทางซ้าย', instruction: 'เคลื่อนมือช้า ๆ ไปตามเป้าหมายด้านซ้ายของจอ', mode: 'กล้องช่วยตรวจตำแหน่งมือ' },
    { id: 'right', title: 'หมุนไปทางขวา', instruction: 'เคลื่อนมือช้า ๆ ไปตามเป้าหมายด้านขวาของจอ', mode: 'กล้องช่วยตรวจตำแหน่งมือ' },
    { id: 'rest', title: 'ปล่อยแขนแนบลำตัว', instruction: 'ค่อย ๆ วางมือและปล่อยแขนลงแนบลำตัว', mode: 'กล้องช่วยตรวจตำแหน่งแขน' },
];

export const HOLD_DURATION_MS = 1500;
export const MATCH_GRACE_MS = 250;
export const POSE_SMOOTHING_FRAMES = 2;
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

function projectedArmAngle(shoulder, elbow, torsoEnd) {
    const arm = [elbow.x - shoulder.x, elbow.y - shoulder.y];
    const torso = [torsoEnd.x - shoulder.x, torsoEnd.y - shoulder.y];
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
    if (!landmarks || REQUIRED.some((index) => {
        const point = landmarks[index];
        return !point || !Number.isFinite(point.x) || !Number.isFinite(point.y) || !Number.isFinite(point.visibility) || point.visibility < VISIBILITY;
    })) {
        return { visible: false, matched: false, near: false };
    }

    const [leftShoulder, rightShoulder, leftWrist, rightWrist] = [landmarks[11], landmarks[12], landmarks[15], landmarks[16]];
    const width = Math.hypot(leftShoulder.x - rightShoulder.x, leftShoulder.y - rightShoulder.y);
    if (width < 0.08) return { visible: false, matched: false, near: false };

    const center = { x: (leftShoulder.x + rightShoulder.x) / 2, y: (leftShoulder.y + rightShoulder.y) / 2 };
    const hands = { x: (leftWrist.x + rightWrist.x) / 2, y: (leftWrist.y + rightWrist.y) / 2 };
    const handDistance = Math.hypot(leftWrist.x - rightWrist.x, leftWrist.y - rightWrist.y);
    const together = handDistance <= width * 0.55;
    const hipPoints = [landmarks[23], landmarks[24]];
    const hipsVisible = hipPoints.every((point) => point
        && Number.isFinite(point.x) && Number.isFinite(point.y)
        && Number.isFinite(point.visibility) && point.visibility >= VISIBILITY);
    const hipCenter = hipsVisible
        ? { x: (hipPoints[0].x + hipPoints[1].x) / 2, y: (hipPoints[0].y + hipPoints[1].y) / 2 }
        : { x: center.x, y: center.y + width };
    // The preview is mirrored, so screen-left corresponds to increasing camera x.
    const offset = step === 'left' ? 0.65 : step === 'right' ? -0.65 : 0;
    const target = step === 'lift'
        ? {
            x: center.x,
            y: center.y + (hipCenter.y - center.y) * Math.cos(40 * Math.PI / 180),
            radius: width * 0.38,
        }
        : { x: center.x + width * offset, y: hands.y, radius: width * 0.38 };
    let matched = ['hands', 'left', 'right'].includes(step) && together && Math.abs(hands.x - target.x) <= target.radius;
    let near = ['hands', 'left', 'right'].includes(step)
        && handDistance <= width * 0.75
        && Math.abs(hands.x - target.x) <= target.radius * 1.35;
    if (step === 'lift') {
        const angles = [[11, 13, 23], [12, 14, 24]].map(([shoulderIndex, elbowIndex, hipIndex]) => {
            const shoulder = landmarks[shoulderIndex];
            const elbow = landmarks[elbowIndex];
            const worldShoulder = worldLandmarks?.[shoulderIndex];
            const worldElbow = worldLandmarks?.[elbowIndex];
            const worldHip = worldLandmarks?.[hipIndex];
            if ([worldShoulder, worldElbow, worldHip].every((point) =>
                point && ['x', 'y', 'z'].every((axis) => Number.isFinite(point[axis]))
            )) return angleAtShoulder(worldShoulder, worldElbow, worldHip);
            return projectedArmAngle(shoulder, elbow, hipCenter);
        });
        if (angles.some((angle) => angle === null)) return { visible: false, matched: false, near: false };
        matched = together && angles.every((angle) => angle >= 30 && angle <= 50);
        near = handDistance <= width * 0.75 && angles.every((angle) => angle >= 20 && angle <= 60);
    } else if (step === 'rest') {
        const elbowsBelowShoulders = landmarks[13].y > leftShoulder.y && landmarks[14].y > rightShoulder.y;
        const wristsBelowElbows = leftWrist.y > landmarks[13].y && rightWrist.y > landmarks[14].y;
        const closeToSides = Math.abs(leftWrist.x - leftShoulder.x) < width * 0.8
            && Math.abs(rightWrist.x - rightShoulder.x) < width * 0.8;
        const nearSides = Math.abs(leftWrist.x - leftShoulder.x) < width * 1.0
            && Math.abs(rightWrist.x - rightShoulder.x) < width * 1.0;
        matched = elbowsBelowShoulders && wristsBelowElbows && closeToSides;
        near = elbowsBelowShoulders && wristsBelowElbows && nearSides;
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
        remainingSeconds: remaining === null ? null : Math.ceil(remaining / 500) / 2,
        holding: state.lastMatchedAt !== null,
    };
}
