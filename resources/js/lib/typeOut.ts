/**
 * Let the text of an element appear character by character, as if typed very
 * fast. Works on the text nodes, so paragraphs, formatting and links stay as
 * they are. Long texts type faster: never more than about 1.6 s in all.
 * Returns a function that stops it and shows everything at once.
 */
export function typeOut(element: HTMLElement): () => void {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return () => {};
    }
    const nodes: Array<{ node: Text; text: string }> = [];
    const walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT);
    for (let n = walker.nextNode(); n; n = walker.nextNode()) {
        const node = n as Text;
        nodes.push({ node, text: node.data });
        node.data = '';
    }
    const total = nodes.reduce((sum, n) => sum + n.text.length, 0);
    // About 70 characters per second, faster for long texts.
    const perSecond = Math.max(70, total / 1.6);
    const start = performance.now();
    let frame = 0;

    const show = (count: number) => {
        let left = count;
        for (const { node, text } of nodes) {
            const part = Math.max(0, Math.min(text.length, left));
            if (node.data.length !== part) {
                node.data = text.slice(0, part);
            }
            left -= text.length;
        }
    };
    const step = () => {
        const count = Math.floor(
            ((performance.now() - start) / 1000) * perSecond,
        );
        show(count);
        if (count < total) {
            frame = requestAnimationFrame(step);
        }
    };
    frame = requestAnimationFrame(step);

    return () => {
        cancelAnimationFrame(frame);
        show(total);
    };
}
