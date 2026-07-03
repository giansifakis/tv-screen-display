(function () {
    const slides = Array.from(document.querySelectorAll('.tsd-slide'));
    const screen = document.querySelector('.tsd-screen');
    let current = 0;
    let slideTimer = null;
    let locked = false;

    function stopVideos() {
        document.querySelectorAll('.tsd-slide video').forEach(function (video) {
            video.pause();
            video.currentTime = 0;
            video.onended = null;
        });
    }

    function showSlide(index) {
        if (!slides.length) return;

        clearTimeout(slideTimer);
        stopVideos();

        slides.forEach(function (slide) {
            slide.classList.remove('is-active');
        });

        const slide = slides[index];
        const duration = parseInt(slide.dataset.duration, 10) || 12000;
        const video = slide.querySelector('video');

        slide.classList.add('is-active');

        if (video) {
            video.play().catch(function () {});
            video.onended = function () {
                nextSlide();
            };
        }

        slideTimer = setTimeout(function () {
            nextSlide();
        }, duration);
    }

    function nextSlide() {
        if (locked || !slides.length) return;
        locked = true;
        current = (current + 1) % slides.length;
        showSlide(current);
        setTimeout(function () { locked = false; }, 400);
    }

    function previousSlide() {
        if (locked || !slides.length) return;
        locked = true;
        current = current === 0 ? slides.length - 1 : current - 1;
        showSlide(current);
        setTimeout(function () { locked = false; }, 400);
    }

    document.querySelectorAll('.tsd-gallery').forEach(function (gallery) {
        const images = Array.from(gallery.querySelectorAll('img'));
        let active = 0;

        if (images.length <= 1) return;

        setInterval(function () {
            images[active].classList.remove('is-active');
            active = (active + 1) % images.length;
            images[active].classList.add('is-active');
        }, 4000);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight') nextSlide();
        if (event.key === 'ArrowLeft') previousSlide();
    });

    if (screen) {
        const reloadMinutes = parseInt(screen.dataset.reloadMinutes, 10);
        if (reloadMinutes > 0) {
            setInterval(function () {
                window.location.reload();
            }, reloadMinutes * 60 * 1000);
        }
    }

    showSlide(current);
})();
