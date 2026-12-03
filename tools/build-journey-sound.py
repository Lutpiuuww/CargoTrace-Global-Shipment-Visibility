"""Build the journey film's original instrumental track without narration.

Requires numpy, scipy and ffmpeg. FFmpeg copies the video stream unchanged.
"""

from pathlib import Path
import os
import subprocess
import tempfile
import wave

import numpy as np
from scipy import signal


ROOT = Path(__file__).resolve().parents[1]
VIDEO = ROOT / "public/videos/cargo-journey-hd-audio.mp4"
SAMPLE_RATE = 32_000
DURATION = 20
time = np.arange(DURATION * SAMPLE_RATE, dtype=np.float64) / SAMPLE_RATE
random = np.random.default_rng(20261203)


def fade(start, end, ramp=0.7):
    return np.clip((time - start) / ramp, 0, 1) * np.clip((end - time) / ramp, 0, 1)


def filtered_noise(low, high):
    sections = signal.butter(2, [low, high], btype="bandpass", fs=SAMPLE_RATE, output="sos")
    result = signal.sosfilt(sections, random.standard_normal(time.size))
    return result / max(np.std(result), 1e-6)


def note(buffer, start, frequency, gain=1.0, decay=1.6):
    sample = int(start * SAMPLE_RATE)
    length = min(int(2.6 * SAMPLE_RATE), buffer.size - sample)
    local = np.arange(length) / SAMPLE_RATE
    attack = np.minimum(local / 0.025, 1)
    shape = attack * np.exp(-decay * local)
    tone = (
        np.sin(2 * np.pi * frequency * local)
        + 0.31 * np.sin(2 * np.pi * frequency * 2 * local) * np.exp(-2.8 * local)
        + 0.13 * np.sin(2 * np.pi * frequency * 3 * local) * np.exp(-4.2 * local)
    )
    buffer[sample:sample + length] += gain * shape * tone


# Four quiet chords with plucked notes give the short film a consistent melody.
chords = (
    (0.0, (146.83, 220.00, 277.18, 329.63)),
    (5.0, (123.47, 185.00, 220.00, 293.66)),
    (10.0, (98.00, 146.83, 185.00, 220.00)),
    (15.0, (110.00, 164.81, 185.00, 277.18)),
)
music = np.zeros_like(time)
for start, frequencies in chords:
    pad = fade(start, min(start + 5.6, DURATION), 1.1)
    for frequency in frequencies:
        music += 0.006 * pad * (
            np.sin(2 * np.pi * frequency * time)
            + 0.08 * np.sin(2 * np.pi * frequency * 2 * time)
        )
    for offset, index in ((0, 0), (0.75, 2), (1.5, 3), (2.35, 1), (3.1, 2), (3.85, 3)):
        note(music, start + offset, frequencies[index] * 2, gain=0.022, decay=1.8)
    note(music, start, frequencies[0], gain=0.035, decay=0.95)

# Scene cues stay underneath the music, with smooth overlaps at each cut.
road = fade(0, 5.8) * (0.0025 * filtered_noise(90, 650) + 0.0016 * filtered_noise(900, 2400))
sea = fade(4.8, 10.0) * filtered_noise(110, 1300) * (0.0025 + 0.0007 * np.sin(2 * np.pi * 0.4 * time))
air = fade(8.8, 20.0) * (0.0026 * filtered_noise(210, 2200) + 0.0012 * filtered_noise(2500, 5500))

soft_transition = filtered_noise(700, 3500)
swells = np.zeros_like(time)
for center in (5.0, 10.0, 15.0):
    swells += 0.0025 * soft_transition * np.exp(-0.5 * ((time - center) / 0.55) ** 2)

left = music + road + sea * 0.9 + air + swells
right = music * 0.98 + road * 0.9 + sea + air * 0.9 + swells * 0.95
stereo = np.column_stack((left, right))
loop_fade = np.minimum(np.clip(time / 0.45, 0, 1), np.clip((DURATION - time) / 0.65, 0, 1))
stereo *= loop_fade[:, None]
stereo *= min(0.42 / np.max(np.abs(stereo)), 0.065 / np.sqrt(np.mean(stereo**2)))
audio = np.asarray(np.clip(stereo, -1, 1) * 32767, dtype="<i2")

with tempfile.TemporaryDirectory(prefix="cargotrace-sound-") as directory:
    wav_path = Path(directory) / "soundtrack.wav"
    output_path = VIDEO.with_name("cargo-journey-soundscape.tmp.mp4")
    with wave.open(str(wav_path), "wb") as wav:
        wav.setnchannels(2)
        wav.setsampwidth(2)
        wav.setframerate(SAMPLE_RATE)
        wav.writeframes(audio.tobytes())
    try:
        subprocess.run(
            ["ffmpeg", "-hide_banner", "-loglevel", "error", "-y", "-i", str(VIDEO), "-i", str(wav_path),
             "-map", "0:v:0", "-map", "1:a:0", "-c:v", "copy", "-c:a", "aac", "-b:a", "112k",
             "-movflags", "+faststart", "-shortest", str(output_path)],
            check=True,
        )
        os.replace(output_path, VIDEO)
    finally:
        output_path.unlink(missing_ok=True)

print(f"Updated instrumental soundtrack: {VIDEO}")
