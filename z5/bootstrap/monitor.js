(() => {
  const enabled = document.getElementById('soundEnabled');
  const type = document.getElementById('soundType');
  const audio = document.getElementById('alarmAudio');
  const test = document.getElementById('soundTest');
  const hint = document.getElementById('soundHint');
  if (!enabled || !type || !audio) return;

  const readSetting = (key) => {
    try { return localStorage.getItem(key); } catch (e) { return null; }
  };
  const saveSetting = (key, value) => {
    try { localStorage.setItem(key, value); } catch (e) {}
  };
  const savedEnabled = readSetting('z4_sound_enabled');
  const savedType = readSetting('z4_sound_type');
  enabled.checked = savedEnabled === null ? true : savedEnabled === '1';
  if (savedType && ['alarm1', 'alarm2', 'alarm3'].includes(savedType)) type.value = savedType;

  const notifySettingChanged = () => window.dispatchEvent(new Event('z4:sound-setting-changed'));
  const setHint = (message) => { if (hint) hint.textContent = message; };
  const play = async (loop) => {
    audio.pause();
    audio.loop = Boolean(loop);
    audio.src = 'media/sounds/' + type.value + '.mp3';
    audio.currentTime = 0;
    try {
      await audio.play();
      setHint(loop
        ? 'Alarm jest aktywny – będzie odtwarzany do odzyskania połączenia lub wyłączenia dźwięku.'
        : 'Test dźwięku został uruchomiony.');
      return true;
    } catch (e) {
      setHint('Przeglądarka zablokowała automatyczny dźwięk. Kliknij „Test dźwięku”, aby go odblokować.');
      return false;
    }
  };

  enabled.addEventListener('change', () => {
    saveSetting('z4_sound_enabled', enabled.checked ? '1' : '0');
    if (!enabled.checked) audio.pause();
    notifySettingChanged();
    if (enabled.checked && window.MONITOR_LONG_FAILURE) play(true);
  });
  type.addEventListener('change', () => {
    saveSetting('z4_sound_type', type.value);
    notifySettingChanged();
    if (enabled.checked && window.MONITOR_LONG_FAILURE) play(true);
  });
  if (test) test.addEventListener('click', () => {
    if (!enabled.checked) {
      enabled.checked = true;
      saveSetting('z4_sound_enabled', '1');
      notifySettingChanged();
    }
    play(false);
  });

  notifySettingChanged();
  if (enabled.checked && window.MONITOR_LONG_FAILURE) play(true);
})();
