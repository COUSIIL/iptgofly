<template>
  <div class="flex h-screen bg-gray-900 text-white">
    <!-- Sidebar -->
    <aside class="w-64 bg-gray-800 flex flex-col">
      <div class="p-4 font-bold text-xl tracking-wider text-green-400">
        SECURE IPTV
      </div>
      <nav class="flex-1 px-2 py-4 space-y-2">
        <NuxtLink to="/dashboard" class="block px-4 py-2 rounded hover:bg-gray-700">Live TV</NuxtLink>
        <NuxtLink to="/dashboard/playlists" class="block px-4 py-2 rounded hover:bg-gray-700">Manage Playlists</NuxtLink>
        <NuxtLink to="/dashboard/settings" class="block px-4 py-2 rounded hover:bg-gray-700">Settings</NuxtLink>
      </nav>
      <div class="p-4 border-t border-gray-700">
        <button @click="logout" class="w-full text-left px-4 py-2 rounded hover:bg-red-600 transition">
          Logout
        </button>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto">
      <slot />
    </main>
  </div>
</template>

<script setup>
const auth = useAuth()
const router = useRouter()

async function logout() {
  await auth.logout()
  router.push('/login')
}
</script>
