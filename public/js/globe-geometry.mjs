export function validCoordinate(point) {
    return Array.isArray(point) && point.length >= 2 && point[0] != null && point[1] != null &&
        Number.isFinite(Number(point[0])) && Number.isFinite(Number(point[1])) && Math.abs(Number(point[0])) <= 90 && Math.abs(Number(point[1])) <= 180;
}

export function unitPosition([latitude, longitude]) {
    const lat = latitude * Math.PI / 180, lon = longitude * Math.PI / 180;
    return [Math.cos(lat) * Math.cos(lon), Math.sin(lat), -Math.cos(lat) * Math.sin(lon)];
}

export function interpolateRoute(points, progress) {
    const valid = points.filter(validCoordinate);
    if (!valid.length) return null;
    if (valid.length === 1) return valid[0].map(Number);
    const units = valid.map(unitPosition);
    const lengths = units.slice(1).map((point, index) => Math.acos(Math.max(-1, Math.min(1, point.reduce((sum, n, axis) => sum + n * units[index][axis], 0)))));
    const total = lengths.reduce((sum, value) => sum + value, 0);
    if (total < 1e-8) return valid[0].map(Number);
    let distance = Math.max(0, Math.min(1, progress)) * total;
    let segment = 0;
    while (segment < lengths.length - 1 && distance > lengths[segment]) distance -= lengths[segment++];
    const angle = lengths[segment], t = angle < 1e-8 ? 0 : distance / angle;
    const a = units[segment], b = units[segment + 1];
    let p;
    if (Math.abs(Math.sin(angle)) < 1e-6) {
        // An exact antipodal pair has no unique shortest path; choose a stable perpendicular.
        const axis = Math.abs(a[1]) < .9 ? [0, 1, 0] : [1, 0, 0];
        const dot = axis.reduce((sum, value, i) => sum + value * a[i], 0);
        const perpendicular = axis.map((value, i) => value - dot * a[i]);
        const norm = Math.hypot(...perpendicular);
        p = a.map((value, i) => value * Math.cos(Math.PI * t) + perpendicular[i] / norm * Math.sin(Math.PI * t));
    } else {
        p = a.map((value, i) => (value * Math.sin((1 - t) * angle) + b[i] * Math.sin(t * angle)) / Math.sin(angle));
    }
    const norm = Math.hypot(...p);
    return [Math.asin(Math.max(-1, Math.min(1, p[1] / norm))) * 180 / Math.PI, Math.atan2(-p[2], p[0]) * 180 / Math.PI];
}

export function nearestProgress(route, coordinate) {
    if (!validCoordinate(coordinate)) return 0;
    const target = unitPosition(coordinate);
    let best = Infinity, progress = 0;
    for (let index = 0; index <= 100; index++) {
        const sample = interpolateRoute(route, index / 100);
        if (!sample) return 0;
        const distance = unitPosition(sample).reduce((sum, n, axis) => sum + (n - target[axis]) ** 2, 0);
        if (distance < best) { best = distance; progress = index / 100; }
    }
    return progress;
}
