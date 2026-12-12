export function walletIndex(index: number, count: number): number {
    return count > 0 ? ((index % count) + count) % count : 0;
}

export function setupAccountWallet(
    viewport: HTMLElement,
    onStep: (direction: -1 | 1) => void,
    onBoundary: (boundary: 'first' | 'last') => void,
): () => void {
    let drag: {
        pointerId: number;
        x: number;
        y: number;
        horizontal: boolean;
    } | null = null;

    function reset(): void {
        const pointerId = drag?.pointerId;
        drag = null;
        delete viewport.dataset.dragging;
        viewport.style.removeProperty('--wallet-drag-x');
        if (pointerId !== undefined && viewport.hasPointerCapture(pointerId)) {
            viewport.releasePointerCapture(pointerId);
        }
    }

    function pointerDown(event: PointerEvent): void {
        if (!event.isPrimary || event.button !== 0 || drag) {
            return;
        }

        drag = {
            pointerId: event.pointerId,
            x: event.clientX,
            y: event.clientY,
            horizontal: false,
        };
        viewport.setPointerCapture(event.pointerId);
        if (event.pointerType === 'mouse') {
            viewport.focus({ preventScroll: true });
        }
    }

    function pointerMove(event: PointerEvent): void {
        if (!drag || drag.pointerId !== event.pointerId) {
            return;
        }

        const x = event.clientX - drag.x;
        const y = event.clientY - drag.y;
        if (!drag.horizontal) {
            if (Math.max(Math.abs(x), Math.abs(y)) < 8) {
                return;
            }
            if (Math.abs(y) >= Math.abs(x)) {
                reset();
                return;
            }
            drag.horizontal = true;
            viewport.dataset.dragging = 'true';
        }

        event.preventDefault();
        viewport.style.setProperty(
            '--wallet-drag-x',
            `${Math.max(-32, Math.min(32, x / 4))}px`,
        );
    }

    function pointerUp(event: PointerEvent): void {
        if (!drag || drag.pointerId !== event.pointerId) {
            return;
        }

        const distance = event.clientX - drag.x;
        const threshold = Math.max(
            32,
            Math.min(64, viewport.clientWidth * 0.15),
        );
        const shouldSwitch = drag.horizontal && Math.abs(distance) >= threshold;
        reset();
        if (shouldSwitch) {
            onStep(distance < 0 ? 1 : -1);
        }
    }

    function pointerCancel(event: PointerEvent): void {
        if (drag?.pointerId === event.pointerId) {
            reset();
        }
    }

    function keyDown(event: KeyboardEvent): void {
        if (
            event.target !== viewport ||
            event.altKey ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey
        ) {
            return;
        }
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            onStep(event.key === 'ArrowRight' ? 1 : -1);
        } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            onBoundary(event.key === 'Home' ? 'first' : 'last');
        }
    }

    viewport.addEventListener('pointerdown', pointerDown);
    viewport.addEventListener('pointermove', pointerMove);
    viewport.addEventListener('pointerup', pointerUp);
    viewport.addEventListener('pointercancel', pointerCancel);
    viewport.addEventListener('lostpointercapture', pointerCancel);
    viewport.addEventListener('keydown', keyDown);

    return () => {
        viewport.removeEventListener('pointerdown', pointerDown);
        viewport.removeEventListener('pointermove', pointerMove);
        viewport.removeEventListener('pointerup', pointerUp);
        viewport.removeEventListener('pointercancel', pointerCancel);
        viewport.removeEventListener('lostpointercapture', pointerCancel);
        viewport.removeEventListener('keydown', keyDown);
        reset();
    };
}
