(() => {
    'use strict';
    const rad = Math.PI / 180;
    const clamp = value => Math.max(0, Math.min(1, Number(value) || 0));
    const vector = ([lat, lon]) => [Math.cos(lat * rad) * Math.cos(lon * rad), Math.sin(lat * rad), -Math.cos(lat * rad) * Math.sin(lon * rad)];
    function plan(points, mode) {
        const route = (points || []).filter(p => Array.isArray(p) && p[0] != null && p[1] != null && Number.isFinite(+p[0]) && Number.isFinite(+p[1]) && Math.abs(+p[0]) <= 90 && Math.abs(+p[1]) <= 180).map(p => [+p[0], +p[1]]);
        const units = route.map(vector);
        const lengths = units.slice(1).map((v, i) => Math.acos(Math.max(-1, Math.min(1, v.reduce((sum, n, axis) => sum + n * units[i][axis], 0)))));
        const angle = lengths.reduce((sum, n) => sum + n, 0);
        const speedKmh = {AIR:780, SEA:32, LAND:65}[mode] || 0;
        // One shared illustrative clock: 120 real-world seconds per display second.
        const duration = speedKmh && angle > 1e-9 ? Math.max(120000, angle * 6371 / speedKmh * 3600000 / 120) : Infinity;
        return {route, units, lengths, angle, distanceKm:angle * 6371, speedKmh, duration};
    }
    function sample(journey, progress) {
        if (!journey.route.length) return null;
        if (journey.route.length < 2 || journey.angle < 1e-9) return [...journey.route[0]];
        let distance = clamp(progress) * journey.angle, segment = 0;
        while (segment < journey.lengths.length - 1 && distance > journey.lengths[segment]) distance -= journey.lengths[segment++];
        const a = journey.units[segment], b = journey.units[segment + 1], angle = journey.lengths[segment];
        const t = angle < 1e-9 ? 0 : distance / angle;
        let point;
        if (Math.abs(Math.sin(angle)) < 1e-7) {
            const axis = Math.abs(a[1]) < .9 ? [0, 1, 0] : [1, 0, 0];
            const dot = axis.reduce((sum, n, i) => sum + n * a[i], 0);
            const perpendicular = axis.map((n, i) => n - dot * a[i]);
            const norm = Math.hypot(...perpendicular);
            point = a.map((n, i) => n * Math.cos(Math.PI * t) + perpendicular[i] / norm * Math.sin(Math.PI * t));
        } else point = a.map((n, i) => (n * Math.sin((1 - t) * angle) + b[i] * Math.sin(t * angle)) / Math.sin(angle));
        return [Math.asin(Math.max(-1, Math.min(1, point[1] / Math.hypot(...point)))) / rad, Math.atan2(-point[2], point[0]) / rad];
    }
    function position(journey, progress) {
        const latLng = sample(journey, progress);
        if (!latLng) return null;
        const before = sample(journey, Math.max(0, progress - .0001)), after = sample(journey, Math.min(1, progress + .0001));
        const dLon = (after[1] - before[1]) * rad;
        const y = Math.sin(dLon) * Math.cos(after[0] * rad);
        const x = Math.cos(before[0] * rad) * Math.sin(after[0] * rad) - Math.sin(before[0] * rad) * Math.cos(after[0] * rad) * Math.cos(dLon);
        return {latLng, heading:(Math.atan2(y, x) / rad + 360) % 360};
    }
    function advance(progress, elapsed, journey) {
        return clamp(progress + Math.max(0, Math.min(100, elapsed)) / journey.duration);
    }
    globalThis.CargoMotion = {plan, sample, position, advance};
})();
