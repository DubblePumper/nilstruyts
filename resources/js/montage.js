const montage = document.querySelector('#montage');
if (typeof montage?.showModal === 'function') setupMontage(montage);

function setupMontage(dialog) {
    const frames = dialog.querySelectorAll('.montage-frame');
    const play = dialog.querySelector('[data-montage-play]');
    const sound = dialog.querySelector('[data-montage-sound]');
    const credit = dialog.querySelector('[data-montage-credit]');
    const timeline = dialog.querySelector('input[type=range]');
    const time = dialog.querySelector('[data-montage-time]');
    const secondsPerFrame = 5;
    const duration = frames.length * secondsPerFrame;
    let position = 0;
    let active = -1;
    let playing = false;
    let lastTick;
    let animation;
    let trigger;
    let audio;
    let releaseChord;

    function clock(value) {
        return '0:' + String(Math.floor(value)).padStart(2, '0');
    }

    timeline.max = duration;
    dialog.querySelector('[data-montage-duration]').textContent = clock(duration);

    function updateMusic() {
        releaseChord?.();
        releaseChord = null;
        if (!playing || sound.getAttribute('aria-pressed') !== 'true') return;

        const chords = [[110, 164.81, 246.94], [130.81, 196, 293.66], [87.31, 174.61, 261.63], [98, 146.83, 220]];
        const gain = audio.createGain();
        gain.gain.value = 0;
        gain.gain.setTargetAtTime(.016, audio.currentTime, .35);
        gain.connect(audio.destination);
        const notes = chords[active % chords.length].map((frequency, index) => {
            const note = audio.createOscillator();
            note.frequency.value = frequency;
            note.connect(gain);
            note.start(audio.currentTime + index * .12);
            return note;
        });
        releaseChord = () => {
            gain.gain.setTargetAtTime(0, audio.currentTime, .045);
            notes.forEach(note => note.stop(audio.currentTime + .3));
        };
    }

    function seek(value) {
        position = Math.min(duration, Math.max(0, value));
        const index = Math.min(frames.length - 1, Math.floor(position / secondsPerFrame));
        if (index !== active) {
            frames[active]?.setAttribute('aria-hidden', 'true');
            active = index;
            frames[active].setAttribute('aria-hidden', 'false');
            frames[active].classList.toggle('montage-cut', playing);
            credit.hidden = !frames[active].hasAttribute('data-ai');
            updateMusic();
        }
        frames[active].style.setProperty('--phase', position / secondsPerFrame - active);
        timeline.parentElement.style.setProperty('--remaining', 1 - position / duration);
        timeline.value = position;
        if (time.textContent !== clock(position)) {
            time.textContent = clock(position);
            timeline.setAttribute('aria-valuetext', Math.floor(position) + ' van ' + duration + ' seconden');
        }
        if (position === duration) setPlaying(false);
    }

    function tick(now) {
        seek(position + Math.max(0, now - lastTick) / 1000);
        lastTick = now;
        if (playing) animation = requestAnimationFrame(tick);
    }

    function setPlaying(next) {
        cancelAnimationFrame(animation);
        playing = next;
        dialog.classList.toggle('is-playing', playing);
        play.setAttribute('aria-label', playing ? 'Pauzeren' : 'Afspelen');
        if (playing) {
            lastTick = performance.now();
            animation = requestAnimationFrame(tick);
        }
        if (playing && position === duration) {
            seek(0);
        } else {
            updateMusic();
        }
    }

    function changeFrame(delta) {
        seek(((active + delta + frames.length) % frames.length) * secondsPerFrame);
    }

    play.addEventListener('click', () => setPlaying(!playing));
    dialog.querySelector('[data-montage-prev]').addEventListener('click', () => changeFrame(-1));
    dialog.querySelector('[data-montage-next]').addEventListener('click', () => changeFrame(1));
    dialog.querySelector('[data-montage-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('keydown', event => {
        if (event.altKey || event.ctrlKey || event.metaKey) return;
        if (event.key === ' ' && !event.target.closest('button')) {
            event.preventDefault();
            if (!event.repeat) setPlaying(!playing);
        }
        if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
            event.preventDefault();
            const delta = event.key === 'ArrowLeft' ? -1 : 1;
            if (event.target === timeline) {
                seek(position + delta);
            } else {
                changeFrame(delta);
            }
        }
    });

    let resumeAfterDrag = false;
    timeline.addEventListener('pointerdown', event => {
        if (!event.isPrimary || event.button !== 0) return;
        resumeAfterDrag = playing;
        setPlaying(false);
        timeline.setPointerCapture(event.pointerId);
    });
    timeline.addEventListener('input', () => seek(timeline.valueAsNumber));
    timeline.addEventListener('lostpointercapture', () => {
        if (resumeAfterDrag && position < duration && dialog.open) setPlaying(true);
        resumeAfterDrag = false;
    });

    sound.hidden = !window.AudioContext;
    sound.addEventListener('click', () => {
        audio ??= new AudioContext();
        sound.setAttribute('aria-pressed', String(sound.getAttribute('aria-pressed') !== 'true'));
        updateMusic();
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && dialog.open) {
            resumeAfterDrag = false;
            setPlaying(false);
        }
    });
    dialog.addEventListener('close', () => {
        setPlaying(false);
        sound.setAttribute('aria-pressed', 'false');
        audio?.close();
        audio = null;
        trigger?.focus({preventScroll: true});
    });
    document.querySelectorAll('[data-open-montage]').forEach(button => {
        button.hidden = false;
        button.addEventListener('click', () => {
            trigger = button;
            dialog.showModal();
            seek(0);
            frames[0].classList.add('montage-cut');
            setPlaying(true);
        });
    });
}
