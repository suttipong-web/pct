import test from 'node:test';
import assert from 'node:assert/strict';
import { POSE_SMOOTHING_FRAMES, averageLandmarks, evaluatePose, heldLongEnough } from '../../resources/js/exercise-logic.js';

function pose(x = 0.5) {
    const points = Array.from({ length: 33 }, () => ({ x: 0.5, y: 0.5, visibility: 1 }));
    points[11] = { x: 0.35, y: 0.3, visibility: 1 };
    points[12] = { x: 0.65, y: 0.3, visibility: 1 };
    points[15] = { x: x - 0.02, y: 0.65, visibility: 1 };
    points[16] = { x: x + 0.02, y: 0.65, visibility: 1 };
    return points;
}

test('requires visible arms and hands near each other', () => {
    assert.equal(evaluatePose(pose(), 'hands').matched, true);
    assert.equal(evaluatePose(pose(0.8), 'hands').matched, false);
    const separated = pose();
    separated[16].x = 0.9;
    assert.equal(evaluatePose(separated, 'hands').matched, false);
    separated[13].visibility = 0.2;
    assert.equal(evaluatePose(separated, 'hands').visible, false);
});

test('checks targets on the correct side of the mirrored preview', () => {
    assert.equal(evaluatePose(pose(0.695), 'left').matched, true);
    assert.equal(evaluatePose(pose(0.305), 'right').matched, true);
    assert.equal(evaluatePose(pose(0.5), 'left').matched, false);
    assert.equal(evaluatePose(pose(0.305), 'left').matched, false);
    const nearPose = evaluatePose(pose(0.63), 'hands');
    assert.equal(nearPose.matched, false);
    assert.equal(nearPose.near, true);
});

test('averages landmark coordinates across recent frames', () => {
    assert.equal(POSE_SMOOTHING_FRAMES, 2);
    const frames = [
        [{ x: 0.2, y: 0.4, visibility: 0.6 }],
        [{ x: 0.4, y: 0.6, visibility: 1 }],
    ];
    const averaged = averageLandmarks(frames)[0];
    assert.ok(Math.abs(averaged.x - 0.3) < 0.000001);
    assert.equal(averaged.y, 0.5);
    assert.equal(averaged.visibility, 0.8);
    assert.equal(averageLandmarks([]), null);
});

function worldPose(leftAngle, rightAngle = leftAngle) {
    const points = Array.from({ length: 33 }, () => ({ x: 0, y: 0, z: 0 }));
    for (const [shoulder, elbow, hip, angle] of [[11, 13, 23, leftAngle], [12, 14, 24, rightAngle]]) {
        const radians = angle * Math.PI / 180;
        points[shoulder] = { x: 0, y: 0, z: 0 };
        points[hip] = { x: 0, y: 1, z: 0 };
        points[elbow] = { x: 0, y: Math.cos(radians), z: -Math.sin(radians) };
    }
    return points;
}

test('estimates lift from both shoulders and hands, preferring 3D torso landmarks', () => {
    assert.equal(evaluatePose(pose(), 'lift', worldPose(40)).matched, true);
    assert.equal(evaluatePose(pose(), 'lift', worldPose(20)).matched, false);
    assert.equal(evaluatePose(pose(), 'lift', worldPose(25)).near, true);
    assert.equal(evaluatePose(pose(), 'lift', worldPose(70)).near, false);
    assert.equal(evaluatePose(pose(), 'lift', worldPose(40, 60)).matched, false);
    assert.equal(evaluatePose(pose(), 'lift').visible, true);
    const hidden = pose();
    hidden[23].visibility = 0.1;
    assert.equal(evaluatePose(hidden, 'lift', worldPose(40)).visible, true);
    const separated = pose();
    separated[16].x = 0.9;
    assert.equal(evaluatePose(separated, 'lift', worldPose(40)).matched, false);
});

test('allows seated lift tracking without visible hips and returns a visual target', () => {
    const lifted = pose();
    lifted[13] = { x: 0.298, y: 0.483, visibility: 1 };
    lifted[14] = { x: 0.702, y: 0.483, visibility: 1 };
    lifted[23].visibility = 0.1;
    lifted[24].visibility = 0.1;

    const result = evaluatePose(lifted, 'lift');
    assert.equal(result.visible, true);
    assert.equal(result.matched, true);
    assert.ok(result.target.y > 0.3);
    assert.equal(result.target.x, 0.5);
});

test('recognizes resting arms but rejects raised or folded arms', () => {
    const resting = pose();
    resting[13] = { x: 0.35, y: 0.5, visibility: 1 };
    resting[14] = { x: 0.65, y: 0.5, visibility: 1 };
    resting[15] = { x: 0.35, y: 0.7, visibility: 1 };
    resting[16] = { x: 0.65, y: 0.7, visibility: 1 };
    resting[23].visibility = 0.1;
    resting[24].visibility = 0.1;
    assert.equal(evaluatePose(resting, 'rest').matched, true);
    resting[15].y = 0.3;
    assert.equal(evaluatePose(resting, 'rest', worldPose(0)).matched, false);
});

test('allows brief tracking jitter without counting the gap toward the hold', () => {
    let result = heldLongEnough(true, null, 1000);
    assert.equal(result.remainingSeconds, 1.5);
    let state = result.state;
    result = heldLongEnough(true, state, 2000);
    assert.equal(result.remainingSeconds, 0.5);
    state = result.state;
    result = heldLongEnough(false, state, 2150);
    assert.equal(result.holding, true);
    assert.equal(result.complete, false);
    state = result.state;
    result = heldLongEnough(true, state, 2300);
    assert.equal(result.remainingSeconds, 0.5);
    state = result.state;
    result = heldLongEnough(true, state, 3150);
    assert.equal(result.complete, true);
    assert.equal(result.remainingSeconds, 0);
});

test('resets the hold after tracking is lost beyond the grace period', () => {
    let result = heldLongEnough(true, null, 1000);
    result = heldLongEnough(true, result.state, 2000);
    result = heldLongEnough(false, result.state, 2100);
    result = heldLongEnough(false, result.state, 2351);
    assert.equal(result.holding, false);
    result = heldLongEnough(true, result.state, 2400);
    assert.equal(result.remainingSeconds, 1.5);
    assert.equal(result.complete, false);
});

test('passes only after holding the pose for 1.5 seconds', () => {
    let result = heldLongEnough(true, null, 1000);
    result = heldLongEnough(true, result.state, 2499);
    assert.equal(result.complete, false);
    assert.equal(result.remainingSeconds, 0.5);
    result = heldLongEnough(true, result.state, 2500);
    assert.equal(result.complete, true);
    assert.equal(result.remainingSeconds, 0);
});
