<!-- includes/voice_report_ui.php — dictation button under the Description box.
     Plain speech-to-text, no AI. Include after the report modal. -->
<script>
(function () {
  const desc = document.getElementById('description');
  if (!desc || document.getElementById('voiceBtn')) return;

  const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
  const box = document.createElement('div');
  box.className = 'flex items-center gap-2 mt-2';
  box.innerHTML = `
    <button type="button" id="voiceBtn"
      class="text-white font-semibold text-xs px-4 py-2 rounded-xl hover:opacity-90 transition shrink-0"
      style="background:linear-gradient(90deg,#152875,#b91c1c);">🎤 Speak</button>
    <select id="voiceLang" class="border border-gray-200 rounded-xl px-2 py-2 text-xs bg-white shrink-0">
      <option value="en-US">English</option>
      <option value="fil-PH">Filipino</option>
    </select>
    <span id="voiceStatus" class="text-xs text-gray-400 min-w-0">Tap Speak and say what happened.</span>`;
  desc.insertAdjacentElement('afterend', box);   // directly under the textarea

  const btn = box.querySelector('#voiceBtn'), lang = box.querySelector('#voiceLang'), status = box.querySelector('#voiceStatus');
  const say = (t, err) => { status.textContent = t; status.className = 'text-xs min-w-0 ' + (err ? 'text-red-600' : 'text-gray-400'); };

  if (!SR) {
    btn.disabled = true; btn.classList.add('opacity-50', 'cursor-not-allowed');
    say('Voice not supported in this browser. Use Chrome or Edge.', true);
    return;
  }

  let rec = null, listening = false, base = '', finals = '';

  function setListening(on) {
    listening = on;
    btn.textContent = on ? '⏹ Stop' : '🎤 Speak';
    lang.disabled = on;
  }

  btn.addEventListener('click', () => {
    if (listening) { rec.stop(); return; }
    base = desc.value.trim();
    finals = '';
    rec = new SR();
    rec.lang = lang.value;
    rec.interimResults = true;
    rec.continuous = true;

    rec.onresult = e => {
      let interim = '';
      finals = '';
      for (let i = 0; i < e.results.length; i++) {
        const t = e.results[i][0].transcript;
        if (e.results[i].isFinal) finals += t + ' '; else interim += t;
      }
      desc.value = (base ? base + ' ' : '') + (finals + interim).trim();
    };
    rec.onerror = e => {
      const m = { 'not-allowed': 'Microphone permission denied.', 'no-speech': 'No speech detected.',
                  'audio-capture': 'No microphone found.', 'network': 'Speech service network error.' };
      say(m[e.error] || 'Voice error: ' + e.error, true);
    };
    rec.onend = () => {
      setListening(false);
      desc.value = desc.value.trim();
      desc.dispatchEvent(new Event('input'));   // lets AI severity (if on) react to the new text
      if (!status.className.includes('red')) say('Done. You can edit the text or tap Speak to add more.');
    };

    try { rec.start(); setListening(true); say('🎙 Listening… tap Stop when done.'); }
    catch (_) { say('Could not start the microphone.', true); }
  });
})();
</script>