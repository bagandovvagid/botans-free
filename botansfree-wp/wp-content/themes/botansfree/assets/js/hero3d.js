/**
 * The logo on the first screen as a real 3D object (WebGL 2, no libraries).
 *
 * The folded ribbon is five plates cut along the outlines of the logo and laid
 * over each other the way the ribbon folds. The same folds are laid on the other
 * side of the stem, so the logo looks finished from the back as well. Bevels, the engraved line and the
 * soft shadows between the plates come from distance fields of those outlines.
 * What a bot works with circles around on two rings: a message, a payment
 * card, a calendar and the Telegram plane.
 *
 * The logo looks at the pointer; on phones and tablets it turns with the device. A tap spins it. Without WebGL 2 the flat picture stays in place.
 */
(() => {
	'use strict';

	const stage = document.querySelector('[data-hero-3d]');
	if (!stage) return;

	const root = document.documentElement;
	const visual = stage.closest('[data-tilt]') || stage;
	const canvas = stage.querySelector('canvas');
	const reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
	const TAU = Math.PI * 2;
	const clamp = (v, lo, hi) => Math.min(Math.max(v, lo), hi);

	/* ------------------------------------------------------------------
	 * Shapes, in the 512×512 space of the logo. A third value marks a point
	 * of a smooth curve; runs of such points are joined by a spline.
	 * z: height of the plate at x = 0 and its change per unit of x.
	 * axis + stops: the colour gradient. over: plates lying on top of it.
	 * ---------------------------------------------------------------- */
	const THICK = 17;
	const FLAT = 0.72; // how tightly the folds are pressed together
	const SHAPES = [
		{ // the stem, down to the inner side of the lower left curl
			pts: [[75, 92], [168, 92], [168, 420], [169, 430, 1], [178, 447, 1], [200, 455, 1], [160, 477], [122, 496, 1], [95, 495, 1], [72, 482, 1], [60, 464, 1], [64, 432, 1], [75, 405]],
			z: [0, 0], axis: [120, 110, 120, 495], stops: [[0, '#04d9bf'], [0.42, '#06f2e6'], [0.74, '#01a6f5'], [1, '#00c3ff']], over: [1, 2, 3], path: [385, -1],
		},
		{ // over the top
			pts: [[75, 166], [75, 92, 1], [83, 48, 1], [111, 16, 1], [150, 3, 1], [190, 9, 1], [216, 22], [394, 111], [425, 142], [428, 180], [395, 222], [318, 190], [198, 128], [168, 114, 1], [140, 107, 1], [108, 113, 1], [86, 134, 1]],
			z: [18, 0], axis: [80, 110, 398, 140], stops: [[0, '#90ffc8'], [0.3, '#3affdf'], [0.6, '#05e0ff'], [1, '#0170ff']], over: [2, 2, 2], path: [385, 1],
		},
		{ // the diagonal, the top plate
			pts: [[388, 104], [416, 127, 1], [440, 160, 1], [447, 194, 1], [439, 225, 1], [414, 256, 1], [386, 272], [195, 368], [168, 382], [130, 399, 1], [90, 418, 1], [66, 441, 1], [57, 466], [51, 448, 1], [50, 420, 1], [50, 368, 1], [56, 336, 1], [75, 308, 1], [104, 288, 1], [168, 257], [318, 189], [378, 162, 1], [398, 147, 1], [403, 130, 1], [398, 115, 1]],
			z: [29, 0.018], axis: [442, 160, 50, 425], stops: [[0, '#0a6cff'], [0.2, '#03b2ff'], [0.5, '#05f4ff'], [1, '#40ffe2']], over: [2, 2, 2], path: [700, 1],
		},
		{ // along the bottom
			pts: [[50, 424], [51, 448, 1], [64, 480, 1], [90, 503, 1], [120, 509, 1], [264, 507, 1], [336, 500, 1], [386, 480, 1], [428, 448, 1], [442, 432, 1], [444, 408, 1], [420, 386, 1], [386, 374], [360, 384], [316, 400], [243, 432], [200, 455], [160, 475], [122, 494, 1], [95, 493, 1], [72, 478, 1], [58, 456, 1]],
			z: [14, -0.028], axis: [60, 495, 432, 430], stops: [[0, '#04f4ff'], [0.35, '#02b4ff'], [0.65, '#0260ff'], [1, '#1030ff']], over: [4, 2, 4], path: [1180, 1],
		},
		{ // up the right side and under the diagonal
			pts: [[332, 243], [386, 272], [416, 288, 1], [441, 309, 1], [457, 336, 1], [463, 370, 1], [457, 406, 1], [443, 432, 1], [428, 448], [433, 433, 1], [430, 418, 1], [415, 403, 1], [390, 391, 1], [368, 381], [284, 336], [240, 312]],
			z: [13, 0.016], axis: [450, 410, 270, 310], stops: [[0, '#1a90ff'], [0.5, '#0283ff'], [0.78, '#0160ff'], [1, '#0238f0']], over: [2, 2, 2], path: [1558, 1],
		},
		// --- What circles around it -----------------------------------------
		{ // a message
			pts: [[110, 90, 1], [402, 90, 1], [452, 108, 1], [470, 158, 1], [470, 290, 1], [452, 340, 1], [402, 358, 1], [250, 358], [120, 450], [140, 358], [110, 358, 1], [60, 340, 1], [42, 290, 1], [42, 158, 1], [60, 108, 1]],
			z: [0, 0], axis: [60, 90, 440, 380], stops: [[0, '#6cc0ff'], [0.4, '#3d95ff'], [0.7, '#2a78ff'], [1, '#1f5cf0']], kind: 1,
		},
		{ // a payment card
			pts: [[80, 110, 1], [432, 110, 1], [474, 126, 1], [488, 166, 1], [488, 346, 1], [474, 386, 1], [432, 402, 1], [80, 402, 1], [38, 386, 1], [24, 346, 1], [24, 166, 1], [38, 126, 1]],
			z: [0, 0], axis: [24, 110, 488, 402], stops: [[0, '#8ff5cb'], [0.4, '#52e6d0'], [0.7, '#27c8e8'], [1, '#1aa6f5']], kind: 2,
		},
		{ // a calendar
			pts: [[120, 60, 1], [392, 60, 1], [438, 76, 1], [452, 120, 1], [452, 392, 1], [438, 436, 1], [392, 452, 1], [120, 452, 1], [74, 436, 1], [60, 392, 1], [60, 120, 1], [74, 76, 1]],
			z: [0, 0], axis: [256, 60, 256, 452], stops: [[0, '#f4f7fb'], [0.4, '#eef2f8'], [0.7, '#e4eaf3'], [1, '#d9e1ee']], kind: 3,
		},
		{ // the Telegram plane
			pts: [[34, 244], [474, 66], [398, 440], [262, 346], [196, 414], [184, 306]],
			z: [0, 0], axis: [60, 240, 440, 240], stops: [[0, '#ffffff'], [0.4, '#eef5fc'], [0.7, '#dceafa'], [1, '#c5dcf7']], kind: 4,
		},
	];
	const LOGO_PLATES = 5;

	/** Outline with the smooth runs turned into Catmull-Rom splines. */
	function outline(pts) {
		const n = pts.length;
		const out = [];
		const at = (i) => pts[(i + n) % n];
		for (let i = 0; i < n; i++) {
			const a = at(i);
			const b = at(i + 1);
			out.push([a[0], a[1]]);
			if (!a[2] || !b[2]) continue;
			const p = at(i - 1);
			const q = at(i + 2);
			const steps = clamp(Math.round(Math.hypot(b[0] - a[0], b[1] - a[1]) / 7), 2, 10);
			// Centripetal form: no loops where a long straight meets a tight corner.
			const t0 = 0;
			const t1 = t0 + Math.sqrt(Math.hypot(a[0] - p[0], a[1] - p[1]));
			const t2 = t1 + Math.sqrt(Math.hypot(b[0] - a[0], b[1] - a[1]));
			const t3 = t2 + Math.sqrt(Math.hypot(q[0] - b[0], q[1] - b[1]));
			for (let s = 1; s < steps; s++) {
				const t = t1 + ((t2 - t1) * s) / steps;
				out.push([0, 1].map((k) => {
					const A1 = ((t1 - t) * p[k] + (t - t0) * a[k]) / (t1 - t0);
					const A2 = ((t2 - t) * a[k] + (t - t1) * b[k]) / (t2 - t1);
					const A3 = ((t3 - t) * b[k] + (t - t2) * q[k]) / (t3 - t2);
					const B1 = ((t2 - t) * A1 + (t - t0) * A2) / (t2 - t0);
					const B2 = ((t3 - t) * A2 + (t - t1) * A3) / (t3 - t1);
					return ((t2 - t) * B1 + (t - t1) * B2) / (t2 - t1);
				}));
			}
		}
		return out;
	}

	const area = (p) => p.reduce((sum, a, i) => {
		const b = p[(i + 1) % p.length];
		return sum + a[0] * b[1] - b[0] * a[1];
	}, 0) / 2;

	/** Ear clipping; the outlines are short and have no holes. */
	function triangulate(p) {
		const idx = p.map((_, i) => i);
		const tris = [];
		const cross = (a, b, c) => (b[0] - a[0]) * (c[1] - a[1]) - (b[1] - a[1]) * (c[0] - a[0]);
		let guard = p.length * p.length;
		while (idx.length > 3 && guard-- > 0) {
			let clipped = false;
			for (let i = 0; i < idx.length; i++) {
				const ia = idx[(i + idx.length - 1) % idx.length];
				const ib = idx[i];
				const ic = idx[(i + 1) % idx.length];
				const [a, b, c] = [p[ia], p[ib], p[ic]];
				if (cross(a, b, c) <= 0) continue;
				const inside = idx.some((k) => k !== ia && k !== ib && k !== ic
					&& cross(a, b, p[k]) >= 0 && cross(b, c, p[k]) >= 0 && cross(c, a, p[k]) >= 0);
				if (inside) continue;
				tris.push(ia, ib, ic);
				idx.splice(i, 1);
				clipped = true;
				break;
			}
			if (!clipped) break;
		}
		if (idx.length === 3) tris.push(...idx);
		return tris;
	}

	/** Distance to the outline around it, in logo units, up to SDF_MAX. */
	const SDF = 256;
	const SDF_MAX = 36;
	function distanceField(p, target, offset) {
		const k = 512 / SDF;
		target.fill(SDF_MAX, offset, offset + SDF * SDF);
		p.forEach((a, i) => {
			const b = p[(i + 1) % p.length];
			const dx = b[0] - a[0];
			const dy = b[1] - a[1];
			const len2 = dx * dx + dy * dy || 1;
			const x0 = clamp(Math.floor((Math.min(a[0], b[0]) - SDF_MAX) / k), 0, SDF - 1);
			const x1 = clamp(Math.ceil((Math.max(a[0], b[0]) + SDF_MAX) / k), 0, SDF - 1);
			const y0 = clamp(Math.floor((Math.min(a[1], b[1]) - SDF_MAX) / k), 0, SDF - 1);
			const y1 = clamp(Math.ceil((Math.max(a[1], b[1]) + SDF_MAX) / k), 0, SDF - 1);
			for (let y = y0; y <= y1; y++) {
				for (let x = x0; x <= x1; x++) {
					const px = (x + 0.5) * k - a[0];
					const py = (y + 0.5) * k - a[1];
					const t = clamp((px * dx + py * dy) / len2, 0, 1);
					const d = Math.hypot(px - dx * t, py - dy * t);
					const o = offset + y * SDF + x;
					if (d < target[o]) target[o] = d;
				}
			}
		});
	}

	/** Plates: front, back and walls. Position, normal, plate number, wall flag. */
	function buildPlates() {
		const data = [];
		const ranges = [];
		const field = new Float32Array(SDF * SDF * SHAPES.length);
		const add = (shape, n, side) => {
			let p = outline(shape.pts);
			if (area(p) < 0) p = p.reverse();
			distanceField(p, field, n * SDF * SDF);
			const thick = shape.kind ? 62 : THICK;
			const lean = shape.z[1] * side * FLAT;
			const zAt = (x) => shape.z[0] * side * FLAT + lean * x;
			const tilt = Math.hypot(1, lean);
			const push = (pt, z, nx, ny, nz, wall) => data.push(pt[0] - 256, 256 - pt[1], z, nx, ny, nz, n, wall);
			const tris = triangulate(p);
			for (let i = 0; i < tris.length; i += 3) {
				const t = [p[tris[i]], p[tris[i + 1]], p[tris[i + 2]]];
				// Image space has y down, so this order faces the viewer after the flip.
				[t[0], t[2], t[1]].forEach((pt) => push(pt, zAt(pt[0]) + thick / 2, -lean / tilt, 0, 1 / tilt, 0));
				t.forEach((pt) => push(pt, zAt(pt[0]) - thick / 2, lean / tilt, 0, -1 / tilt, 0));
			}
			const normals = p.map((a, i) => {
				const b = p[(i + 1) % p.length];
				const l = Math.hypot(b[0] - a[0], b[1] - a[1]) || 1;
				return [(b[1] - a[1]) / l, (b[0] - a[0]) / l];
			});
			p.forEach((a, i) => {
				const j = (i + 1) % p.length;
				const b = p[j];
				const own = normals[i];
				// Smooth the walls along curves, keep real corners sharp.
				const soft = (m) => {
					if (own[0] * m[0] + own[1] * m[1] < 0.8) return own;
					const s = [own[0] + m[0], own[1] + m[1]];
					const l = Math.hypot(s[0], s[1]);
					return [s[0] / l, s[1] / l];
				};
				const na = soft(normals[(i + p.length - 1) % p.length]);
				const nb = soft(normals[j]);
				const [af, ab] = [zAt(a[0]) + thick / 2, zAt(a[0]) - thick / 2];
				const [bf, bb] = [zAt(b[0]) + thick / 2, zAt(b[0]) - thick / 2];
				push(a, af, na[0], na[1], 0, 1); push(b, bf, nb[0], nb[1], 0, 1); push(a, ab, na[0], na[1], 0, 1);
				push(b, bf, nb[0], nb[1], 0, 1); push(b, bb, nb[0], nb[1], 0, 1); push(a, ab, na[0], na[1], 0, 1);
			});
		};
		SHAPES.forEach((shape, n) => {
			const start = data.length / 8;
			add(shape, n, 1);
			if (!shape.kind && n) add(shape, n, -1); // the back; the stem is shared
			ranges.push([start, data.length / 8 - start]);
		});
		return { data: new Float32Array(data), ranges, field };
	}

	/* ------------------------------------------------------------------
	 * Shaders
	 * ---------------------------------------------------------------- */
	const N = SHAPES.length;
	const PLATE_VS = `#version 300 es
		layout(location=0) in vec3 aPos;
		layout(location=1) in vec3 aNormal;
		layout(location=2) in vec2 aInfo;
		uniform mat4 uProj, uModel;
		out vec3 vView, vN;
		out vec2 vPx;
		flat out int vId;
		out float vWall;
		void main() {
			vec4 p = uModel * vec4(aPos, 1.0);
			vView = p.xyz; vN = aNormal;
			vPx = vec2(aPos.x + 256.0, 256.0 - aPos.y);
			vId = int(aInfo.x + 0.5); vWall = aInfo.y;
			gl_Position = uProj * p;
		}`;
	const PLATE_FS = `#version 300 es
		precision highp float;
		precision highp sampler2DArray;
		uniform mat4 uModel;
		uniform sampler2DArray uSdf;
		uniform vec3 uStops[${N * 4}];
		uniform vec4 uStopAt[${N}], uAxis[${N}];
		uniform vec3 uOver[${N}];
		uniform vec2 uPath[${N}];
		uniform float uKind[${N}];
		uniform float uTime, uPulse, uFade;
		uniform vec2 uLook;
		in vec3 vView, vN;
		in vec2 vPx;
		flat in int vId;
		in float vWall;
		out vec4 o;

		float sdf(vec2 px, int id) { return texture(uSdf, vec3(px / 512.0, float(id))).r; }

		vec3 ramp(int id, float t) {
			vec4 at = uStopAt[id];
			vec3 c = mix(uStops[id * 4], uStops[id * 4 + 1], smoothstep(at.x, at.y, t));
			c = mix(c, uStops[id * 4 + 2], smoothstep(at.y, at.z, t));
			return mix(c, uStops[id * 4 + 3], smoothstep(at.z, at.w, t));
		}

		// A photo studio: a large window to the upper left, a strip on the right.
		vec3 studio(vec3 r) {
			vec3 c = mix(vec3(0.05, 0.09, 0.2), vec3(0.5, 0.68, 0.95), smoothstep(-0.6, 0.9, r.y));
			vec2 w = r.xy / max(r.z + 1.0, 0.2);
			float box = smoothstep(0.02, 0.12, w.x + 0.78) * smoothstep(0.02, 0.12, -0.16 - w.x)
				* smoothstep(0.02, 0.12, w.y - 0.12) * smoothstep(0.02, 0.12, 0.8 - w.y);
			box *= 0.55 + 0.45 * smoothstep(0.0, 0.05, abs(w.x + 0.47)) * smoothstep(0.0, 0.05, abs(w.y - 0.46));
			float strip = smoothstep(0.0, 0.08, w.x - 0.46) * smoothstep(0.0, 0.08, 0.66 - w.x) * smoothstep(0.9, 0.5, abs(w.y));
			return c + vec3(1.0) * box * 2.2 + vec3(0.75, 0.88, 1.0) * strip * 1.5;
		}

		float disc(vec2 p, vec2 c, float r) { return smoothstep(r + 2.5, r - 2.5, length(p - c)); }
		float rect(vec2 p, vec2 c, vec2 h, float r) {
			vec2 q = abs(p - c) - h + r;
			return smoothstep(2.5, -2.5, length(max(q, 0.0)) + min(max(q.x, q.y), 0.0) - r);
		}

		void main() {
			int id = vId;
			vec4 ax = uAxis[id];
			vec2 dir = ax.zw - ax.xy;
			float t = clamp(dot(vPx - ax.xy, dir) / dot(dir, dir), 0.0, 1.0);
			vec3 base = ramp(id, t);
			vec3 n = normalize(vN);
			float kind = uKind[id];
			float shade = 1.0;
			float glow = 0.0;

			if (vWall < 0.5) {
				float d = sdf(vPx, id);
				const float e = 2.0;
				vec2 g = vec2(sdf(vPx + vec2(e, 0.0), id) - sdf(vPx - vec2(e, 0.0), id),
					sdf(vPx + vec2(0.0, e), id) - sdf(vPx - vec2(0.0, e), id)) / (2.0 * e);
				vec2 out2 = -vec2(g.x, -g.y);
				// Rounded edge.
				float bevel = kind > 0.5 ? 20.0 : 7.0;
				float b = clamp(1.0 - d / bevel, 0.0, 0.96);
				float slope = b / sqrt(1.0 - b * b);
				if (kind < 0.5) {
					// Engraved line along the edge; light runs through it.
					float x = (d - 14.0) / 2.6;
					float line = 1.0 - smoothstep(0.6, 1.0, abs(x));
					slope += sin(clamp(x, -1.0, 1.0) * 3.1416) * -0.75;
					shade *= 1.0 - 0.34 * line;
					float s = uPath[id].x + uPath[id].y * t * length(dir);
					float run = fract(s / 881.0 - uTime * 0.2);
					glow = line * (smoothstep(0.72, 1.0, run) * smoothstep(1.0, 0.992, run) + uPulse * 0.8);
					// Soft shadows of the plates above; they slide as the logo turns.
					{
						vec2 off = vPx + vec2(-5.0 * sign(n.z), 7.0) + uLook * vec2(16.0, -16.0);
						ivec3 over = ivec3(uOver[id]);
						if (over.x != id) {
							float s0 = min(sdf(off, over.x), min(sdf(off, over.y), sdf(off, over.z)));
							shade *= 1.0 - 0.5 * exp(-s0 * s0 / 240.0);
						}
					}
				} else if (n.z > 0.0) {
					vec2 p = vPx;
					if (kind < 1.5) {
						for (int i = 0; i < 3; i++) {
							float hop = max(0.0, sin(uTime * 4.0 - float(i) * 0.7)) * 12.0;
							base = mix(base, vec3(1.0), disc(p, vec2(156.0 + 100.0 * float(i), 226.0 - hop), 27.0));
						}
					} else if (kind < 2.5) {
						base = mix(base, vec3(0.03, 0.14, 0.2), rect(p, vec2(256.0, 190.0), vec2(300.0, 27.0), 0.0) * 0.85);
						base = mix(base, vec3(1.0, 0.95, 0.8), rect(p, vec2(116.0, 300.0), vec2(44.0, 32.0), 10.0));
						base = mix(base, vec3(1.0), rect(p, vec2(350.0, 330.0), vec2(82.0, 9.0), 9.0) * 0.8);
					} else if (kind < 3.5) {
						base = mix(base, vec3(0.16, 0.47, 1.0), smoothstep(166.0, 160.0, p.y));
						base = mix(base, vec3(1.0), disc(p, vec2(168.0, 112.0), 17.0) + disc(p, vec2(344.0, 112.0), 17.0));
						for (int i = 0; i < 9; i++) {
							vec2 c = vec2(146.0 + 110.0 * float(i % 3), 222.0 + 78.0 * float(i / 3));
							vec3 ink = i == 4 ? vec3(0.1, 0.75, 0.55) : vec3(0.66, 0.73, 0.83);
							base = mix(base, ink, rect(p, c, vec2(i == 4 ? 34.0 : 25.0), 10.0));
						}
					} else {
						float fold = (p.x - 184.0) * (66.0 - 306.0) / (474.0 - 184.0) + 306.0;
						base *= p.y > fold ? 0.8 : 1.0;
						base = mix(base, vec3(0.2, 0.5, 0.95), smoothstep(7.0, 2.0, abs(p.y - fold)) * 0.55);
					}
				}
				n = normalize(n + vec3(out2 * min(slope, 3.0), 0.0));
			} else {
				base *= 0.62;
			}

			n = normalize(mat3(uModel) * n);
			vec3 v = normalize(-vView);
			float nv = max(dot(n, v), 0.0);
			const vec3 key = vec3(-0.42, 0.55, 0.72);
			float diff = max(dot(n, key), 0.0) * 0.75 + max(dot(n, vec3(0.75, -0.2, 0.6)), 0.0) * 0.38;
			float fres = 0.045 + 0.955 * pow(1.0 - nv, 5.0);
			vec3 r = reflect(-v, n);
			vec3 c = base * (0.5 + diff * 0.9) * shade;
			c += studio(r) * min(fres * 1.6, 0.75) * mix(shade, 1.0, 0.4);
			c += vec3(1.0) * pow(max(dot(r, key), 0.0), 90.0) * 0.55;
			c += base * pow(1.0 - nv, 2.5) * 0.35;
			c += (base * 0.5 + vec3(0.75, 0.95, 1.0)) * glow;
			o = vec4(min(c, 1.0), 1.0) * uFade;
		}`;

	const RING_VS = `#version 300 es
		layout(location=0) in vec2 aRing;
		uniform mat4 uProj, uModel;
		uniform vec2 uSize;
		out float vA, vT, vZ;
		void main() {
			float r = uSize.x + uSize.y * aRing.y;
			vec4 p = uModel * vec4(cos(aRing.x) * r, 0.0, sin(aRing.x) * r, 1.0);
			vA = aRing.x; vT = aRing.y; vZ = sin(aRing.x);
			gl_Position = uProj * p;
		}`;
	const RING_FS = `#version 300 es
		precision highp float;
		uniform vec3 uInk, uLight;
		uniform float uTime, uMode, uFade;
		in float vA, vT, vZ;
		out vec4 o;
		float mark(float count, float width) {
			float f = abs(fract(vA / 6.28318 * count + 0.5) - 0.5) / count * 6.28318;
			float aa = fwidth(vA) * 0.75;
			return smoothstep(width + aa, width - aa, f);
		}
		void main() {
			float a;
			float edge = fwidth(vT);
			if (uMode < 0.5) {
				// A fine rail with dashes.
				a = smoothstep(0.34 + edge, 0.34 - edge, abs(vT)) * (0.25 + 0.75 * mark(84.0, 0.02));
			} else {
				// A dial: short marks, every sixth one longer, and the inner line.
				float small = mark(144.0, 0.0035) * step(-0.1, vT);
				float big = mark(24.0, 0.0055);
				a = max(max(small * 0.55, big), smoothstep(edge * 1.5, 0.0, abs(vT + 0.92)) * 0.9);
			}
			float turn = fract((vA / 6.28318) - uTime * (uMode < 0.5 ? 0.05 : -0.04));
			float beam = pow(turn, 7.0);
			a *= mix(0.22, 0.62, smoothstep(-1.0, 1.0, vZ)) + beam * 0.8;
			vec3 c = mix(uInk, uLight, clamp(beam * 2.0, 0.0, 1.0));
			a = min(a, 1.0) * uFade;
			o = vec4(c * a, a);
		}`;

	/* ------------------------------------------------------------------
	 * Matrices (column-major)
	 * ---------------------------------------------------------------- */
	const mul = (a, b) => {
		const out = new Float32Array(16);
		for (let c = 0; c < 4; c++) {
			for (let r = 0; r < 4; r++) {
				for (let k = 0; k < 4; k++) out[c * 4 + r] += a[k * 4 + r] * b[c * 4 + k];
			}
		}
		return out;
	};
	const move = (x, y, z) => new Float32Array([1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1]);
	const size = (s) => new Float32Array([s, 0, 0, 0, 0, s, 0, 0, 0, 0, s, 0, 0, 0, 0, 1]);
	const rotX = (a) => { const [s, c] = [Math.sin(a), Math.cos(a)]; return new Float32Array([1, 0, 0, 0, 0, c, s, 0, 0, -s, c, 0, 0, 0, 0, 1]); };
	const rotY = (a) => { const [s, c] = [Math.sin(a), Math.cos(a)]; return new Float32Array([c, 0, -s, 0, 0, 1, 0, 0, s, 0, c, 0, 0, 0, 0, 1]); };
	const rotZ = (a) => { const [s, c] = [Math.sin(a), Math.cos(a)]; return new Float32Array([c, s, 0, 0, -s, c, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]); };
	const chain = (...m) => m.reduce(mul);

	/* ------------------------------------------------------------------
	 * Where to look: pointer, device tilt or a calm sway
	 * ---------------------------------------------------------------- */
	const MAX_YAW = 0.72;
	const MAX_PITCH = 0.5;
	const look = { yaw: 0, pitch: 0, vy: 0, vp: 0, aimY: 0, aimP: 0, last: -1e9 };
	const aim = (yaw, pitch) => {
		look.aimY = clamp(yaw, -MAX_YAW, MAX_YAW);
		look.aimP = clamp(pitch, -MAX_PITCH, MAX_PITCH);
		look.last = performance.now();
	};

	const aimAt = (x, y) => {
		const r = stage.getBoundingClientRect();
		const dx = x - (r.left + r.width / 2);
		const dy = y - (r.top + r.height / 2);
		aim(Math.atan(dx / (r.width * 0.62)), Math.atan(-dy / (r.width * 0.75)));
	};

	const spin = { v: 0, angle: 0 };
	let pulse = 0;

	function listen() {
		window.addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') aimAt(e.clientX, e.clientY); }, { passive: true });
		root.addEventListener('pointerleave', () => { look.last = -1e9; });

		// Touch: drag sideways to turn it. Vertical drags still scroll the page.
		let drag = null;
		canvas.addEventListener('pointerdown', (e) => { drag = { x: e.clientX, y: e.clientY, yaw: look.yaw, pitch: look.pitch, moved: false }; });
		canvas.addEventListener('pointermove', (e) => {
			if (!drag) return;
			if (Math.hypot(e.clientX - drag.x, e.clientY - drag.y) > 8) drag.moved = true;
			if (e.pointerType !== 'mouse') aim(drag.yaw + (e.clientX - drag.x) / 130, drag.pitch - (e.clientY - drag.y) / 160);
		}, { passive: true });
		canvas.addEventListener('pointerup', () => {
			if (drag && !drag.moved && Math.abs(spin.angle) < 0.6) { spin.angle -= TAU; pulse = 1; }
			drag = null;
		});
		canvas.addEventListener('pointercancel', () => { drag = null; });

		// Tilt. The direction to the person is remembered in the frame of the room and
		// slowly follows the way the device is held, so any pose becomes the neutral one.
		let person = null;
		let lastTilt = 0;
		const ask = visual.querySelector('[data-tilt-ask]');
		const onTilt = (e) => {
			if (e.beta === null || e.gamma === null) return;
			const k = Math.PI / 180;
			const [a, b, g] = [(e.alpha || 0) * k, e.beta * k, e.gamma * k];
			const [sa, ca, sb, cb, sg, cg] = [Math.sin(a), Math.cos(a), Math.sin(b), Math.cos(b), Math.sin(g), Math.cos(g)];
			const X = [ca * cg - sa * sb * sg, sa * cg + ca * sb * sg, -cb * sg];
			const Y = [-cb * sa, ca * cb, sb];
			const Z = [cg * sa * sb + ca * sg, sa * sg - ca * cg * sb, cb * cg];
			const now = performance.now();
			if (!lastTilt && ask) ask.hidden = true;
			const ease = Math.min((now - lastTilt) / 4500, 1);
			lastTilt = now;
			person = person ? person.map((v, i) => v + (Z[i] - v) * ease) : Z;
			const dot = (m) => person[0] * m[0] + person[1] * m[1] + person[2] * m[2];
			const turn = ((screen.orientation && screen.orientation.angle) || window.orientation || 0) * k;
			const [x, y, z] = [dot(X), dot(Y), Math.max(dot(Z), 0.2)];
			// From the axes of the device to the axes of the screen; minus, because the
			// logo turns together with the hand.
			const sx = y * Math.sin(turn) - x * Math.cos(turn);
			const sy = -y * Math.cos(turn) - x * Math.sin(turn);
			if (!drag) aim(Math.atan(sx / z) * 1.9, Math.atan(sy / z) * 1.7);
		};
		if (!('DeviceOrientationEvent' in window) || !window.matchMedia('(any-pointer: coarse)').matches) return;
		window.addEventListener('deviceorientation', onTilt);
		// iPhone and iPad give the sensor only after a tap on a button. Show it
		// when the sensor stays silent, so nobody is asked without a need.
		if (!ask || typeof DeviceOrientationEvent.requestPermission !== 'function') return;
		setTimeout(() => { ask.hidden = lastTilt > 0; }, 1500);
		ask.addEventListener('click', () => {
			DeviceOrientationEvent.requestPermission().catch(() => {}).finally(() => { ask.hidden = true; });
		});
	}

	/* ------------------------------------------------------------------
	 * Scene
	 * ---------------------------------------------------------------- */
	const SATELLITES = [
		{ shape: 5, ring: 0, at: 0.4, size: 0.52 },
		{ shape: 6, ring: 0, at: 0.4 + Math.PI, size: 0.5 },
		{ shape: 7, ring: 1, at: 2.2, size: 0.46 },
		{ shape: 8, ring: 1, at: 2.2 + Math.PI, size: 0.5 },
	];
	const RINGS = [
		{ r: 1.4, w: 0.013, turn: -0.32, tip: 0.36, speed: 0.22, mode: 0 },
		{ r: 1.68, w: 0.042, turn: 0.42, tip: 0.44, speed: -0.15, mode: 1 },
	];

	function createScene() {
		const gl = canvas.getContext('webgl2', { alpha: true, antialias: true, premultipliedAlpha: true, powerPreference: 'low-power' });
		if (!gl) return null;

		const program = (vs, fs) => {
			const pr = gl.createProgram();
			[[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(([type, src]) => {
				const sh = gl.createShader(type);
				gl.shaderSource(sh, src);
				gl.compileShader(sh);
				gl.attachShader(pr, sh);
			});
			gl.linkProgram(pr);
			if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) {
				throw new Error(gl.getProgramInfoLog(pr) || 'shader');
			}
			const cache = {};
			return { pr, u: (name) => (name in cache ? cache[name] : (cache[name] = gl.getUniformLocation(pr, name))) };
		};
		const plate = program(PLATE_VS, PLATE_FS);
		const ring = program(RING_VS, RING_FS);

		const { data, ranges, field } = buildPlates();
		const plateVao = gl.createVertexArray();
		gl.bindVertexArray(plateVao);
		gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
		gl.bufferData(gl.ARRAY_BUFFER, data, gl.STATIC_DRAW);
		[[0, 3, 0], [1, 3, 12], [2, 2, 24]].forEach(([loc, n, off]) => {
			gl.enableVertexAttribArray(loc);
			gl.vertexAttribPointer(loc, n, gl.FLOAT, false, 32, off);
		});

		const ringData = [];
		const SEG = 220;
		for (let i = 0; i <= SEG; i++) ringData.push((i / SEG) * TAU, -1, (i / SEG) * TAU, 1);
		const ringVao = gl.createVertexArray();
		gl.bindVertexArray(ringVao);
		gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
		gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(ringData), gl.STATIC_DRAW);
		gl.enableVertexAttribArray(0);
		gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);

		gl.bindTexture(gl.TEXTURE_2D_ARRAY, gl.createTexture());
		gl.texImage3D(gl.TEXTURE_2D_ARRAY, 0, gl.R16F, SDF, SDF, N, 0, gl.RED, gl.FLOAT, field);
		[[gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]]
			.forEach(([k, v]) => gl.texParameteri(gl.TEXTURE_2D_ARRAY, k, v));

		const rgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255);
		gl.useProgram(plate.pr);
		gl.uniform3fv(plate.u('uStops'), SHAPES.flatMap((s) => s.stops.flatMap((x) => rgb(x[1]))));
		gl.uniform4fv(plate.u('uStopAt'), SHAPES.flatMap((s) => s.stops.map((x) => x[0])));
		gl.uniform4fv(plate.u('uAxis'), SHAPES.flatMap((s) => s.axis));
		gl.uniform3fv(plate.u('uOver'), SHAPES.flatMap((s, i) => s.over || [i, i, i]));
		gl.uniform2fv(plate.u('uPath'), SHAPES.flatMap((s) => s.path || [0, 0]));
		gl.uniform1fv(plate.u('uKind'), SHAPES.map((s) => s.kind || 0));

		gl.enable(gl.DEPTH_TEST);
		gl.enable(gl.CULL_FACE);
		gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);

		const FOV = 0.5;
		const DIST = 8.4;
		const f = 1 / Math.tan(FOV / 2);
		const proj = new Float32Array([f, 0, 0, 0, 0, f, 0, 0, 0, 0, -16 / 14, -1, 0, 0, -30 / 14, 0]);
		const camera = move(0, 0, -DIST);

		const resize = () => {
			const ratio = Math.min(window.devicePixelRatio || 1, 2);
			const px = Math.max(1, Math.round(canvas.clientWidth * ratio));
			if (canvas.width !== px) { canvas.width = px; canvas.height = px; }
			gl.viewport(0, 0, px, px);
		};

		const draw = (time, enter) => {
			resize();
			const light = root.dataset.theme === 'light';
			gl.clearColor(0, 0, 0, 0);
			gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);

			const yaw = look.yaw + spin.angle;
			const bob = Math.sin(time * 0.9) * 0.035;
			const unit = (1.14 / 256) * (0.72 + 0.28 * enter);
			const logo = chain(camera, move(0, bob, 0), rotX(-look.pitch), rotY(yaw), size(unit));

			gl.useProgram(plate.pr);
			gl.bindVertexArray(plateVao);
			gl.disable(gl.BLEND);
			gl.depthMask(true);
			gl.uniformMatrix4fv(plate.u('uProj'), false, proj);
			gl.uniform1f(plate.u('uTime'), time);
			gl.uniform1f(plate.u('uPulse'), pulse);
			gl.uniform1f(plate.u('uFade'), 1);
			gl.uniform2f(plate.u('uLook'), look.yaw, look.pitch);
			gl.uniformMatrix4fv(plate.u('uModel'), false, logo);
			gl.drawArrays(gl.TRIANGLES, ranges[0][0], ranges[LOGO_PLATES - 1][0] + ranges[LOGO_PLATES - 1][1]);

			// The rings answer to the pointer too, only less than the logo.
			const frames = RINGS.map((s) => chain(camera, rotX(-look.pitch * 0.45), rotY(look.yaw * 0.45), rotZ(s.turn), rotX(s.tip)));
			SATELLITES.forEach((s, i) => {
				const rg = RINGS[s.ring];
				const a = s.at + time * rg.speed;
				const m = frames[s.ring];
				const r = rg.r * (0.6 + 0.4 * enter);
				const [x, z] = [Math.cos(a) * r, Math.sin(a) * r];
				const at = [0, 1, 2].map((k) => m[k] * x + m[8 + k] * z + m[12 + k]);
				const model = chain(
					move(at[0], at[1], at[2]),
					rotX(-look.pitch * 1.1 + Math.sin(time * 1.1 + i) * 0.1),
					rotY(look.yaw * 1.1 + Math.sin(time * 0.8 + i * 2) * 0.38),
					rotZ(Math.sin(time * 0.7 + i * 1.7) * 0.1),
					size((s.size / 512) * enter)
				);
				gl.uniformMatrix4fv(plate.u('uModel'), false, model);
				gl.drawArrays(gl.TRIANGLES, ranges[s.shape][0], ranges[s.shape][1]);
			});

			gl.useProgram(ring.pr);
			gl.bindVertexArray(ringVao);
			gl.enable(gl.BLEND);
			gl.disable(gl.CULL_FACE);
			gl.depthMask(false);
			gl.uniformMatrix4fv(ring.u('uProj'), false, proj);
			gl.uniform1f(ring.u('uTime'), time);
			gl.uniform1f(ring.u('uFade'), enter);
			gl.uniform3fv(ring.u('uInk'), light ? [0.28, 0.33, 0.42] : [0.72, 0.78, 0.88]);
			gl.uniform3fv(ring.u('uLight'), light ? [0.05, 0.4, 0.95] : [0.35, 0.72, 1]);
			RINGS.forEach((s, i) => {
				gl.uniform1f(ring.u('uMode'), s.mode);
				gl.uniform2f(ring.u('uSize'), s.r * (0.6 + 0.4 * enter), s.w);
				gl.uniformMatrix4fv(ring.u('uModel'), false, frames[i]);
				gl.drawArrays(gl.TRIANGLE_STRIP, 0, (SEG + 1) * 2);
			});
			gl.enable(gl.CULL_FACE);
			gl.depthMask(true);
		};
		return { draw, gl };
	}

	/* ------------------------------------------------------------------
	 * Run
	 * ---------------------------------------------------------------- */
	let scene = null;
	try {
		scene = createScene();
	} catch (e) {
		if (window.console) console.warn('BotansFree 3D:', e.message);
	}

	if (reduce.matches) {
		// One still frame, turned enough to show the depth.
		if (scene) {
			look.yaw = -0.32;
			look.pitch = 0.12;
			const still = () => scene.draw(1.2, 1);
			still();
			stage.classList.add('is-ready');
			window.addEventListener('resize', still);
			new MutationObserver(still).observe(root, { attributes: true, attributeFilter: ['data-theme'] });
		}
		return;
	}

	let visible = true;
	let running = false;
	let started = 0;
	let before = 0;

	function frame(now) {
		if (!visible || document.hidden) { running = false; return; }
		const dt = Math.min((now - before) / 1000, 0.05);
		before = now;
		const time = (now - started) / 1000;

		// Nobody points at it: sway a little so the depth is always visible.
		const idle = now - look.last > 2600;
		const toY = idle ? Math.sin(time * 0.55) * 0.42 : look.aimY;
		const toP = idle ? Math.sin(time * 0.4 + 1) * 0.14 : look.aimP;
		const stiff = idle ? 9 : 70;
		const damp = idle ? 5 : 13;
		look.vy += ((toY - look.yaw) * stiff - look.vy * damp) * dt;
		look.vp += ((toP - look.pitch) * stiff - look.vp * damp) * dt;
		look.yaw += look.vy * dt;
		look.pitch += look.vp * dt;
		spin.v += (-spin.angle * 11 - spin.v * 6.2) * dt;
		spin.angle += spin.v * dt;
		pulse *= Math.exp(-dt * 1.6);

		if (scene) {
			const p = clamp(time / 1.5, 0, 1);
			scene.draw(time, 1 - Math.pow(1 - p, 4));
		}
		requestAnimationFrame(frame);
	}
	function run() {
		if (running || !started || !visible || document.hidden) return;
		running = true;
		before = performance.now();
		requestAnimationFrame(frame);
	}
	function start() {
		if (started) return;
		started = performance.now();
		spin.angle = -Math.PI * 1.15;
		if (scene) stage.classList.add('is-ready');
		run();
	}

	if (scene) {
		// The system may take the GPU away; the flat picture comes back then.
		canvas.addEventListener('webglcontextlost', (e) => { e.preventDefault(); scene = null; stage.classList.remove('is-ready'); });
	}
	listen();
	new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; run(); }).observe(stage);
	document.addEventListener('visibilitychange', run);
	if (root.classList.contains('bf-intro')) document.addEventListener('bf:intro-exit', start, { once: true });
	else start();

	// Frame-by-frame review: ?bf_intro=1 exposes the state.
	if (/[?&]bf_intro=1/.test(location.search)) window.bfHero = { look, spin, get scene() { return scene; }, start };
})();
