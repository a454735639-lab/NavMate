import axios from 'axios';
import { message } from 'antdv-next';

const request = axios.create({
    baseURL: '/',
    withCredentials: true,
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
    },
});

// Read the CSRF token on every request: admin login rotates the session
// token without a full page reload, and the response header below re-syncs
// the meta tag immediately afterwards.
function syncCsrfToken(response) {
    const token = response?.headers?.['x-csrf-token'];
    if (!token) return;
    const meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) meta.content = token;
}

request.interceptors.request.use((config) => {
    config.headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]')?.content || '';
    return config;
});

// Response interceptor
request.interceptors.response.use(
    (response) => {
        syncCsrfToken(response);
        return response;
    },
    (error) => {
        const status = error.response?.status;
        const config = error.config || {};
        syncCsrfToken(error.response);

        // 419 means a stale CSRF token, not an expired admin session —
        // retry once with the freshly synced token instead of logging out.
        if (status === 419 && !config._csrfRetried) {
            config._csrfRetried = true;
            return request(config);
        }

        // The auth check (GET /admin/api/me) calls this with _silent401=true.
        // A 401 there just means "not logged in" — it's the expected state on
        // the login page, not an error. Resolve to a null user so axios doesn't
        // log a red "401 Unauthorized" line to the console every page load.
        if (status === 401 && config._silent401) {
            return Promise.resolve({ data: null });
        }

        if (status === 401) {
            if (!window.location.pathname.startsWith('/admin/login')) {
                window.location.href = '/admin/login';
            }
            return Promise.reject(error);
        }
        if (!error.response) {
            message.error('网络连接失败，请检查网络');
        } else if (status === 403) {
            message.error('无权限执行此操作');
        } else if (status === 422) {
            const msg = error.response?.data?.message || '验证失败';
            message.error(msg);
        } else {
            message.error(error.response?.data?.error || error.response?.data?.message || '请求失败');
        }
        return Promise.reject(error);
    }
);

export default request;
