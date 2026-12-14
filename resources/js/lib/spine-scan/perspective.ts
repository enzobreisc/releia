export type Point = { x: number; y: number };

/** Corners in order: top-left, top-right, bottom-right, bottom-left, clockwise on screen. */
export type Quad = [Point, Point, Point, Point];

export type PixelGrid = {
    width: number;
    height: number;
    data: Uint8ClampedArray<ArrayBuffer>;
};

type Homography = [
    number,
    number,
    number,
    number,
    number,
    number,
    number,
    number,
    number,
];

const CHANNELS = 4;
const SOLVER_EPSILON = 1e-12;

export function rectangleQuad(width: number, height: number): Quad {
    return [
        { x: 0, y: 0 },
        { x: width, y: 0 },
        { x: width, y: height },
        { x: 0, y: height },
    ];
}

function solveLinearSystem(matrix: number[][], vector: number[]): number[] {
    const size = vector.length;
    const rows = matrix.map((row, index) => [...row, vector[index]]);

    for (let column = 0; column < size; column += 1) {
        let pivot = column;

        for (let row = column + 1; row < size; row += 1) {
            if (Math.abs(rows[row][column]) > Math.abs(rows[pivot][column])) {
                pivot = row;
            }
        }

        [rows[column], rows[pivot]] = [rows[pivot], rows[column]];

        for (let row = column + 1; row < size; row += 1) {
            const factor = rows[row][column] / rows[column][column];

            for (let index = column; index <= size; index += 1) {
                rows[row][index] -= factor * rows[column][index];
            }
        }
    }

    const solution = Array.from({ length: size }, () => 0);

    for (let row = size - 1; row >= 0; row -= 1) {
        let sum = rows[row][size];

        for (let index = row + 1; index < size; index += 1) {
            sum -= rows[row][index] * solution[index];
        }

        solution[row] =
            Math.abs(rows[row][row]) < SOLVER_EPSILON
                ? 0
                : sum / rows[row][row];
    }

    return solution;
}

/** The projective transform that sends each corner of `from` to the matching corner of `to`. */
export function homography(from: Quad, to: Quad): Homography {
    const matrix: number[][] = [];
    const vector: number[] = [];

    from.forEach((source, index) => {
        const target = to[index];

        matrix.push([
            source.x,
            source.y,
            1,
            0,
            0,
            0,
            -target.x * source.x,
            -target.x * source.y,
        ]);
        vector.push(target.x);
        matrix.push([
            0,
            0,
            0,
            source.x,
            source.y,
            1,
            -target.y * source.x,
            -target.y * source.y,
        ]);
        vector.push(target.y);
    });

    const [a, b, c, d, e, f, g, h] = solveLinearSystem(matrix, vector);

    return [a, b, c, d, e, f, g, h, 1];
}

export function projectPoint(transform: Homography, point: Point): Point {
    const [a, b, c, d, e, f, g, h, i] = transform;
    const weight = g * point.x + h * point.y + i;

    return {
        x: (a * point.x + b * point.y + c) / weight,
        y: (d * point.x + e * point.y + f) / weight,
    };
}

function sampleChannel(
    grid: PixelGrid,
    x: number,
    y: number,
    channel: number,
): number {
    const left = Math.min(grid.width - 1, Math.max(0, Math.floor(x)));
    const top = Math.min(grid.height - 1, Math.max(0, Math.floor(y)));
    const right = Math.min(grid.width - 1, left + 1);
    const bottom = Math.min(grid.height - 1, top + 1);
    const fx = Math.min(1, Math.max(0, x - left));
    const fy = Math.min(1, Math.max(0, y - top));
    const at = (column: number, row: number) =>
        grid.data[(row * grid.width + column) * CHANNELS + channel];
    const upper = at(left, top) * (1 - fx) + at(right, top) * fx;
    const lower = at(left, bottom) * (1 - fx) + at(right, bottom) * fx;

    return upper * (1 - fy) + lower * fy;
}

/**
 * Resamples the quadrilateral of `source` onto a width x height rectangle, so the
 * spine the quad frames comes out flat. Each output pixel is traced back into the
 * source (inverse mapping) and read with bilinear interpolation.
 */
export function warpToRect(
    source: PixelGrid,
    quad: Quad,
    width: number,
    height: number,
): PixelGrid {
    const toSource = homography(rectangleQuad(width, height), quad);
    const data = new Uint8ClampedArray(width * height * CHANNELS);

    for (let row = 0; row < height; row += 1) {
        for (let column = 0; column < width; column += 1) {
            const point = projectPoint(toSource, {
                x: column + 0.5,
                y: row + 0.5,
            });
            const offset = (row * width + column) * CHANNELS;

            for (let channel = 0; channel < CHANNELS; channel += 1) {
                data[offset + channel] = sampleChannel(
                    source,
                    point.x - 0.5,
                    point.y - 0.5,
                    channel,
                );
            }
        }
    }

    return { width, height, data };
}

function signedArea(quad: Quad): number {
    return (
        quad.reduce((sum, corner, index) => {
            const next = quad[(index + 1) % quad.length];

            return sum + corner.x * next.y - next.x * corner.y;
        }, 0) / 2
    );
}

function crossAt(quad: Quad, index: number): number {
    const corner = quad[index];
    const next = quad[(index + 1) % quad.length];
    const afterNext = quad[(index + 2) % quad.length];

    return (
        (next.x - corner.x) * (afterNext.y - next.y) -
        (next.y - corner.y) * (afterNext.x - next.x)
    );
}

export function isConvexClockwise(quad: Quad): boolean {
    const crosses = quad.map((_, index) => crossAt(quad, index));

    return crosses.every((cross) => cross > 0) && signedArea(quad) > 0;
}

export function quadArea(quad: Quad): number {
    return Math.abs(signedArea(quad));
}

export function longestEdgeBetween(
    quad: Quad,
    from: number,
    to: number,
): number {
    const start = quad[from];
    const end = quad[to];

    return Math.hypot(end.x - start.x, end.y - start.y);
}

/** Turns a photo 90 degrees clockwise: a point at (x, y) in a photo `height` tall lands at (height - y, x). */
export function rotateQuarterTurn(point: Point, photoHeight: number): Point {
    return { x: photoHeight - point.y, y: point.x };
}

export function rotateQuad(quad: Quad, photoHeight: number): Quad {
    return [
        rotateQuarterTurn(quad[0], photoHeight),
        rotateQuarterTurn(quad[1], photoHeight),
        rotateQuarterTurn(quad[2], photoHeight),
        rotateQuarterTurn(quad[3], photoHeight),
    ];
}
