/**
 * Mela Support BiT Portal — Progressive WebGL2 Liquid Glass & Spring Motion Engine
 * Provides optical caustic background + refracting lens highlights over [data-glass-lens] controls,
 * with automatic graceful fallback to multi-layered CSS backdrop-filter when WebGL2 is unavailable
 * or when prefers-reduced-motion is enabled.
 */

const VERTEX_SHADER = `#version 300 es
precision highp float;
in vec2 a_pos;
out vec2 v_uv;
void main() {
    v_uv = a_pos * 0.5 + 0.5;
    gl_Position = vec4(a_pos, 0.0, 1.0);
}`;

const FRAGMENT_SHADER = `#version 300 es
precision highp float;

in vec2 v_uv;
out vec4 outColor;

uniform vec2 u_res;
uniform float u_time;
uniform vec2 u_mouse;
uniform vec3 u_primary;
uniform vec3 u_accent;
uniform vec3 u_highlight;
uniform float u_darkMode;
uniform int u_lensCount;
uniform vec4 u_lenses[12]; // xy = center uv, zw = half-size uv

float sdRoundedBox(vec2 p, vec2 b, float r) {
    vec2 q = abs(p) - b + r;
    return min(max(q.x, q.y), 0.0) + length(max(q, 0.0)) - r;
}

vec3 sampleField(vec2 uv) {
    float t = u_time * 0.22;
    vec2 m = (u_mouse - 0.5) * 0.16;

    float w1 = sin(uv.x * 3.1 + t + m.x * 4.0) * cos(uv.y * 2.6 - t * 0.8);
    float w2 = cos((uv.x + uv.y) * 2.4 - t * 0.7 + m.y * 3.5);

    vec3 baseLight = mix(vec3(0.955, 0.972, 1.0), vec3(0.032, 0.056, 0.135), u_darkMode);
    float pMix = smoothstep(-0.6, 0.85, w1 * 0.55 + (1.0 - uv.y) * 0.45);
    float aMix = smoothstep(-0.4, 0.9, w2 * 0.6 + (1.0 - uv.x) * 0.35);
    float hMix = smoothstep(0.25, 0.95, sin(uv.x * 4.0 - uv.y * 3.0 + t * 1.1) * 0.5 + 0.5);

    float strength = mix(0.22, 0.46, u_darkMode);
    vec3 col = baseLight;
    col = mix(col, u_primary, pMix * strength * 0.75);
    col = mix(col, u_accent, aMix * strength * 0.7);
    col = mix(col, u_highlight, hMix * strength * 0.38);

    // Subtle pointer aura
    float dMouse = length((uv - u_mouse) * vec2(u_res.x / max(u_res.y, 1.0), 1.0));
    col += u_accent * exp(-dMouse * 4.5) * mix(0.08, 0.16, u_darkMode);

    return col;
}

void main() {
    vec2 uv = v_uv;
    vec2 aspect = vec2(u_res.x / max(u_res.y, 1.0), 1.0);
    vec3 color = sampleField(uv);

    // Optical refraction & chromatic dispersion around tracked Liquid Glass lenses
    for (int i = 0; i < 12; i++) {
        if (i >= u_lensCount) break;
        vec4 lens = u_lenses[i];
        vec2 p = (uv - lens.xy) * aspect;
        vec2 b = lens.zw * aspect;
        float radius = min(b.x, b.y) * 0.55;
        float d = sdRoundedBox(p, b, radius);

        if (d < 0.035 && d > -0.06) {
            float rim = exp(-abs(d) * 95.0);
            vec2 grad = normalize(p + vec2(0.0001));
            vec2 refractOffset = grad * (0.012 * (1.0 - smoothstep(-0.04, 0.01, d)));
            vec3 refracted = vec3(
                sampleField(uv + refractOffset * 1.15).r,
                sampleField(uv + refractOffset).g,
                sampleField(uv + refractOffset * 0.85).b
            );
            float inside = 1.0 - smoothstep(-0.004, 0.004, d);
            color = mix(color, refracted + vec3(0.04), inside * 0.72);
            color += mix(u_accent, vec3(1.0), 0.65) * rim * mix(0.24, 0.34, u_darkMode);
        }
    }

    outColor = vec4(color, 1.0);
}`;

function hexToVec3(hex, fallback) {
    if (!hex || !/^#[0-9a-fA-F]{6}$/.test(hex)) return fallback;
    const n = parseInt(hex.slice(1), 16);
    return [((n >> 16) & 255) / 255, ((n >> 8) & 255) / 255, (n & 255) / 255];
}

function compileShader(gl, type, src) {
    const shader = gl.createShader(type);
    gl.shaderSource(shader, src);
    gl.compileShader(shader);
    if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) {
        gl.deleteShader(shader);
        return null;
    }
    return shader;
}

function initWebGLGlass() {
    const html = document.documentElement;
    const canvas = document.getElementById('liquid-glass-canvas');
    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const webglEnabled = html.dataset.webglEnabled !== '0';
    const motionPreset = html.dataset.motionPreset || 'full';

    if (!canvas || prefersReduced || !webglEnabled || motionPreset === 'minimal') {
        html.dataset.glassMode = 'fallback';
        return;
    }

    let gl = null;
    try {
        gl = canvas.getContext('webgl2', { alpha: true, antialias: true, powerPreference: 'low-power' });
    } catch {
        gl = null;
    }

    if (!gl) {
        html.dataset.glassMode = 'fallback';
        return;
    }

    const vs = compileShader(gl, gl.VERTEX_SHADER, VERTEX_SHADER);
    const fs = compileShader(gl, gl.FRAGMENT_SHADER, FRAGMENT_SHADER);
    if (!vs || !fs) {
        html.dataset.glassMode = 'fallback';
        return;
    }

    const program = gl.createProgram();
    gl.attachShader(program, vs);
    gl.attachShader(program, fs);
    gl.linkProgram(program);

    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) {
        html.dataset.glassMode = 'fallback';
        return;
    }

    html.dataset.glassMode = 'webgl';

    const buffer = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, buffer);
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 1, -1, -1, 1, 1, 1]), gl.STATIC_DRAW);

    const posLoc = gl.getAttribLocation(program, 'a_pos');
    gl.enableVertexAttribArray(posLoc);
    gl.vertexAttribPointer(posLoc, 2, gl.FLOAT, false, 0, 0);

    const uniforms = {
        res: gl.getUniformLocation(program, 'u_res'),
        time: gl.getUniformLocation(program, 'u_time'),
        mouse: gl.getUniformLocation(program, 'u_mouse'),
        primary: gl.getUniformLocation(program, 'u_primary'),
        accent: gl.getUniformLocation(program, 'u_accent'),
        highlight: gl.getUniformLocation(program, 'u_highlight'),
        darkMode: gl.getUniformLocation(program, 'u_darkMode'),
        lensCount: gl.getUniformLocation(program, 'u_lensCount'),
        lenses: gl.getUniformLocation(program, 'u_lenses[0]'),
    };

    const styles = getComputedStyle(html);
    const primary = hexToVec3(styles.getPropertyValue('--bit-primary').trim(), [0.06, 0.16, 0.42]);
    const accent = hexToVec3(styles.getPropertyValue('--bit-accent').trim(), [0.05, 0.65, 0.91]);
    const highlight = hexToVec3(styles.getPropertyValue('--bit-highlight').trim(), [0.96, 0.62, 0.04]);
    const isDark = html.dataset.surfaceMode === 'deep_glass' ? 1.0 : 0.0;

    let mouseTarget = { x: 0.5, y: 0.5 };
    let mouseCurrent = { x: 0.5, y: 0.5 };

    window.addEventListener('pointermove', (e) => {
        mouseTarget.x = e.clientX / Math.max(window.innerWidth, 1);
        mouseTarget.y = 1.0 - e.clientY / Math.max(window.innerHeight, 1);
    }, { passive: true });

    const resize = () => {
        const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
        canvas.width = Math.floor(window.innerWidth * dpr);
        canvas.height = Math.floor(window.innerHeight * dpr);
        gl.viewport(0, 0, canvas.width, canvas.height);
    };
    resize();
    window.addEventListener('resize', resize, { passive: true });

    let start = performance.now();
    let rafId = null;

    const render = (now) => {
        if (document.hidden) {
            rafId = requestAnimationFrame(render);
            return;
        }

        const speed = motionPreset === 'gentle' ? 0.45 : 1.0;
        const elapsed = ((now - start) / 1000) * speed;

        mouseCurrent.x += (mouseTarget.x - mouseCurrent.x) * 0.08;
        mouseCurrent.y += (mouseTarget.y - mouseCurrent.y) * 0.08;

        const lensElements = document.querySelectorAll('[data-glass-lens]');
        const lensData = new Float32Array(12 * 4);
        let count = 0;
        const vw = Math.max(window.innerWidth, 1);
        const vh = Math.max(window.innerHeight, 1);

        for (let i = 0; i < lensElements.length && count < 12; i++) {
            const rect = lensElements[i].getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0 || rect.bottom < 0 || rect.top > vh) continue;
            const cx = (rect.left + rect.width * 0.5) / vw;
            const cy = 1.0 - (rect.top + rect.height * 0.5) / vh;
            const hw = (rect.width * 0.5) / vw;
            const hh = (rect.height * 0.5) / vh;
            lensData[count * 4] = cx;
            lensData[count * 4 + 1] = cy;
            lensData[count * 4 + 2] = hw;
            lensData[count * 4 + 3] = hh;
            count++;
        }

        gl.useProgram(program);
        gl.uniform2f(uniforms.res, canvas.width, canvas.height);
        gl.uniform1f(uniforms.time, elapsed);
        gl.uniform2f(uniforms.mouse, mouseCurrent.x, mouseCurrent.y);
        gl.uniform3fv(uniforms.primary, primary);
        gl.uniform3fv(uniforms.accent, accent);
        gl.uniform3fv(uniforms.highlight, highlight);
        gl.uniform1f(uniforms.darkMode, isDark);
        gl.uniform1i(uniforms.lensCount, count);
        gl.uniform4fv(uniforms.lenses, lensData);

        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
        rafId = requestAnimationFrame(render);
    };

    rafId = requestAnimationFrame(render);
    window.addEventListener('beforeunload', () => {
        if (rafId) cancelAnimationFrame(rafId);
    });
}

function initSpecularPointerTracking() {
    document.querySelectorAll('.glass-btn, .glass-card').forEach((el) => {
        el.addEventListener('pointermove', (e) => {
            const rect = el.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / Math.max(rect.width, 1)) * 100;
            const y = ((e.clientY - rect.top) / Math.max(rect.height, 1)) * 100;
            el.style.setProperty('--mx', `${x.toFixed(1)}%`);
            el.style.setProperty('--my', `${y.toFixed(1)}%`);
        }, { passive: true });
    });
}

function initGlassTabs() {
    document.querySelectorAll('[data-glass-tabs]').forEach((container) => {
        const indicator = container.querySelector('.glass-tab-indicator');
        const tabs = Array.from(container.querySelectorAll('.glass-tab'));
        if (!indicator || tabs.length === 0) return;

        const moveIndicator = (target) => {
            if (!target) {
                indicator.style.opacity = '0';
                return;
            }
            const cRect = container.getBoundingClientRect();
            const tRect = target.getBoundingClientRect();
            const offsetX = tRect.left - cRect.left;
            indicator.style.opacity = '1';
            indicator.style.width = `${tRect.width}px`;
            indicator.style.transform = `translate3d(${offsetX}px, 0, 0)`;
        };

        const active = tabs.find((t) => t.dataset.active === 'true') || tabs[0];
        requestAnimationFrame(() => moveIndicator(active));
        window.addEventListener('resize', () => {
            const current = tabs.find((t) => t.dataset.active === 'true') || tabs[0];
            moveIndicator(current);
        }, { passive: true });

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => {
                tabs.forEach((t) => (t.dataset.active = 'false'));
                tab.dataset.active = 'true';
                moveIndicator(tab);
            });
        });
    });
}

function initScrollReveals() {
    const items = document.querySelectorAll('.reveal-on-scroll');
    if (!items.length) return;

    const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReduced || !('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08, rootMargin: '0px 0px -24px 0px' },
    );

    items.forEach((el) => observer.observe(el));
}

function initReportFormEnhancements() {
    const studentIdInput = document.querySelector('[data-student-id-input]');
    const studentIdHint = document.querySelector('[data-student-id-hint]');
    const reporterTypeInputs = document.querySelectorAll('input[name="reporter_type"]');

    if (studentIdInput && studentIdHint) {
        const getMode = () => {
            const checked = document.querySelector('input[name="reporter_type"]:checked');
            return checked ? checked.value : 'student';
        };

        const syncStudentValidation = () => {
            const mode = getMode();
            const val = studentIdInput.value.trim();

            if (mode === 'student') {
                studentIdInput.setAttribute('maxlength', '7');
                studentIdInput.setAttribute('inputmode', 'numeric');
                studentIdInput.placeholder = '7 digits only, e.g. 1601268';
                if (val.length === 0) {
                    studentIdInput.setCustomValidity('');
                    studentIdHint.textContent = 'Optional. For BiT students, enter exactly 7 numbers (no letters or symbols).';
                    studentIdHint.className = 'mt-1.5 text-xs text-slate-500';
                } else if (/^\d{7}$/.test(val)) {
                    studentIdInput.setCustomValidity('');
                    studentIdHint.textContent = 'Valid 7-digit BiT student ID format.';
                    studentIdHint.className = 'mt-1.5 text-xs text-emerald-600 font-medium';
                } else {
                    studentIdInput.setCustomValidity('Student ID must be exactly 7 numbers with no letters or characters.');
                    studentIdHint.textContent = `Must be exactly 7 digits (currently ${val.length}/7, numbers only).`;
                    studentIdHint.className = 'mt-1.5 text-xs text-rose-600 font-medium';
                }
            } else {
                studentIdInput.setAttribute('maxlength', '40');
                studentIdInput.removeAttribute('inputmode');
                studentIdInput.placeholder = 'Optional staff ID';
                studentIdInput.setCustomValidity('');
                studentIdHint.textContent = 'Optional BiT staff identifier.';
                studentIdHint.className = 'mt-1.5 text-xs text-slate-500';
            }
        };

        studentIdInput.addEventListener('input', syncStudentValidation);
        reporterTypeInputs.forEach((r) => r.addEventListener('change', syncStudentValidation));
        syncStudentValidation();
    }

    document.querySelectorAll('[data-evidence-input]').forEach((input) => {
        const previewList = input.closest('[data-upload-wrapper]')?.querySelector('[data-upload-preview]');
        const maxKib = Number(input.dataset.maxUploadKib || 20480);

        input.addEventListener('change', () => {
            if (!previewList) return;
            previewList.innerHTML = '';
            const files = Array.from(input.files || []);
            if (files.length > 3) {
                input.setCustomValidity('Please select up to 3 files.');
                input.reportValidity();
                return;
            }
            for (const file of files) {
                if (file.size > maxKib * 1024) {
                    input.setCustomValidity(`"${file.name}" exceeds the ${Math.round(maxKib / 1024)} MB upload limit.`);
                    input.reportValidity();
                    return;
                }
            }
            input.setCustomValidity('');

            files.forEach((file) => {
                const badge = document.createElement('div');
                badge.className = 'flex items-center gap-2 rounded-xl border border-slate-200 bg-white/80 px-3 py-2 text-xs font-medium text-slate-700';
                const sizeMb = (file.size / 1048576).toFixed(2);
                badge.textContent = `${file.type.startsWith('video/') ? 'Video' : 'Image'}: ${file.name} (${sizeMb} MB)`;
                previewList.appendChild(badge);
            });
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initWebGLGlass();
    initSpecularPointerTracking();
    initGlassTabs();
    initScrollReveals();
    initReportFormEnhancements();
});
