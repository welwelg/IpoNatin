export type CarouselPagination = { positions: number[]; activeIndex: number };

function scrollBehavior(): ScrollBehavior {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ? 'auto'
        : 'smooth';
}

function cardStep(viewport: HTMLElement): number {
    const first = viewport.children[0] as HTMLElement | undefined;
    const second = viewport.children[1] as HTMLElement | undefined;

    return first && second
        ? second.offsetLeft - first.offsetLeft
        : viewport.clientWidth;
}

export function scrollAccounts(viewport: HTMLElement, direction: -1 | 1): void {
    viewport.scrollBy({
        left: direction * cardStep(viewport),
        behavior: scrollBehavior(),
    });
}

export function scrollToAccount(viewport: HTMLElement, position: number): void {
    viewport.scrollTo({ left: position, behavior: scrollBehavior() });
}

export function setupAccountCarousel(
    viewport: HTMLElement,
    onPaginationChange: (pagination: CarouselPagination) => void,
): () => void {
    let previousPagination: CarouselPagination | undefined;
    let drag: {
        pointerId: number;
        startX: number;
        scrollLeft: number;
        moved: boolean;
    } | null = null;
    let suppressClick = false;

    function updatePagination(): void {
        const maximum = Math.max(
            0,
            viewport.scrollWidth - viewport.clientWidth,
        );
        const step = cardStep(viewport);
        const positions = [0];

        if (step > 0) {
            for (
                let position = step;
                position < maximum - 1;
                position += step
            ) {
                positions.push(position);
            }
        }

        if (maximum > 1) {
            positions.push(maximum);
        }

        const activeIndex = positions.reduce(
            (closest, position, index) =>
                Math.abs(position - viewport.scrollLeft) <
                Math.abs(positions[closest] - viewport.scrollLeft)
                    ? index
                    : closest,
            0,
        );

        if (
            activeIndex !== previousPagination?.activeIndex ||
            positions.length !== previousPagination?.positions.length ||
            positions.some(
                (position, index) =>
                    position !== previousPagination?.positions[index],
            )
        ) {
            previousPagination = { positions, activeIndex };
            onPaginationChange(previousPagination);
        }
    }

    function pointerDown(event: PointerEvent): void {
        if (
            event.pointerType !== 'mouse' ||
            event.button !== 0 ||
            !event.isPrimary ||
            viewport.scrollWidth <= viewport.clientWidth
        ) {
            return;
        }

        suppressClick = false;
        drag = {
            pointerId: event.pointerId,
            startX: event.clientX,
            scrollLeft: viewport.scrollLeft,
            moved: false,
        };
        viewport.setPointerCapture(event.pointerId);
    }

    function pointerMove(event: PointerEvent): void {
        if (!drag || event.pointerId !== drag.pointerId) {
            return;
        }

        const distance = event.clientX - drag.startX;

        if (!drag.moved && Math.abs(distance) < 6) {
            return;
        }

        drag.moved = true;
        viewport.dataset.dragging = 'true';
        event.preventDefault();
        viewport.scrollLeft = drag.scrollLeft - distance;
    }

    function pointerEnd(event: PointerEvent): void {
        if (!drag || event.pointerId !== drag.pointerId) {
            return;
        }

        const endedDrag = drag;
        drag = null;
        delete viewport.dataset.dragging;

        if (viewport.hasPointerCapture(endedDrag.pointerId)) {
            viewport.releasePointerCapture(endedDrag.pointerId);
        }

        if (endedDrag.moved) {
            suppressClick = true;
            const step = cardStep(viewport);
            viewport.scrollTo({
                left:
                    step > 0
                        ? Math.round(viewport.scrollLeft / step) * step
                        : 0,
                behavior: scrollBehavior(),
            });
        }
    }

    function click(event: MouseEvent): void {
        if (suppressClick) {
            suppressClick = false;
            event.preventDefault();
            event.stopPropagation();
        }
    }

    function keyDown(event: KeyboardEvent): void {
        if (
            event.target !== viewport ||
            event.altKey ||
            event.ctrlKey ||
            event.metaKey
        ) {
            return;
        }

        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            scrollAccounts(viewport, event.key === 'ArrowRight' ? 1 : -1);
        } else if (event.key === 'Home' || event.key === 'End') {
            event.preventDefault();
            viewport.scrollTo({
                left: event.key === 'Home' ? 0 : viewport.scrollWidth,
                behavior: scrollBehavior(),
            });
        }
    }

    const resizeObserver = new ResizeObserver(updatePagination);
    resizeObserver.observe(viewport);
    viewport.addEventListener('scroll', updatePagination, { passive: true });
    viewport.addEventListener('pointerdown', pointerDown);
    viewport.addEventListener('pointermove', pointerMove);
    viewport.addEventListener('pointerup', pointerEnd);
    viewport.addEventListener('pointercancel', pointerEnd);
    viewport.addEventListener('lostpointercapture', pointerEnd);
    viewport.addEventListener('click', click, true);
    viewport.addEventListener('keydown', keyDown);
    updatePagination();

    return () => {
        resizeObserver.disconnect();
        viewport.removeEventListener('scroll', updatePagination);
        viewport.removeEventListener('pointerdown', pointerDown);
        viewport.removeEventListener('pointermove', pointerMove);
        viewport.removeEventListener('pointerup', pointerEnd);
        viewport.removeEventListener('pointercancel', pointerEnd);
        viewport.removeEventListener('lostpointercapture', pointerEnd);
        viewport.removeEventListener('click', click, true);
        viewport.removeEventListener('keydown', keyDown);
        if (drag && viewport.hasPointerCapture(drag.pointerId)) {
            viewport.releasePointerCapture(drag.pointerId);
        }
        delete viewport.dataset.dragging;
    };
}
