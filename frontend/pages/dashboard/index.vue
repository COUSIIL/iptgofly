<template>
  <div class="p-6">
    <div v-if="!currentChannel">
        <h1 class="text-2xl font-bold mb-6">Your Channels</h1>

        <!-- Playlist Selection (Mock) -->
        <div v-if="playlists.length === 0" class="text-gray-400">
            No playlists found. Go to "Manage Playlists" to add one.
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div
                v-for="channel in channels"
                :key="channel.url"
                @click="playChannel(channel)"
                class="bg-gray-800 p-4 rounded cursor-pointer hover:bg-gray-700 transition"
            >
                <div class="font-bold truncate">{{ channel.name }}</div>
                <div class="text-sm text-gray-400">{{ channel.group || 'General' }}</div>
            </div>
        </div>
    </div>

    <div v-else class="flex flex-col h-full">
        <button @click="currentChannel = null" class="mb-4 text-sm text-gray-400 hover:text-white">&larr; Back to list</button>
        <div class="aspect-video bg-black rounded overflow-hidden shadow-2xl">
            <VideoPlayer :src="currentChannel.url" />
        </div>
        <div class="mt-4">
            <h2 class="text-xl font-bold">{{ currentChannel.name }}</h2>
        </div>
    </div>
  </div>
</template>

<script setup>
definePageMeta({
  layout: 'dashboard'
})

const playlists = ref([
    { id: 1, name: 'My Legal Sub', last_synced: '2023-01-01' }
])

// Mock parsed channels
const channels = ref([
    { name: 'Big Buck Bunny Stream', group: 'Movies', url: 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8' },
    { name: 'Tears of Steel', group: 'Movies', url: 'http://content.jwplatform.com/manifests/vM7nH0Kl.m3u8' }
])

const currentChannel = ref(null)

function playChannel(channel) {
    currentChannel.value = channel
}
</script>
