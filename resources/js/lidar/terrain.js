import shader from './terrain.wgsl?raw';

const COLUMNS = 560;
const ROWS = 320;
const INTRO_SECONDS = 2.4;
const MAX_DPR = 2;

/**
 * Draws a scrolling lidar-style point cloud terrain onto the canvas with WebGPU.
 * Returns a dispose function, or null when WebGPU is not available.
 */
export async function renderTerrain(canvas) {
    if (!navigator.gpu) {
        return null;
    }

    const adapter = await navigator.gpu.requestAdapter();
    if (!adapter) {
        return null;
    }

    const device = await adapter.requestDevice();
    const context = canvas.getContext('webgpu');
    const format = navigator.gpu.getPreferredCanvasFormat();
    context.configure({ device, format, alphaMode: 'premultiplied' });

    const module = device.createShaderModule({ code: shader });
    const blend = {
        color: { srcFactor: 'one', dstFactor: 'one-minus-src-alpha', operation: 'add' },
        alpha: { srcFactor: 'one', dstFactor: 'one-minus-src-alpha', operation: 'add' },
    };
    const pipeline = device.createRenderPipeline({
        layout: 'auto',
        vertex: { module, entryPoint: 'vs_main' },
        fragment: { module, entryPoint: 'fs_main', targets: [{ format, blend }] },
        primitive: { topology: 'triangle-list' },
    });

    const uniforms = device.createBuffer({
        size: 32,
        usage: GPUBufferUsage.UNIFORM | GPUBufferUsage.COPY_DST,
    });
    const bindGroup = device.createBindGroup({
        layout: pipeline.getBindGroupLayout(0),
        entries: [{ binding: 0, resource: { buffer: uniforms } }],
    });

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const start = performance.now();
    let frame = 0;
    let disposed = false;

    const draw = (now) => {
        if (disposed) {
            return;
        }

        const dpr = Math.min(window.devicePixelRatio || 1, MAX_DPR);
        const width = Math.max(1, Math.round(canvas.clientWidth * dpr));
        const height = Math.max(1, Math.round(canvas.clientHeight * dpr));
        if (canvas.width !== width || canvas.height !== height) {
            canvas.width = width;
            canvas.height = height;
        }

        const seconds = reducedMotion ? 0 : (now - start) / 1000;
        const intro = reducedMotion ? 1 : 1 - (1 - Math.min(1, seconds / INTRO_SECONDS)) ** 3;

        device.queue.writeBuffer(
            uniforms,
            0,
            new Float32Array([width, height, seconds, intro, dpr, width / height, COLUMNS, ROWS]),
        );

        const encoder = device.createCommandEncoder();
        const pass = encoder.beginRenderPass({
            colorAttachments: [
                {
                    view: context.getCurrentTexture().createView(),
                    clearValue: { r: 0, g: 0, b: 0, a: 0 },
                    loadOp: 'clear',
                    storeOp: 'store',
                },
            ],
        });
        pass.setPipeline(pipeline);
        pass.setBindGroup(0, bindGroup);
        pass.draw(6, COLUMNS * ROWS);
        pass.end();
        device.queue.submit([encoder.finish()]);

        if (!reducedMotion) {
            frame = requestAnimationFrame(draw);
        }
    };

    frame = requestAnimationFrame(draw);

    const redraw = () => reducedMotion && requestAnimationFrame(draw);
    window.addEventListener('resize', redraw);

    return () => {
        disposed = true;
        cancelAnimationFrame(frame);
        window.removeEventListener('resize', redraw);
        device.destroy();
    };
}
