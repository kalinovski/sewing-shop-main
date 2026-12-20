import axios from 'axios';

function readCookie(name) {
    const match = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));

    return match ? decodeURIComponent(match[1]) : null;
}

const api = axios.create({
    baseURL: '/manager/api',
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
    withCredentials: true,
    xsrfCookieName: 'XSRF-TOKEN',
    xsrfHeaderName: 'X-XSRF-TOKEN',
});

api.interceptors.request.use((config) => {
    const xsrf = readCookie('XSRF-TOKEN');
    const meta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    if (xsrf) {
        config.headers['X-XSRF-TOKEN'] = xsrf;
    } else if (meta) {
        config.headers['X-CSRF-TOKEN'] = meta;
    }

    return config;
});

export default api;
