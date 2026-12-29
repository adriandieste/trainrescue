<script setup>
import { computed, ref } from 'vue';

const props = defineProps({ url: { type: String, required: true }, title: { type: String, default: '' } });

const playing = ref(false);

const parsed = computed(() => {
    try {
        const url = new URL(props.url);
        return ['http:', 'https:'].includes(url.protocol) ? url : null;
    } catch {
        return null;
    }
});

// YouTube y Vimeo se ven sin salir de la app; el resto se abre en otra pestaña.
const embedUrl = computed(() => {
    const url = parsed.value;
    if (!url) return null;
    const host = url.hostname.replace(/^(www|m)\./, '');
    let id = null;

    if (host === 'youtu.be') id = url.pathname.slice(1);
    if (host === 'youtube.com') id = url.searchParams.get('v') ?? url.pathname.match(/^\/(?:shorts|embed|live)\/([^/]+)/)?.[1];
    if (id && /^[\w-]{6,20}$/.test(id)) return `https://www.youtube-nocookie.com/embed/${id}?autoplay=1&playsinline=1`;

    const vimeo = host === 'vimeo.com' ? url.pathname.match(/^\/(\d+)$/)?.[1] : null;
    return vimeo ? `https://player.vimeo.com/video/${vimeo}?autoplay=1` : null;
});

const buttonClass = 'inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm font-semibold text-blue-700 transition hover:bg-blue-100 dark:border-blue-900/30 dark:bg-blue-900/20 dark:text-blue-400';
</script>

<template>
    <div v-if="parsed">
        <div v-if="playing" class="aspect-video w-full max-w-xl overflow-hidden rounded-lg bg-black">
            <iframe :src="embedUrl" :title="`Vídeo de ${title}`" class="h-full w-full" allow="autoplay; encrypted-media; fullscreen; picture-in-picture" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
        </div>
        <button v-else-if="embedUrl" type="button" :class="buttonClass" @click="playing = true"><span aria-hidden="true">▶</span> Ver vídeo</button>
        <a v-else :href="parsed.href" target="_blank" rel="noopener noreferrer" :class="buttonClass"><span aria-hidden="true">▶</span> Ver vídeo</a>
    </div>
</template>
