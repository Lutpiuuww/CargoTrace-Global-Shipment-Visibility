# Video audio activation

Videos start with muted=false and volume=1. A visible video attempts audible playback after entry. Only NotAllowedError triggers muted fallback; unrelated playback failures are not treated as a reason to mute.

Trusted click, pointer-up, touch-end and Enter/Space activation retry blocked audio without a separate sound button. Clicking the intro skip button tries playback synchronously in that trusted event. An attempt token prevents earlier rejected playback promises from overriding a newer successful attempt. An intentional mute after successful playback is respected.

Browser autoplay policy can still require interaction or a browser-level permission/engagement condition. Website code cannot guarantee audible autoplay on every fresh visit. Reference: https://developer.chrome.com/blog/autoplay

Validation: JavaScript syntax passed. Node VM tests exercise an allowed initial attempt, NotAllowedError fallback, rejection of synthetic clicks, trusted-click activation, synchronous intro-skip activation and preservation of a user's manual mute. The local MP4 audio stream is AAC.
