<template>
  <video ref="videoElement" class="w-full h-full" controls autoplay></video>
</template>

<script setup>
import { onMounted, onBeforeUnmount, ref, watch } from 'vue'
// Note: In a real project, run 'npm install hls.js'
// and import Hls from 'hls.js'
// Since I can't run npm install here easily for the browser environment output,
// I will assume the Hls global is available via a plugin or CDN for this demo snippet,
// or that the user installs the package.
// For the sake of this code file being "correct" for a bundler:
// import Hls from 'hls.js';

// Mocking Hls for code structure correctness if package not present:
const Hls = (typeof window !== 'undefined' && window.Hls) ? window.Hls : class {
    static isSupported() { return false }
}

const props = defineProps({
  src: {
    type: String,
    required: true
  }
})

const videoElement = ref(null)
let hls = null

onMounted(() => {
    initPlayer()
})

onBeforeUnmount(() => {
    if (hls) {
        hls.destroy()
    }
})

watch(() => props.src, (newSrc) => {
    if (hls) {
        hls.loadSource(newSrc)
    } else if (videoElement.value) {
         videoElement.value.src = newSrc
    }
})

function initPlayer() {
    // Dynamic import to avoid SSR issues with hls.js
    import('hls.js').then((module) => {
        const Hls = module.default
        if (Hls.isSupported()) {
            hls = new Hls({
                // Security configuration for Hls.js
                xhrSetup: function (xhr, url) {
                    xhr.withCredentials = false; // Depends on provider CORS
                }
            })
            hls.loadSource(props.src)
            hls.attachMedia(videoElement.value)

            hls.on(Hls.Events.MANIFEST_PARSED, () => {
                videoElement.value.play().catch(e => console.log("Autoplay prevented"))
            })

            hls.on(Hls.Events.ERROR, (event, data) => {
                console.error("HLS Error", data)
                if (data.fatal) {
                    switch (data.type) {
                    case Hls.ErrorTypes.NETWORK_ERROR:
                        console.log("fatal network error encountered, try to recover");
                        hls.startLoad();
                        break;
                    case Hls.ErrorTypes.MEDIA_ERROR:
                        console.log("fatal media error encountered, try to recover");
                        hls.recoverMediaError();
                        break;
                    default:
                        // cannot recover
                        hls.destroy();
                        break;
                    }
                }
            })
        } else if (videoElement.value.canPlayType('application/vnd.apple.mpegurl')) {
            // Native HLS support (Safari)
            videoElement.value.src = props.src
            videoElement.value.addEventListener('loadedmetadata', () => {
                videoElement.value.play()
            })
        }
    }).catch(err => {
        console.warn("Hls.js could not be loaded or simple environment check failed.", err)
        // Fallback for simple testing
        if (videoElement.value) videoElement.value.src = props.src
    })
}
</script>
