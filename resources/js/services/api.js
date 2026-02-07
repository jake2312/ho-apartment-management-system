import axios from 'axios';

const api = axios.create({
    baseURL: '/',
    withCredentials: true,
    headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

export function errorMessage(error, fallback = 'Request failed.') {
    if (!error) {
        return fallback;
    }

    if (error.message && typeof error.message === 'string') {
        return error.message;
    }

    if (error.response?.data?.message) {
        return error.response.data.message;
    }

    if (error.message) {
        return error.message;
    }

    return fallback;
}

export default api;
