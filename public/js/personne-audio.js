const recordButton = document.querySelector('#record-audio');
const audioInput = document.querySelector('#audio');
const audioStatus = document.querySelector('#audio-status');

const formats = [
    ['audio/webm', 'webm'],
    ['audio/mp4', 'mp4'],
    ['audio/ogg', 'ogg'],
];

const format = window.MediaRecorder && window.DataTransfer
    && navigator.mediaDevices?.getUserMedia
    && formats.find(([type]) => MediaRecorder.isTypeSupported(type));

if (format) {
    recordButton.hidden = false;
    let recorder;
    let stopTimer;

    recordButton.addEventListener('click', async () => {
        if (recorder?.state === 'recording') {
            recorder.stop();
            return;
        }

        recordButton.disabled = true;
        let stream;

        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            const [type, extension] = format;
            const chunks = [];
            recorder = new MediaRecorder(stream, { mimeType: type });
            recorder.addEventListener('dataavailable', event => {
                if (event.data.size) chunks.push(event.data);
            });
            recorder.addEventListener('stop', () => {
                clearTimeout(stopTimer);
                stream.getTracks().forEach(track => track.stop());
                recordButton.textContent = 'Enregistrer ma voix';

                if (chunks.length === 0) {
                    audioStatus.textContent = 'Aucun son enregistré. Réessayez ou importez un fichier.';
                    return;
                }

                const file = new File(chunks, 'commande.' + extension, { type });
                const files = new DataTransfer();
                files.items.add(file);
                audioInput.files = files.files;
                audioStatus.textContent = 'Enregistrement prêt à transcrire.';
            });
            recorder.start();
            recordButton.textContent = 'Arrêter l’enregistrement';
            audioStatus.textContent = 'Enregistrement en cours (90 secondes maximum).';
            stopTimer = setTimeout(() => {
                if (recorder.state === 'recording') recorder.stop();
            }, 90_000);
        } catch {
            stream?.getTracks().forEach(track => track.stop());
            audioStatus.textContent = 'Le microphone est indisponible. Vous pouvez importer un fichier audio.';
        } finally {
            recordButton.disabled = false;
        }
    });
}
