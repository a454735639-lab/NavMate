import axios from 'axios';

const request = axios.create({
    withCredentials: true,
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
    },
});

// CSRF token — read per request. Login/logout rotate the session token on
// the server; those responses carry the new value in X-CSRF-TOKEN and we
// write it back into the meta tag, so every later request picks it up.
function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function syncCsrfToken(response) {
    const token = response?.headers?.['x-csrf-token'];
    if (!token) return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.content = token;
}

request.interceptors.request.use((config) => {
    config.headers['X-CSRF-TOKEN'] = csrfToken();
    return config;
});

// Response interceptor — global error handling

// Single-flight guard for 401: when a session expires several in-flight
// requests fail at once, but only the first should toast and redirect.
let redirecting401 = false;
request.interceptors.response.use(
    (response) => {
        syncCsrfToken(response);
        return response;
    },
    (error) => {
        const status = error.response?.status;
        syncCsrfToken(error.response);

        // 419 is a stale CSRF token, NOT an expired session. Retry once with
        // the token just synced from the response; never clear the login state.
        if (status === 419 && error.config && !error.config._csrfRetried) {
            error.config._csrfRetried = true;
            return request(error.config);
        }

        if (status === 401) {
            if (redirecting401) {
                return Promise.reject(error);
            }
            redirecting401 = true;
            setTimeout(() => {
                redirecting401 = false;
            }, 2000);

            import('../stores/auth').then(({ useAuthStore }) => {
                const auth = useAuthStore();
                auth.user = null;
            });
            import('../stores/toast').then(({ useToastStore }) => {
                const toast = useToastStore();
                toast.error('登录已过期，请重新登录');
            });
            import('../router').then(({ default: router }) => {
                if (window.location.pathname !== '/') {
                    router.push({ path: '/', query: { login: 'true' } });
                }
            });
            return Promise.reject(error);
        }

        if (!error.response) {
            import('../stores/toast').then(({ useToastStore }) => {
                const toast = useToastStore();
                toast.error('网络连接失败，请检查网络');
            });
            return Promise.reject(error);
        }

        if (status >= 500) {
            import('../stores/toast').then(({ useToastStore }) => {
                const toast = useToastStore();
                toast.error('服务器错误，请稍后重试');
            });
            return Promise.reject(error);
        }

        return Promise.reject(error);
    }
);

export default request;
