document.querySelectorAll('[data-article-gallery]').forEach((gallery) => {
    const track = gallery.querySelector('[data-gallery-track]');
    const slides = [...track.querySelectorAll('.article-gallery-slide')];
    const previous = gallery.querySelector('[data-gallery-prev]');
    const next = gallery.querySelector('[data-gallery-next]');
    const count = gallery.querySelector('[data-gallery-count]');

    if (slides.length <= 1) {
        previous.hidden = true;
        next.hidden = true;
    }

    const update = () => {
        const index = Math.min(
            slides.length - 1,
            Math.max(0, Math.round(track.scrollLeft / track.clientWidth)),
        );

        count.textContent = `${index + 1} / ${slides.length}`;
        previous.disabled = index === 0;
        next.disabled = index === slides.length - 1;
    };

    previous.addEventListener('click', () => {
        track.scrollBy({ left: -track.clientWidth, behavior: 'smooth' });
    });

    next.addEventListener('click', () => {
        track.scrollBy({ left: track.clientWidth, behavior: 'smooth' });
    });

    track.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    update();
});