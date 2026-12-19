<dialog id="member-card-preview" aria-labelledby="card-preview-title">
    <header>
        <span class="card-dialog-icon"><x-icon name="id-card" /></span>
        <h2 id="card-preview-title">Member ID preview</h2>
        <form method="dialog">
            <button type="submit" aria-label="Close ID preview" autofocus><x-icon name="x" /></button>
        </form>
    </header>
    <p role="status"></p>
    <div class="card-frame"></div>
</dialog>

<script>
(() => {
    const modal = document.getElementById('member-card-preview');
    if (!modal?.showModal) return;

    const container = modal.querySelector('.card-frame');
    const status = modal.querySelector('[role=status]');
    let observer;

    modal.addEventListener('close', () => {
        observer?.disconnect();
        container.replaceChildren();
    });
    modal.addEventListener('click', event => {
        if (event.target !== modal) return;
        const rect = modal.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right ||
            event.clientY < rect.top || event.clientY > rect.bottom) modal.close();
    });

    // Delegate clicks so new rows work after filtering and pagination.
    document.addEventListener('click', event => {
        const link = event.target.closest('a[data-member-card]');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        event.preventDefault();
        status.hidden = false;
        status.textContent = 'Preparing ID preview…';
        const frame = document.createElement('iframe');
        frame.title = 'Member ID front, back and print options';
        frame.addEventListener('load', () => {
            if (!frame.isConnected) return;
            const page = frame.contentDocument?.querySelector('main[data-member-id]');
            if (!page) {
                status.textContent = 'Unable to load this ID. Refresh the page and try again.';
                frame.remove();
                return;
            }
            const resize = () => { frame.style.height = Math.ceil(page.getBoundingClientRect().height) + 'px'; };
            observer = new ResizeObserver(resize);
            observer.observe(page);
            page.ownerDocument.addEventListener('keydown', key => {
                if (key.key === 'Escape') modal.close();
            });
            status.hidden = true;
            resize();
        });
        frame.src = link.href;
        container.replaceChildren(frame);
        modal.showModal();
        modal.scrollTop = 0;
    });
})();
</script>
