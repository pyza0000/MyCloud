<?php declare(strict_types=1); ?>
<footer class="page-footer bg-light border-top mt-4 py-2">
    <div class="container-fluid d-flex flex-wrap justify-content-center align-items-center gap-2 text-center">
        <span>Laboratorium 5 – MyCloud + GitHub</span>
        <span class="text-secondary" aria-hidden="true">|</span>
        <span id="footerSoundStatus" class="d-inline-flex align-items-center gap-1" role="status" aria-live="polite">
            <img id="footerSoundIcon" src="media/icons/sound-on.svg" width="18" height="18" alt="">
            <span id="footerSoundLabel">Alarm dźwiękowy: włączony</span>
        </span>
    </div>
</footer>
<script>
(() => {
    const icon = document.getElementById('footerSoundIcon');
    const label = document.getElementById('footerSoundLabel');
    if (!icon || !label) return;
    const update = () => {
        let enabled = true;
        try {
            const saved = localStorage.getItem('z4_sound_enabled');
            enabled = saved === null ? true : saved === '1';
        } catch (e) {}
        icon.src = enabled ? 'media/icons/sound-on.svg' : 'media/icons/sound-off.svg';
        label.textContent = enabled ? 'Alarm dźwiękowy: włączony' : 'Alarm dźwiękowy: wyłączony';
    };
    update();
    window.addEventListener('storage', update);
    window.addEventListener('z4:sound-setting-changed', update);
})();
</script>
