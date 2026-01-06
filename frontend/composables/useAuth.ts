export const useAuth = () => {
    const user = useState('user', () => null)
    const token = useCookie('auth_token')
    const config = useRuntimeConfig()

    const login = async (email, password) => {
        try {
            const data = await $fetch(`${config.public.apiBase}/auth/login`, {
                method: 'POST',
                body: { email, password },
                headers: {
                    'Accept': 'application/json'
                }
            })

            token.value = data.access_token
            user.value = data.user
            return true
        } catch (e) {
            console.error('Login failed', e)
            return false
        }
    }

    const logout = async () => {
        try {
            if (token.value) {
                await $fetch(`${config.public.apiBase}/auth/logout`, {
                    method: 'POST',
                    headers: {
                        'Authorization': `Bearer ${token.value}`,
                        'Accept': 'application/json'
                    }
                })
            }
        } catch (e) {
            console.error('Logout error', e)
        } finally {
            token.value = null
            user.value = null
        }
    }

    // Helper to fetch protected resources
    const fetchWithAuth = async (url, options = {}) => {
        if (!token.value) return null

        return await $fetch(`${config.public.apiBase}${url}`, {
            ...options,
            headers: {
                ...options.headers,
                'Authorization': `Bearer ${token.value}`,
                'Accept': 'application/json'
            }
        })
    }

    return {
        user,
        token,
        login,
        logout,
        fetchWithAuth
    }
}
